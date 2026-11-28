<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppBuild extends Model
{
    use HasFactory;

    protected $fillable = [
        'app_project_id',
        'app_revision_id',
        'status',
        'format',
        'execution_mode',
        'clean_build',
        'cache_hit',
        'cache_key',
        'analysis_duration_ms',
        'packaging_duration_ms',
        'total_duration_ms',
        'artifact_size_bytes',
        'telemetry',
        'engine_version',
        'started_at',
        'finished_at',
        'exit_code',
        'artifact_path',
        'log_path',
        'error_message',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'exit_code' => 'integer',
        'clean_build' => 'boolean',
        'cache_hit' => 'boolean',
        'analysis_duration_ms' => 'integer',
        'packaging_duration_ms' => 'integer',
        'total_duration_ms' => 'integer',
        'artifact_size_bytes' => 'integer',
        'telemetry' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(AppProject::class, 'app_project_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(AppRevision::class, 'app_revision_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['queued', 'preparing', 'building'], true);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, ['succeeded', 'failed', 'cancelled'], true);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }

    public static function formatDurationMs(?int $milliseconds): ?string
    {
        if ($milliseconds === null || $milliseconds < 0) {
            return null;
        }

        if ($milliseconds < 1000) {
            return $milliseconds . ' ms';
        }

        $seconds = $milliseconds / 1000;
        if ($seconds < 60) {
            return number_format($seconds, 2, '.', '') . ' s';
        }

        $minutes = (int) floor($seconds / 60);
        $remainingSeconds = $seconds - ($minutes * 60);

        return sprintf('%dm %.1fs', $minutes, $remainingSeconds);
    }

    public static function formatBytes(?int $bytes): ?string
    {
        if ($bytes === null || $bytes < 0) {
            return null;
        }

        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, '.', '') . ' KB';
        }

        return number_format($bytes / (1024 * 1024), 2, '.', '') . ' MB';
    }

    public function getFormattedAnalysisDurationAttribute(): ?string
    {
        return self::formatDurationMs($this->analysis_duration_ms);
    }

    public function getFormattedPackagingDurationAttribute(): ?string
    {
        return self::formatDurationMs($this->packaging_duration_ms);
    }

    public function getFormattedTotalDurationAttribute(): ?string
    {
        return self::formatDurationMs($this->total_duration_ms);
    }

    public function getFormattedArtifactSizeAttribute(): ?string
    {
        return self::formatBytes($this->artifact_size_bytes);
    }

    public function getCacheStatusLabelAttribute(): string
    {
        if ($this->cache_hit === true) {
            return 'Cache Hit';
        }

        if ($this->cache_hit === false) {
            return 'Cache Miss';
        }

        return '-';
    }
}
