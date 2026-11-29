<?php

namespace App\Services;

use App\Models\AppBuild;
use App\Models\AppProject;
use App\Models\DeviceEnrollment;
use App\Models\ManagedApp;
use App\Services\Remote\ConfigVersionService;
use App\Services\Remote\DeviceEnrollmentService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class BuildService
{
    protected string $pythonBinary;
    protected string $workspaceRoot;
    protected string $outputDir;
    protected string $cacheDir;
    protected string $specDir;
    protected string $logsDir;
    protected string $tempDir;
    protected int $timeout;
    protected TemplateManifestService $manifestService;

    public function __construct(TemplateManifestService $manifestService)
    {
        $this->manifestService = $manifestService;
        $this->pythonBinary = (string) config('application-builder.python', 'python');
        $this->workspaceRoot = (string) config('application-builder.paths.workspace', 'D:/KULIAH/KODINGAN/xoose-loveyou/workspace');
        $this->outputDir = (string) config('application-builder.paths.builds', 'D:/KULIAH/KODINGAN/xoose-loveyou/builds');
        $this->cacheDir = (string) config('application-builder.paths.cache', 'D:/KULIAH/KODINGAN/xoose-loveyou/cache');
        $this->specDir = (string) config('application-builder.paths.specs', 'D:/KULIAH/KODINGAN/xoose-loveyou/specs');
        $this->logsDir = (string) config('application-builder.paths.logs', 'D:/KULIAH/KODINGAN/xoose-loveyou/logs');
        $this->tempDir = (string) config('application-builder.paths.temp', 'D:/KULIAH/KODINGAN/xoose-loveyou/temp');
        $this->timeout = (int) config('application-builder.build_timeout', 3600);
    }

    /**
     * Create an AppBuild record in queued status.
     */
    public function createBuild(
        AppProject $project,
        string $format = 'onedir',
        bool $cleanBuild = false,
        string $executionMode = 'async'
    ): AppBuild {
        $revision = $project->latestRevision;
        $normalizedFormat = in_array($format, ['onedir', 'onefile'], true) ? $format : 'onedir';
        $normalizedMode = in_array($executionMode, ['async', 'sync'], true) ? $executionMode : 'async';

        $build = AppBuild::create([
            'app_project_id' => $project->id,
            'app_revision_id' => $revision?->id,
            'status' => 'queued',
            'format' => $normalizedFormat,
            'execution_mode' => $normalizedMode,
            'clean_build' => $cleanBuild,
            'engine_version' => '0.2.0',
        ]);

        $project->update(['status' => 'building']);

        return $build;
    }

    /**
     * Execute the build process and persist real measured telemetry.
     */
    public function executeBuild(AppBuild $build): AppBuild
    {
        $project = $build->project;
        $managedApp = $project->managedApp;

        foreach ([$this->logsDir, $this->tempDir, $this->cacheDir, $this->specDir, $this->outputDir] as $dir) {
            if ($dir !== '' && !File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
        }

        // Pre-compute and persist log_path BEFORE spawning PyInstaller so status() streams live logs.
        $expectedLog = rtrim($this->logsDir, '/\\') . "/{$project->slug}_build_{$build->id}.log";
        $wallStart = microtime(true);

        $build->update([
            'status' => 'building',
            'started_at' => now(),
            'log_path' => $expectedLog,
            'error_message' => null,
        ]);

        $icon = $project->configuration['icon'] ?? 'heart.ico';
        $trayIcon = $project->configuration['tray_icon'] ?? $icon;
        $manifestData = $this->manifestService->generateProjectManifest(
            $project->name,
            $project->slug,
            $project->features ?: [],
            $project->configuration ?: [],
            $icon,
            $trayIcon
        );

        $expectedWorkspace = rtrim($this->workspaceRoot, '/\\') . '/' . $project->slug;
        if (File::isDirectory($expectedWorkspace)) {
            app(WorkspaceService::class)->ensureCustomIconsInWorkspace($project, $expectedWorkspace);
        }

        // Override build options with the ones chosen for this build
        $manifestData['build']['format'] = $build->format;
        $manifestData['build']['clean_build'] = (bool) $build->clean_build;

        // Integrasi Milestone 6 + Google Drive Agent Upload:
        // Pastikan setiap AppProject memiliki ManagedApp agar EXE LoveYou otomatis terdaftar ke Xoose API
        // (hanya enrollment_code terbatas, TIDAK PERNAH menyematkan service_role atau Google Drive OAuth secret)
        if (! $managedApp && Schema::hasTable('managed_apps')) {
            $managedApp = ManagedApp::where('slug', $project->slug)->first();
            if ($managedApp) {
                if ($managedApp->app_project_id === null) {
                    $managedApp->update(['app_project_id' => $project->id]);
                }
            } else {
                $managedApp = ManagedApp::create([
                    'app_project_id' => $project->id,
                    'owner_id' => null,
                    'name' => $project->name,
                    'slug' => $project->slug,
                    'description' => 'Auto-provisioned Xoose Agent untuk proyek App Builder.',
                    'current_version' => '1.0.0',
                    'build_status' => 'building',
                    'default_config' => app(ConfigVersionService::class)->extractAllBuilderBaselines($project),
                    'is_active' => true,
                ]);
            }
        }

        if ($managedApp) {
            $enrollment = $managedApp->enrollments()
                ->where('status', DeviceEnrollment::STATUS_PENDING)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest()
                ->first();

            if (!$enrollment || !$enrollment->isUsable()) {
                $enrollment = app(DeviceEnrollmentService::class)->createEnrollmentCode(
                    app: $managedApp,
                    actor: null,
                    label: "Auto Build #{$build->id}",
                    maxUses: 10,
                    expiresInHours: 168,
                );
            }

            $manifestData['application']['version'] = $managedApp->current_version ?: '1.0.0';
            $manifestData['agent'] = [
                'enabled' => true,
                'api_base_url' => rtrim((string) config('app.url', 'http://localhost:8000'), '/'),
                'project_slug' => $managedApp->slug,
                'enrollment_code' => $enrollment->enrollment_code,
                'heartbeat_interval_seconds' => 30,
                'poll_interval_seconds' => 10,
                'config_sync_interval_seconds' => 60,
                'realtime_enabled' => false,
                'app_version' => $managedApp->current_version ?: '1.0.0',
            ];
            $managedApp->update(['build_status' => 'building']);
        }

        $tempManifestFile = rtrim($this->tempDir, '/\\') . '/build_manifest_' . $project->slug . '_' . $build->id . '.json';
        File::put($tempManifestFile, json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $args = $this->buildCliArguments($build, $tempManifestFile);
        $env = $this->buildProcessEnvironment();

        try {
            $process = $this->makeProcess($args, $env);
            $process->setTimeout($this->timeout);
            $process->run();

            $wallDurationMs = (int) round((microtime(true) - $wallStart) * 1000);
            $stdout = trim($process->getOutput());
            $stderr = trim($process->getErrorOutput());
            $result = $this->decodeCliOutput($stdout);

            $exitCode = $process->getExitCode();
            $isSuccessful = $process->isSuccessful() && !empty($result['success']);

            $artifactPath = isset($result['artifact_path']) && is_string($result['artifact_path'])
                ? $result['artifact_path']
                : null;
            $resolvedLogPath = File::exists($expectedLog)
                ? $expectedLog
                : ((isset($result['log_path']) && is_string($result['log_path']) && File::exists($result['log_path']))
                    ? $result['log_path']
                    : $expectedLog);

            $telemetryPayload = $this->extractTelemetry($result, $artifactPath, $wallDurationMs);
            $engineVersion = (isset($result['engine_version']) && is_string($result['engine_version']) && $result['engine_version'] !== '')
                ? $result['engine_version']
                : ($build->engine_version ?: '0.2.0');

            if ($isSuccessful) {
                $build->update([
                    'status' => 'succeeded',
                    'finished_at' => now(),
                    'exit_code' => $exitCode,
                    'engine_version' => $engineVersion,
                    'artifact_path' => $artifactPath,
                    'log_path' => $resolvedLogPath,
                    'error_message' => null,
                    'cache_hit' => $telemetryPayload['cache_hit'],
                    'cache_key' => $telemetryPayload['cache_key'],
                    'analysis_duration_ms' => $telemetryPayload['analysis_duration_ms'],
                    'packaging_duration_ms' => $telemetryPayload['packaging_duration_ms'],
                    'total_duration_ms' => $telemetryPayload['total_duration_ms'],
                    'artifact_size_bytes' => $telemetryPayload['artifact_size_bytes'],
                    'telemetry' => $telemetryPayload['telemetry'],
                ]);

                $project->update(['status' => 'built']);
                if ($managedApp) {
                    $managedApp->update(['build_status' => 'built']);
                }
            } else {
                $errorMsg = (isset($result['error']) && is_string($result['error']) && $result['error'] !== '')
                    ? $result['error']
                    : ($stderr !== '' ? $stderr : "Build failed with exit code {$exitCode}");

                $build->update([
                    'status' => 'failed',
                    'finished_at' => now(),
                    'exit_code' => $exitCode,
                    'engine_version' => $engineVersion,
                    'log_path' => $resolvedLogPath,
                    'error_message' => $errorMsg,
                    'cache_hit' => $telemetryPayload['cache_hit'],
                    'cache_key' => $telemetryPayload['cache_key'],
                    'analysis_duration_ms' => $telemetryPayload['analysis_duration_ms'],
                    'packaging_duration_ms' => $telemetryPayload['packaging_duration_ms'],
                    'total_duration_ms' => $telemetryPayload['total_duration_ms'],
                    'artifact_size_bytes' => $telemetryPayload['artifact_size_bytes'],
                    'telemetry' => $telemetryPayload['telemetry'],
                ]);

                $project->update(['status' => 'failed']);
                if ($managedApp) {
                    $managedApp->update(['build_status' => 'failed']);
                }
            }
        } catch (\Throwable $e) {
            $wallDurationMs = (int) round((microtime(true) - $wallStart) * 1000);

            $build->update([
                'status' => 'failed',
                'finished_at' => now(),
                'exit_code' => -1,
                'log_path' => $expectedLog,
                'total_duration_ms' => $wallDurationMs,
                'error_message' => 'Build process exception: ' . $e->getMessage(),
            ]);

            $project->update(['status' => 'failed']);
            if ($managedApp) {
                $managedApp->update(['build_status' => 'failed']);
            }
        } finally {
            if (File::exists($tempManifestFile)) {
                File::delete($tempManifestFile);
            }
        }

        return $build->fresh();
    }

    /**
     * Build CLI arguments for xoose_builder.cli build.
     *
     * @return list<string>
     */
    protected function buildCliArguments(AppBuild $build, string $tempManifestFile): array
    {
        $args = [
            $this->pythonBinary,
            '-m',
            'xoose_builder.cli',
            'build',
            '--manifest',
            $tempManifestFile,
            '--workspace-root',
            $this->workspaceRoot,
            '--output-dir',
            $this->outputDir,
            '--logs-dir',
            $this->logsDir,
            '--cache-dir',
            $this->cacheDir,
            '--spec-dir',
            $this->specDir,
            '--build-id',
            (string) $build->id,
            '--format',
            $build->format,
        ];

        if ((bool) $build->clean_build) {
            $args[] = '--clean-build';
        }

        return $args;
    }

    /**
     * Build a sanitized scalar environment array for Symfony Process.
     *
     * @return array<string, string>
     */
    protected function buildProcessEnvironment(): array
    {
        $userProfile = getenv('USERPROFILE') ?: (getenv('HOME') ?: 'C:\\Users\\Jeskozyx');
        $homeDrive = getenv('HOMEDRIVE') ?: 'C:';
        $homePath = getenv('HOMEPATH') ?: '\\Users\\Jeskozyx';
        $systemPath = getenv('PATH') ?: (getenv('Path') ?: ($_SERVER['Path'] ?? ($_SERVER['PATH'] ?? '')));
        if (empty($systemPath)) {
            $systemPath = 'C:\\WINDOWS\\system32;C:\\WINDOWS;C:\\WINDOWS\\System32\\Wbem;C:\\WINDOWS\\System32\\WindowsPowerShell\\v1.0\\;C:\\Users\\Jeskozyx\\AppData\\Local\\Programs\\Python\\Python314\\Scripts\\;C:\\Users\\Jeskozyx\\AppData\\Local\\Programs\\Python\\Python314\\';
        }

        $baseEnv = [];
        foreach (array_merge($_SERVER, $_ENV) as $key => $value) {
            if (is_string($key) && (is_scalar($value) || $value === null)) {
                $baseEnv[$key] = $value === null ? '' : (string) $value;
            }
        }

        return array_merge($baseEnv, [
            'PATH' => (string) $systemPath,
            'Path' => (string) $systemPath,
            'USERPROFILE' => (string) $userProfile,
            'HOMEDRIVE' => (string) $homeDrive,
            'HOMEPATH' => (string) $homePath,
            'APPDATA' => (string) (getenv('APPDATA') ?: ($userProfile . '\\AppData\\Roaming')),
            'LOCALAPPDATA' => (string) (getenv('LOCALAPPDATA') ?: ($userProfile . '\\AppData\\Local')),
            'SystemRoot' => (string) (getenv('SystemRoot') ?: 'C:\\Windows'),
            'WINDIR' => (string) (getenv('WINDIR') ?: 'C:\\Windows'),
            'TEMP' => (string) (getenv('TEMP') ?: sys_get_temp_dir()),
            'TMP' => (string) (getenv('TMP') ?: sys_get_temp_dir()),
        ]);
    }

    /**
     * Create the Symfony Process instance (overridable in tests).
     *
     * @param  list<string>  $args
     * @param  array<string, string>  $env
     */
    protected function makeProcess(array $args, array $env): Process
    {
        return new Process($args, null, $env);
    }

    /**
     * Decode JSON stdout returned by xoose_builder.cli.
     *
     * @return array<string, mixed>
     */
    protected function decodeCliOutput(string $stdout): array
    {
        if ($stdout === '') {
            return [];
        }

        $decoded = json_decode($stdout, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback if any non-JSON line preceded the JSON object
        $firstBrace = strpos($stdout, '{');
        $lastBrace = strrpos($stdout, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($stdout, $firstBrace, $lastBrace - $firstBrace + 1);
            $fallback = json_decode($slice, true);
            if (is_array($fallback)) {
                return $fallback;
            }
        }

        return [];
    }

    /**
     * Extract normalized telemetry columns and raw metrics JSON from Python CLI output.
     *
     * @param  array<string, mixed>  $result
     * @return array{
     *     cache_hit: ?bool,
     *     cache_key: ?string,
     *     analysis_duration_ms: ?int,
     *     packaging_duration_ms: ?int,
     *     total_duration_ms: ?int,
     *     artifact_size_bytes: ?int,
     *     telemetry: ?array<string, mixed>
     * }
     */
    protected function extractTelemetry(array $result, ?string $artifactPath, int $wallDurationMs): array
    {
        $metrics = isset($result['metrics']) && is_array($result['metrics'])
            ? $result['metrics']
            : [];

        $cacheHit = null;
        if (array_key_exists('cache_hit', $metrics) && $metrics['cache_hit'] !== null) {
            $cacheHit = (bool) $metrics['cache_hit'];
        } elseif (array_key_exists('cache_hit', $result) && $result['cache_hit'] !== null) {
            $cacheHit = (bool) $result['cache_hit'];
        }

        $rawCacheKey = $metrics['cache_key'] ?? $result['cache_key'] ?? null;
        $cacheKey = is_string($rawCacheKey) && $rawCacheKey !== ''
            ? substr($rawCacheKey, 0, 120)
            : null;

        $analysisMs = $this->toNullableNonNegativeInt(
            $metrics['analysis_ms'] ?? $metrics['analysis_duration_ms'] ?? null
        );

        $packagingMs = $this->toNullableNonNegativeInt(
            $metrics['total_packaging_ms']
                ?? $metrics['packaging_ms']
                ?? $metrics['packaging_duration_ms']
                ?? null
        );

        $totalMs = $this->toNullableNonNegativeInt(
            $metrics['total_ms']
                ?? $metrics['total_duration_ms']
                ?? (isset($result['duration_seconds']) && is_numeric($result['duration_seconds'])
                    ? (int) round(((float) $result['duration_seconds']) * 1000)
                    : null)
        );
        if ($totalMs === null && $wallDurationMs >= 0) {
            $totalMs = $wallDurationMs;
        }

        $artifactSizeBytes = $this->toNullableNonNegativeInt(
            $metrics['artifact_size_bytes'] ?? $result['artifact_size_bytes'] ?? null
        );
        if (($artifactSizeBytes === null || $artifactSizeBytes === 0) && $artifactPath && File::exists($artifactPath) && is_file($artifactPath)) {
            $measuredSize = @filesize($artifactPath);
            if (is_int($measuredSize) && $measuredSize >= 0) {
                $artifactSizeBytes = $measuredSize;
            }
        }

        $telemetry = $metrics;
        foreach (['cache_status', 'spec_path', 'spec_reused', 'sha256_checksum', 'sha256', 'dependency_fingerprint'] as $extraKey) {
            if (!array_key_exists($extraKey, $telemetry) && array_key_exists($extraKey, $result)) {
                $telemetry[$extraKey] = $result[$extraKey];
            }
        }

        return [
            'cache_hit' => $cacheHit,
            'cache_key' => $cacheKey,
            'analysis_duration_ms' => $analysisMs,
            'packaging_duration_ms' => $packagingMs,
            'total_duration_ms' => $totalMs,
            'artifact_size_bytes' => $artifactSizeBytes,
            'telemetry' => $telemetry !== [] ? $telemetry : null,
        ];
    }

    protected function toNullableNonNegativeInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || is_bool($value) || !is_numeric($value)) {
            return null;
        }

        $intValue = (int) round((float) $value);

        return $intValue >= 0 ? $intValue : null;
    }
}
