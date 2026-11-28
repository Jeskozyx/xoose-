<?php

namespace App\Jobs;

use App\Models\AppBuild;
use App\Services\BuildService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BuildApplicationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $maxExceptions = 1;

    public int $timeout = 3600;

    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(public AppBuild $build)
    {
        $this->onQueue((string) config('application-builder.queue_name', 'builds'));
    }

    /**
     * Execute the job.
     */
    public function handle(BuildService $buildService): void
    {
        $freshBuild = $this->build->fresh();
        if (!$freshBuild || $freshBuild->isCompleted()) {
            return;
        }

        $buildService->executeBuild($freshBuild);
    }

    /**
     * Handle a job failure cleanly so build and project states never remain stuck.
     */
    public function failed(\Throwable $exception): void
    {
        $freshBuild = $this->build->fresh();
        if (!$freshBuild) {
            return;
        }

        if (in_array($freshBuild->status, ['queued', 'preparing', 'building'], true)) {
            $freshBuild->update([
                'status' => 'failed',
                'finished_at' => $freshBuild->finished_at ?? now(),
                'exit_code' => $freshBuild->exit_code ?? -1,
                'error_message' => $freshBuild->error_message
                    ?: ('Build antrean gagal: ' . $exception->getMessage()),
            ]);
        }

        $project = $freshBuild->project;
        if ($project && $project->status === 'building') {
            $project->update(['status' => 'failed']);
        }

        $managedApp = $project?->managedApp;
        if ($managedApp && in_array($managedApp->build_status, ['queued', 'building'], true)) {
            $managedApp->update(['build_status' => 'failed']);
        }
    }
}
