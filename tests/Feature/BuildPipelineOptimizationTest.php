<?php

namespace Tests\Feature;

use App\Jobs\BuildApplicationJob;
use App\Models\AppBuild;
use App\Models\AppProject;
use App\Models\AppTemplate;
use App\Models\ManagedApp;
use App\Models\User;
use App\Services\BuildService;
use App\Services\TemplateManifestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class BuildPipelineOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function makeProject(string $slug = 'opt-test-app'): AppProject
    {
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);

        return AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Opt Test App',
            'slug' => $slug,
            'status' => 'ready',
            'workspace_path' => config('application-builder.paths.workspace') . '/' . $slug,
            'features' => [
                'auto_start' => false,
                'tray_notifications' => true,
            ],
            'configuration' => [
                'interval_seconds' => 5,
                'image_format' => 'webp',
                'jpg_quality' => 80,
                'icon' => 'heart.ico',
            ],
        ]);
    }

    public function test_queue_and_builder_config_defaults_prevent_duplicate_long_builds(): void
    {
        $retryAfter = (int) config('queue.connections.database.retry_after');
        $buildTimeout = (int) config('application-builder.build_timeout');

        $this->assertGreaterThan($buildTimeout, $retryAfter);
        $this->assertSame('builds', config('application-builder.queue_name'));
        $this->assertNotEmpty(config('application-builder.paths.cache'));
        $this->assertNotEmpty(config('application-builder.paths.specs'));
    }

    public function test_default_async_build_dispatches_to_builds_queue_without_blocking(): void
    {
        Queue::fake();

        $project = $this->makeProject('async-queue-app');

        $response = $this->post(route('builder.builds.store', $project), [
            'format' => 'onefile',
            'clean_build' => '1',
        ]);

        $response->assertRedirect(route('builder.projects.show', $project));
        $response->assertSessionHas('success');

        $build = AppBuild::where('app_project_id', $project->id)->first();
        $this->assertNotNull($build);
        $this->assertSame('queued', $build->status);
        $this->assertSame('onefile', $build->format);
        $this->assertSame('async', $build->execution_mode);
        $this->assertTrue($build->clean_build);

        Queue::assertPushedOn('builds', BuildApplicationJob::class, function (BuildApplicationJob $job) use ($build): bool {
            return $job->build->is($build);
        });
    }

    public function test_explicit_run_sync_sets_sync_mode_and_executes_build_service_directly(): void
    {
        Queue::fake();

        $project = $this->makeProject('sync-optin-app');

        $executedBuildId = null;
        $fakeService = new class(app(TemplateManifestService::class), $executedBuildId) extends BuildService
        {
            public ?int $capturedBuildId = null;

            public function __construct(TemplateManifestService $manifestService, &$ref)
            {
                parent::__construct($manifestService);
            }

            public function executeBuild(AppBuild $build): AppBuild
            {
                $this->capturedBuildId = $build->id;
                $build->update([
                    'status' => 'succeeded',
                    'started_at' => now(),
                    'finished_at' => now(),
                    'exit_code' => 0,
                    'cache_hit' => true,
                    'total_duration_ms' => 4200,
                ]);

                return $build->fresh();
            }
        };

        $this->app->instance(BuildService::class, $fakeService);

        $response = $this->post(route('builder.builds.store', $project), [
            'format' => 'onedir',
            'run_sync' => '1',
        ]);

        $response->assertRedirect(route('builder.projects.show', $project));
        $response->assertSessionHas('success');

        $build = AppBuild::where('app_project_id', $project->id)->first();
        $this->assertNotNull($build);
        $this->assertSame($build->id, $fakeService->capturedBuildId);
        $this->assertSame('sync', $build->execution_mode);
        $this->assertFalse($build->clean_build);
        $this->assertSame('succeeded', $build->status);

        Queue::assertNothingPushed();
    }

    public function test_build_application_job_safety_properties_and_failed_handler(): void
    {
        $project = $this->makeProject('job-failed-app');
        $build = AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'building',
            'format' => 'onefile',
            'execution_mode' => 'async',
            'started_at' => now(),
        ]);
        $project->update(['status' => 'building']);

        $job = new BuildApplicationJob($build);

        $this->assertSame(1, $job->tries);
        $this->assertSame(1, $job->maxExceptions);
        $this->assertSame(3600, $job->timeout);
        $this->assertTrue($job->deleteWhenMissingModels);
        $this->assertSame('builds', $job->queue);

        $job->failed(new \RuntimeException('Worker process timed out'));

        $build->refresh();
        $project->refresh();

        $this->assertSame('failed', $build->status);
        $this->assertNotNull($build->finished_at);
        $this->assertStringContainsString('Worker process timed out', (string) $build->error_message);
        $this->assertSame('failed', $project->status);
    }

    public function test_build_service_presaves_log_path_passes_cache_flags_and_persists_telemetry(): void
    {
        $tmpRoot = storage_path('framework/testing/build_service_opt_' . uniqid());
        $logsDir = $tmpRoot . '/logs';
        $tempDir = $tmpRoot . '/temp';
        $cacheDir = $tmpRoot . '/cache';
        $specDir = $tmpRoot . '/specs';
        $buildsDir = $tmpRoot . '/builds';

        File::ensureDirectoryExists($buildsDir);

        config()->set('application-builder.paths.logs', $logsDir);
        config()->set('application-builder.paths.temp', $tempDir);
        config()->set('application-builder.paths.cache', $cacheDir);
        config()->set('application-builder.paths.specs', $specDir);
        config()->set('application-builder.paths.builds', $buildsDir);

        try {
            $project = $this->makeProject('telemetry-svc-app');
            $fakeArtifact = $buildsDir . '/telemetry-svc-app.exe';
            File::put($fakeArtifact, str_repeat('X', 2048));

            $service = new class(app(TemplateManifestService::class), $fakeArtifact) extends BuildService
            {
                /** @var list<string> */
                public array $capturedArgs = [];
                public ?string $logPathBeforeProcessRun = null;
                public bool $manifestExistedDuringRun = false;

                public function __construct(
                    TemplateManifestService $manifestService,
                    private readonly string $fakeArtifactPath
                ) {
                    parent::__construct($manifestService);
                }

                protected function makeProcess(array $args, array $env): Process
                {
                    $this->capturedArgs = $args;
                    $manifestIdx = array_search('--manifest', $args, true);
                    $manifestFile = $manifestIdx !== false ? ($args[$manifestIdx + 1] ?? '') : '';
                    $buildIdIdx = array_search('--build-id', $args, true);
                    $buildId = $buildIdIdx !== false ? (int) ($args[$buildIdIdx + 1] ?? 0) : 0;

                    $self = $this;
                    $artifact = $this->fakeArtifactPath;

                    return new class($args, $self, $manifestFile, $buildId, $artifact) extends Process
                    {
                        public function __construct(
                            array $command,
                            private readonly object $owner,
                            private readonly string $manifestFile,
                            private readonly int $buildId,
                            private readonly string $artifactPath
                        ) {
                            parent::__construct($command);
                        }

                        public function run(?callable $callback = null, array $env = []): int
                        {
                            $currentBuild = AppBuild::find($this->buildId);
                            $this->owner->logPathBeforeProcessRun = $currentBuild?->log_path;
                            $this->owner->manifestExistedDuringRun = $this->manifestFile !== '' && File::exists($this->manifestFile);

                            if ($currentBuild?->log_path) {
                                File::put($currentBuild->log_path, "[INFO] PyInstaller live stream line\n");
                            }

                            return 0;
                        }

                        public function isSuccessful(): bool
                        {
                            return true;
                        }

                        public function getExitCode(): ?int
                        {
                            return 0;
                        }

                        public function getOutput(): string
                        {
                            return json_encode([
                                'success' => true,
                                'status' => 'succeeded',
                                'artifact_path' => $this->artifactPath,
                                'engine_version' => '0.2.0',
                                'duration_seconds' => 12.5,
                                'metrics' => [
                                    'build_mode' => 'onefile',
                                    'clean_build' => true,
                                    'cache_hit' => false,
                                    'cache_status' => 'bypassed',
                                    'cache_key' => 'telemetry-svc-app__onefile__py3.14.10__pyi6.22.3__abcdef123456',
                                    'dependency_fingerprint' => 'abcdef123456',
                                    'workspace_ms' => 210,
                                    'analysis_ms' => 8400,
                                    'dependency_ms' => 1100,
                                    'pyz_ms' => 650,
                                    'packaging_ms' => 1950,
                                    'total_packaging_ms' => 2600,
                                    'artifact_ms' => 190,
                                    'total_ms' => 12500,
                                    'artifact_size_bytes' => 0, // triggers filesize() fallback
                                ],
                            ], JSON_UNESCAPED_SLASHES);
                        }

                        public function getErrorOutput(): string
                        {
                            return '';
                        }
                    };
                }
            };

            $build = $service->createBuild($project, 'onefile', cleanBuild: true, executionMode: 'async');
            $resultBuild = $service->executeBuild($build);

            $expectedLogPath = rtrim($logsDir, '/\\') . "/telemetry-svc-app_build_{$build->id}.log";

            // Verified pre-saved log_path BEFORE process run
            $this->assertSame($expectedLogPath, $service->logPathBeforeProcessRun);
            $this->assertTrue($service->manifestExistedDuringRun);

            // Temp manifest cleaned up in finally block
            $this->assertEmpty(File::files($tempDir));

            // CLI flags verified
            $this->assertContains('--cache-dir', $service->capturedArgs);
            $this->assertContains($cacheDir, $service->capturedArgs);
            $this->assertContains('--spec-dir', $service->capturedArgs);
            $this->assertContains($specDir, $service->capturedArgs);
            $this->assertContains('--clean-build', $service->capturedArgs);

            // Persisted telemetry verified (including filesize() fallback = 2048 bytes)
            $this->assertSame('succeeded', $resultBuild->status);
            $this->assertFalse($resultBuild->cache_hit);
            $this->assertSame('telemetry-svc-app__onefile__py3.14.10__pyi6.22.3__abcdef123456', $resultBuild->cache_key);
            $this->assertSame(8400, $resultBuild->analysis_duration_ms);
            $this->assertSame(2600, $resultBuild->packaging_duration_ms);
            $this->assertSame(12500, $resultBuild->total_duration_ms);
            $this->assertSame(2048, $resultBuild->artifact_size_bytes);
            $this->assertIsArray($resultBuild->telemetry);
            $this->assertSame('abcdef123456', $resultBuild->telemetry['dependency_fingerprint'] ?? null);
        } finally {
            if (File::exists($tmpRoot)) {
                File::deleteDirectory($tmpRoot);
            }
        }
    }

    public function test_build_service_omits_clean_build_when_false_and_cleans_up_on_exception(): void
    {
        $tmpRoot = storage_path('framework/testing/build_service_exc_' . uniqid());
        $logsDir = $tmpRoot . '/logs';
        $tempDir = $tmpRoot . '/temp';
        $cacheDir = $tmpRoot . '/cache';
        $specDir = $tmpRoot . '/specs';
        $buildsDir = $tmpRoot . '/builds';

        config()->set('application-builder.paths.logs', $logsDir);
        config()->set('application-builder.paths.temp', $tempDir);
        config()->set('application-builder.paths.cache', $cacheDir);
        config()->set('application-builder.paths.specs', $specDir);
        config()->set('application-builder.paths.builds', $buildsDir);

        try {
            $project = $this->makeProject('exc-cleanup-app');

            $service = new class(app(TemplateManifestService::class)) extends BuildService
            {
                /** @var list<string> */
                public array $capturedArgs = [];

                protected function makeProcess(array $args, array $env): Process
                {
                    $this->capturedArgs = $args;

                    return new class($args) extends Process
                    {
                        public function run(?callable $callback = null, array $env = []): int
                        {
                            throw new \RuntimeException('Simulated PyInstaller timeout');
                        }
                    };
                }
            };

            $build = $service->createBuild($project, 'onedir', cleanBuild: false, executionMode: 'async');
            $failedBuild = $service->executeBuild($build);

            $this->assertNotContains('--clean-build', $service->capturedArgs);
            $this->assertContains('--cache-dir', $service->capturedArgs);
            $this->assertContains('--spec-dir', $service->capturedArgs);
            $this->assertSame('failed', $failedBuild->status);
            $this->assertNotNull($failedBuild->finished_at);
            $this->assertNotNull($failedBuild->log_path);
            $this->assertStringContainsString('Simulated PyInstaller timeout', (string) $failedBuild->error_message);
            $this->assertSame('failed', $project->fresh()->status);
            $this->assertEmpty(File::files($tempDir));
        } finally {
            if (File::exists($tmpRoot)) {
                File::deleteDirectory($tmpRoot);
            }
        }
    }

    public function test_build_status_endpoint_returns_live_log_during_building_and_telemetry_on_completion(): void
    {
        $tmpDir = storage_path('framework/testing/status_live_' . uniqid());
        File::ensureDirectoryExists($tmpDir);

        try {
            $project = $this->makeProject('status-telemetry-app');
            $logFile = $tmpDir . '/status-telemetry-app_build.log';
            $artifactFile = $tmpDir . '/status-telemetry-app.exe';
            File::put($logFile, "[INFO] Analyzing dependencies...\n");

            $build = AppBuild::create([
                'app_project_id' => $project->id,
                'status' => 'building',
                'format' => 'onefile',
                'execution_mode' => 'async',
                'clean_build' => false,
                'log_path' => $logFile,
                'started_at' => now()->subSeconds(2),
            ]);

            $liveResponse = $this->getJson(route('builder.builds.status', $build));
            $liveResponse->assertStatus(200);
            $liveResponse->assertJson([
                'id' => $build->id,
                'status' => 'building',
                'execution_mode' => 'async',
                'download_url' => null,
            ]);
            $this->assertStringContainsString('Analyzing dependencies...', (string) $liveResponse->json('log'));

            File::append($logFile, "[INFO] Building EXE from EXE-00.toc\n");
            File::put($artifactFile, str_repeat('A', 4096));

            $build->update([
                'status' => 'succeeded',
                'cache_hit' => true,
                'cache_key' => 'status-telemetry-app__onefile__key',
                'analysis_duration_ms' => 1450,
                'packaging_duration_ms' => 3200,
                'total_duration_ms' => 5100,
                'artifact_size_bytes' => 4096,
                'artifact_path' => $artifactFile,
                'exit_code' => 0,
                'finished_at' => now(),
            ]);

            $response = $this->getJson(route('builder.builds.status', $build));
            $response->assertStatus(200);
            $response->assertJson([
                'id' => $build->id,
                'status' => 'succeeded',
                'format' => 'onefile',
                'execution_mode' => 'async',
                'clean_build' => false,
                'cache_hit' => true,
                'analysis_duration_ms' => 1450,
                'packaging_duration_ms' => 3200,
                'total_duration_ms' => 5100,
                'artifact_size_bytes' => 4096,
                'formatted_analysis_duration' => '1.45 s',
                'formatted_packaging_duration' => '3.20 s',
                'formatted_total_duration' => '5.10 s',
                'formatted_artifact_size' => '4.0 KB',
                'download_url' => route('builder.builds.download', $build),
                'error_message' => null,
            ]);
            $this->assertStringContainsString('Building EXE from EXE-00.toc', (string) $response->json('log'));
        } finally {
            if (File::exists($tmpDir)) {
                File::deleteDirectory($tmpDir);
            }
        }
    }

    public function test_managed_app_trigger_build_passes_clean_build_and_async_mode(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $project = $this->makeProject('managed-async-app');
        $managedApp = ManagedApp::create([
            'app_project_id' => $project->id,
            'owner_id' => $user->id,
            'name' => 'Managed Async App',
            'slug' => 'managed-async-app',
            'current_version' => '1.0.0',
            'build_status' => 'idle',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('remote.apps.build', $managedApp), [
            'format' => 'onefile',
            'clean_build' => '1',
        ]);

        $response->assertRedirect(route('remote.apps.index'));

        $build = AppBuild::where('app_project_id', $project->id)->first();
        $this->assertNotNull($build);
        $this->assertSame('async', $build->execution_mode);
        $this->assertTrue($build->clean_build);
        $this->assertSame('onefile', $build->format);

        Queue::assertPushedOn('builds', BuildApplicationJob::class);
    }

    public function test_builder_show_view_renders_async_controls_telemetry_polling_and_zero_em_dashes(): void
    {
        $project = $this->makeProject('dashboard-telemetry-ui');

        // Completed build with real measured telemetry
        $succeededBuild = AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'succeeded',
            'format' => 'onefile',
            'execution_mode' => 'async',
            'clean_build' => false,
            'cache_hit' => true,
            'analysis_duration_ms' => 1850,
            'packaging_duration_ms' => 3420,
            'total_duration_ms' => 5980,
            'artifact_size_bytes' => 24_500_000,
            'exit_code' => 0,
            'started_at' => now()->subMinutes(2),
            'finished_at' => now()->subMinutes(1),
        ]);

        $response = $this->get(route('builder.projects.show', $project));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Sync checkbox unchecked by default, Clean Build checkbox present
        $this->assertMatchesRegularExpression('/<input[^>]*name="run_sync"[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="run_sync"[^>]*\bchecked\b/i', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="clean_build"[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="clean_build"[^>]*\bchecked\b/i', $html);

        // Worker command documented clearly
        $response->assertSee('php artisan queue:work --queue=builds,default --tries=1 --timeout=3600', false);
        $response->assertSee('Jalankan Langsung (Sync)');
        $response->assertSee('Clean Build (abaikan cache PyInstaller)');

        // Real telemetry displayed cleanly
        $response->assertSee('ONEFILE / Async');
        $response->assertSee('Cache Hit');
        $response->assertSee('1.85 s');
        $response->assertSee('3.42 s');
        $response->assertSee('5.98 s');
        $response->assertSee('23.37 MB');

        // Zero em dashes in Blade source & rendered HTML
        $bladeSource = File::get(resource_path('views/builder/show.blade.php'));
        $this->assertStringNotContainsString("\u{2014}", $bladeSource);
        $this->assertStringNotContainsString("\u{2014}", $html);

        // Also verify queued build highlights worker banner & enables live polling script
        $queuedBuild = AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'queued',
            'format' => 'onedir',
            'execution_mode' => 'async',
            'clean_build' => true,
        ]);

        $queuedResponse = $this->get(route('builder.projects.show', $project));
        $queuedResponse->assertStatus(200);
        $queuedResponse->assertSee('bg-[#FEF7E6] border-[#E7C87E]', false);
        $queuedResponse->assertSee(route('builder.builds.status', $queuedBuild), false);
        $queuedResponse->assertSee('ONEDIR / Async');
        $this->assertNotSame($succeededBuild->id, $queuedBuild->id);
    }
}
