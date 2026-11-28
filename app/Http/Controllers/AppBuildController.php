<?php

namespace App\Http\Controllers;

use App\Jobs\BuildApplicationJob;
use App\Models\AppBuild;
use App\Models\AppProject;
use App\Services\BuildService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ZipArchive;

class AppBuildController extends Controller
{
    public function __construct(protected BuildService $buildService) {}

    /**
     * Request a new build for the given project.
     */
    public function store(Request $request, AppProject $project)
    {
        $format = (string) $request->input('format', 'onedir');
        if (!in_array($format, ['onedir', 'onefile'], true)) {
            $format = 'onedir';
        }

        $cleanBuild = $request->boolean('clean_build');
        // Async queue is the default normal path; sync is explicit opt-in via run_sync (or legacy sync).
        $isSync = $request->boolean('run_sync') || $request->boolean('sync');
        $executionMode = $isSync ? 'sync' : 'async';

        $build = $this->buildService->createBuild(
            project: $project,
            format: $format,
            cleanBuild: $cleanBuild,
            executionMode: $executionMode,
        );

        if ($isSync) {
            $build = $this->buildService->executeBuild($build);
        } else {
            BuildApplicationJob::dispatch($build);
        }

        $freshBuild = $build->fresh();
        $queueName = (string) config('application-builder.queue_name', 'builds');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $isSync
                    ? "Build #{$freshBuild->id} ({$format}, Sync) selesai dengan status {$freshBuild->status}."
                    : "Build #{$freshBuild->id} ({$format}) masuk antrean queue '{$queueName}'.",
                'build_id' => $freshBuild->id,
                'status' => $freshBuild->status,
                'execution_mode' => $freshBuild->execution_mode,
                'clean_build' => (bool) $freshBuild->clean_build,
                'queue' => $isSync ? null : $queueName,
            ]);
        }

        if ($isSync) {
            $flashType = $freshBuild->isSuccessful() ? 'success' : 'error';
            $flashMessage = $freshBuild->isSuccessful()
                ? "Build #{$freshBuild->id} ({$format}, Sync) selesai berhasil."
                : "Build #{$freshBuild->id} ({$format}, Sync) gagal: " . ($freshBuild->error_message ?: 'periksa log build.');

            return redirect()
                ->route('builder.projects.show', $project)
                ->with($flashType, $flashMessage);
        }

        $cleanNote = $cleanBuild ? ', Clean Build' : '';

        return redirect()
            ->route('builder.projects.show', $project)
            ->with(
                'success',
                "Build #{$freshBuild->id} ({$format}{$cleanNote}) masuk antrean queue '{$queueName}'. Jalankan worker queue jika belum aktif."
            );
    }

    /**
     * Get JSON status, live log excerpt, and build telemetry for real-time polling.
     */
    public function status(AppBuild $build)
    {
        $logContent = '';
        if ($build->log_path && File::exists($build->log_path)) {
            $lines = @file($build->log_path, FILE_IGNORE_NEW_LINES) ?: [];
            $totalLines = count($lines);
            $recentLines = array_slice($lines, max(0, $totalLines - 80));
            $logContent = implode("\n", $recentLines);
        }

        $hasArtifact = !empty($build->artifact_path) && File::exists($build->artifact_path);
        $downloadUrl = ($build->isSuccessful() && $hasArtifact)
            ? route('builder.builds.download', $build)
            : null;

        return response()->json([
            'id' => $build->id,
            'status' => $build->status,
            'format' => $build->format,
            'execution_mode' => $build->execution_mode ?? 'async',
            'clean_build' => (bool) $build->clean_build,
            'cache_hit' => $build->cache_hit,
            'cache_key' => $build->cache_key,
            'analysis_duration_ms' => $build->analysis_duration_ms,
            'packaging_duration_ms' => $build->packaging_duration_ms,
            'total_duration_ms' => $build->total_duration_ms,
            'artifact_size_bytes' => $build->artifact_size_bytes,
            'formatted_analysis_duration' => $build->formatted_analysis_duration,
            'formatted_packaging_duration' => $build->formatted_packaging_duration,
            'formatted_total_duration' => $build->formatted_total_duration,
            'formatted_artifact_size' => $build->formatted_artifact_size,
            'telemetry' => $build->telemetry,
            'started_at' => $build->started_at?->toIso8601String(),
            'finished_at' => $build->finished_at?->toIso8601String(),
            'started_at_formatted' => $build->started_at?->format('H:i:s d/m/Y'),
            'finished_at_formatted' => $build->finished_at?->format('H:i:s d/m/Y'),
            'exit_code' => $build->exit_code,
            'error_message' => $build->error_message,
            'has_artifact' => $hasArtifact,
            'download_url' => $downloadUrl,
            'log' => $logContent,
        ]);
    }

    /**
     * Securely download build executable or zipped bundle.
     */
    public function download(AppBuild $build)
    {
        if ($build->status !== 'succeeded' || empty($build->artifact_path)) {
            abort(404, 'Artefak build belum siap atau proses build belum berhasil.');
        }

        $baseBuildsDir = realpath(config('application-builder.paths.builds', 'D:/KULIAH/KODINGAN/xoose-loveyou/builds'));
        $artifactPath = realpath($build->artifact_path);

        // Security check: Path containment
        if (!$artifactPath || !$baseBuildsDir || !str_starts_with($artifactPath, $baseBuildsDir)) {
            abort(403, 'Akses ke artefak ditolak karena pelanggaran batasan direktori.');
        }

        if (!File::exists($artifactPath)) {
            abort(404, 'File executable tidak ditemukan di server.');
        }

        // For onedir mode: create or serve a zip archive containing the entire distribution folder
        if ($build->format === 'onedir') {
            $distDir = dirname($artifactPath);
            $zipPath = dirname($distDir) . '/' . $build->project->slug . '_build_' . $build->id . '.zip';

            if (!File::exists($zipPath)) {
                $zip = new ZipArchive();
                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    $files = File::allFiles($distDir);
                    foreach ($files as $file) {
                        $relativePath = substr($file->getPathname(), strlen($distDir) + 1);
                        $zip->addFile($file->getPathname(), $relativePath);
                    }
                    $zip->close();
                }
            }

            if (File::exists($zipPath)) {
                return response()->download($zipPath, $build->project->slug . '-windows.zip');
            }
        }

        // Single file exe download
        return response()->download($artifactPath, basename($artifactPath));
    }
}
