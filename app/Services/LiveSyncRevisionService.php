<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppDevice;
use App\Models\AppProject;
use App\Models\ManagedApp;
use App\Models\ServiceCommand;
use App\Models\User;
use App\Services\Remote\CaptureRuleConfigService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LiveSyncRevisionService
{
    /**
     * @var list<string>
     */
    public const PUBLIC_CHANNELS = [
        'dashboard',
        'builder.index',
        'builder.create',
        'builder.show',
        'builder.edit',
        'builder.editor',
    ];

    /**
     * @var list<string>
     */
    public const REMOTE_CHANNELS = [
        'remote.apps',
        'remote.devices',
        'remote.device.show',
        'remote.services',
        'remote.configs',
        'remote.capture-rules',
        'remote.commands',
        'remote.logs',
        'remote.releases',
    ];

    /**
     * Compute a deterministic SHA-1 revision for a public or builder channel.
     *
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    public function computePublic(string $channel, array $params = [], ?User $user = null): array
    {
        return match ($channel) {
            'dashboard' => $this->computeDashboard($user),
            'builder.index' => $this->computeBuilderIndex(),
            'builder.create' => $this->computeBuilderCreate(),
            'builder.show' => $this->computeBuilderShow($params),
            'builder.edit' => $this->computeBuilderEdit($params),
            'builder.editor' => $this->computeBuilderEditor($params),
            default => throw ValidationException::withMessages([
                'channel' => ["Channel live sync '{$channel}' tidak dikenal."],
            ]),
        };
    }

    /**
     * Compute a deterministic SHA-1 revision for an authenticated remote channel.
     *
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    public function computeRemote(string $channel, User $user, array $params = []): array
    {
        return match ($channel) {
            'remote.apps' => $this->computeRemoteApps($user),
            'remote.devices' => $this->computeRemoteDevices($user),
            'remote.device.show' => $this->computeRemoteDeviceShow($user, $params),
            'remote.services' => $this->computeRemoteServices($user, $params),
            'remote.configs' => $this->computeRemoteConfigs($user, $params),
            'remote.capture-rules' => $this->computeRemoteCaptureRules($user, $params),
            'remote.commands' => $this->computeRemoteCommands($user),
            'remote.logs' => $this->computeRemoteLogs($user),
            'remote.releases' => $this->computeRemoteReleases($user),
            default => throw ValidationException::withMessages([
                'channel' => ["Channel live sync remote '{$channel}' tidak dikenal."],
            ]),
        };
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeDashboard(?User $user): array
    {
        $state = [
            'auth_user_id' => $user?->id,
            'app_projects' => $this->aggregateProjects(),
            'app_builds' => $this->aggregateBuilds(),
        ];

        if ($user !== null) {
            $state['managed_apps'] = $this->aggregateScopedManagedApps($user);
            $state['app_devices'] = $this->aggregateScopedDevices($user, includeOnlineHash: true);
            $state['pending_commands'] = $this->aggregateScopedActiveCommands($user);
        }

        return [
            'channel' => 'dashboard',
            'revision' => $this->hashState('dashboard', $state),
            'meta' => [],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeBuilderIndex(): array
    {
        $state = [
            'app_projects' => $this->aggregateProjects(),
            'app_builds' => $this->aggregateBuilds(),
            'app_templates' => $this->aggregateTemplates(),
        ];

        return [
            'channel' => 'builder.index',
            'revision' => $this->hashState('builder.index', $state),
            'meta' => [],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeBuilderCreate(): array
    {
        $existingSlugs = DB::table('app_projects')
            ->orderBy('slug')
            ->pluck('slug')
            ->map(static fn ($slug): string => (string) $slug)
            ->all();

        $projectAgg = DB::table('app_projects')
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at')
            ->first();

        $state = [
            'projects_count' => (int) ($projectAgg?->total ?? 0),
            'projects_max_id' => $projectAgg?->max_id !== null ? (int) $projectAgg->max_id : null,
            'projects_max_updated_at' => $projectAgg?->max_updated_at,
            'slugs_hash' => sha1(implode('|', $existingSlugs)),
            'app_templates' => $this->aggregateTemplates(),
        ];

        return [
            'channel' => 'builder.create',
            'revision' => $this->hashState('builder.create', $state),
            'meta' => [
                'existing_slugs' => $existingSlugs,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeBuilderShow(array $params): array
    {
        $project = $this->findProjectOrFail($params);
        $revisions = $this->aggregateProjectRevisions($project->id);
        $builds = $this->aggregateProjectBuilds($project->id);

        $state = [
            'project' => $this->projectFingerprint($project),
            'builds' => $builds,
            'revisions' => $revisions,
        ];

        return [
            'channel' => 'builder.show',
            'revision' => $this->hashState('builder.show', $state),
            'meta' => [
                'project_id' => $project->id,
                'status' => $project->status,
                'latest_revision' => $revisions['max_revision_number'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeBuilderEdit(array $params): array
    {
        $project = $this->findProjectOrFail($params);
        $revisions = $this->aggregateProjectRevisions($project->id);

        $state = [
            'project' => $this->projectFingerprint($project),
            'revisions' => $revisions,
        ];

        return [
            'channel' => 'builder.edit',
            'revision' => $this->hashState('builder.edit', $state),
            'meta' => [
                'project_id' => $project->id,
                'latest_revision' => $revisions['max_revision_number'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeBuilderEditor(array $params): array
    {
        $project = $this->findProjectOrFail($params);
        $revisions = $this->aggregateProjectRevisions($project->id);

        $state = [
            'project' => $this->projectFingerprint($project),
            'revisions' => $revisions,
        ];

        return [
            'channel' => 'builder.editor',
            'revision' => $this->hashState('builder.editor', $state),
            'meta' => [
                'project_id' => $project->id,
                'latest_revision' => $revisions['max_revision_number'],
            ],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteApps(User $user): array
    {
        $state = [
            'managed_apps' => $this->aggregateScopedManagedApps($user),
            'app_devices' => $this->aggregateScopedDevices($user, includeOnlineHash: true),
            'device_enrollments' => $this->aggregateScopedEnrollments($user),
            'app_releases' => $this->aggregateScopedReleases($user),
            'app_projects' => $this->aggregateProjects(),
            'app_builds' => $this->aggregateBuilds(),
        ];

        return [
            'channel' => 'remote.apps',
            'revision' => $this->hashState('remote.apps', $state),
            'meta' => [],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteDevices(User $user): array
    {
        $devices = $this->aggregateScopedDevices($user, includeOnlineHash: true);

        $state = [
            'app_devices' => $devices,
            'service_status' => $this->aggregateScopedServiceStatus($user),
            'device_heartbeats' => $this->aggregateScopedHeartbeats($user),
            'managed_apps' => $this->aggregateScopedManagedApps($user),
        ];

        return [
            'channel' => 'remote.devices',
            'revision' => $this->hashState('remote.devices', $state),
            'meta' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteDeviceShow(User $user, array $params): array
    {
        $device = $this->findAuthorizedDeviceOrFail($user, $params);
        $isOnline = $device->isOnline();

        $state = [
            'device' => $this->deviceFingerprint($device, $isOnline),
            'online_ids_hash' => sha1($isOnline ? (string) $device->id : ''),
            'service_status' => $this->snapshotDeviceServiceStatuses($device->id),
            'device_heartbeats' => $this->aggregateDeviceHeartbeats($device->id),
            'service_commands' => $this->aggregateDeviceCommands($device->id),
            'service_logs' => $this->aggregateDeviceLogs($device->id),
        ];

        return [
            'channel' => 'remote.device.show',
            'revision' => $this->hashState('remote.device.show', $state),
            'meta' => [
                'device_id' => $device->id,
                'is_online' => $isOnline,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteServices(User $user, array $params): array
    {
        $device = $this->findAuthorizedDeviceOrFail($user, $params);
        $isOnline = $device->isOnline();

        $state = [
            'device' => $this->deviceFingerprint($device, $isOnline),
            'online_ids_hash' => sha1($isOnline ? (string) $device->id : ''),
            'service_status' => $this->snapshotDeviceServiceStatuses($device->id),
            'service_commands' => $this->aggregateDeviceCommands($device->id),
            'service_definitions' => $this->aggregateServiceDefinitions(),
        ];

        return [
            'channel' => 'remote.services',
            'revision' => $this->hashState('remote.services', $state),
            'meta' => [
                'device_id' => $device->id,
                'is_online' => $isOnline,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteConfigs(User $user, array $params): array
    {
        $rawScope = $this->requireStringParam($params, 'scope');
        $service = $this->requireServiceParam($params, 'service');

        ['app' => $managedApp, 'device' => $device, 'scope' => $resolvedScope] = $this->resolveAuthorizedScope($user, $rawScope);

        $targetConfigs = $this->aggregateScopedServiceConfigs($managedApp->id, $service, $device?->id);
        $activeVersion = (int) $targetConfigs['active_version'];

        $definitionRow = DB::table('service_definitions')
            ->where('service_key', $service)
            ->first(['id', 'updated_at']);

        $state = [
            'scope' => $resolvedScope,
            'service' => $service,
            'managed_app' => [
                'id' => $managedApp->id,
                'name' => $managedApp->name,
                'current_version' => $managedApp->current_version,
                'default_config_hash' => sha1((string) json_encode($managedApp->default_config ?? [])),
                'updated_at' => $managedApp->updated_at?->format('Y-m-d H:i:s'),
            ],
            'device' => $device !== null ? [
                'id' => $device->id,
                'hostname' => $device->hostname,
                'app_version' => $device->app_version,
                'status' => $device->status,
                'revoked_at' => $device->revoked_at?->format('Y-m-d H:i:s'),
                'updated_at' => $device->updated_at?->format('Y-m-d H:i:s'),
            ] : null,
            'service_configs' => $targetConfigs,
            'inherited_app_configs' => $device !== null
                ? $this->aggregateScopedServiceConfigs($managedApp->id, $service, null)
                : null,
            'service_definition' => $definitionRow !== null ? [
                'id' => (int) $definitionRow->id,
                'updated_at' => $definitionRow->updated_at,
            ] : null,
            'managed_apps' => $this->aggregateScopedManagedApps($user),
            'app_active_devices' => $this->aggregateAppNonRevokedDevices($managedApp->id),
        ];

        return [
            'channel' => 'remote.configs',
            'revision' => $this->hashState('remote.configs', $state),
            'meta' => [
                'scope' => $resolvedScope,
                'service' => $service,
                'active_version' => $activeVersion,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteCaptureRules(User $user, array $params): array
    {
        $rawScope = $params['scope'] ?? null;
        if ($rawScope !== null && ! is_scalar($rawScope)) {
            throw ValidationException::withMessages([
                'scope' => ['Parameter scope tidak valid.'],
            ]);
        }

        $requestedScope = $rawScope !== null ? trim((string) $rawScope) : '';

        $managedApp = null;
        $device = null;
        $resolvedScope = null;

        if ($requestedScope !== '') {
            ['app' => $managedApp, 'device' => $device, 'scope' => $resolvedScope] = $this->resolveAuthorizedScope($user, $requestedScope);
        } else {
            $managedApp = ManagedApp::query()
                ->where(fn ($q) => $q->where('owner_id', $user->id)->orWhereNull('owner_id'))
                ->orderByDesc('id')
                ->first();

            if ($managedApp !== null) {
                $resolvedScope = "app-{$managedApp->id}";
            }
        }

        $activeVersion = 0;
        $captureConfigs = null;
        $inheritedCaptureConfigs = null;
        $captureStatuses = null;
        $appDevices = null;

        if ($managedApp !== null) {
            $captureConfigs = $this->aggregateScopedServiceConfigs(
                $managedApp->id,
                CaptureRuleConfigService::SERVICE_KEY,
                $device?->id,
            );
            $activeVersion = (int) $captureConfigs['active_version'];

            if ($device !== null) {
                $inheritedCaptureConfigs = $this->aggregateScopedServiceConfigs(
                    $managedApp->id,
                    CaptureRuleConfigService::SERVICE_KEY,
                    null,
                );
            }

            $appDevices = $this->aggregateAppNonRevokedDevices($managedApp->id);
            $captureStatuses = $this->aggregateCaptureServiceStatuses($managedApp->id, $device?->id);
        }

        $state = [
            'feature_enabled' => (bool) config('remote-control.capture_rules_enabled', false),
            'scope' => $resolvedScope,
            'managed_apps' => $this->aggregateScopedManagedApps($user),
            'app_devices' => $appDevices,
            'service_configs' => $captureConfigs,
            'inherited_app_configs' => $inheritedCaptureConfigs,
            'capture_statuses' => $captureStatuses,
        ];

        return [
            'channel' => 'remote.capture-rules',
            'revision' => $this->hashState('remote.capture-rules', $state),
            'meta' => [
                'scope' => $resolvedScope,
                'active_version' => $activeVersion,
            ],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteCommands(User $user): array
    {
        $state = [
            'service_commands' => $this->aggregateScopedCommands($user),
            'app_devices' => $this->aggregateScopedDevices($user, includeOnlineHash: false),
        ];

        return [
            'channel' => 'remote.commands',
            'revision' => $this->hashState('remote.commands', $state),
            'meta' => [],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteLogs(User $user): array
    {
        $state = [
            'service_logs' => $this->aggregateScopedLogs($user),
            'app_devices' => $this->aggregateScopedDevices($user, includeOnlineHash: false),
        ];

        return [
            'channel' => 'remote.logs',
            'revision' => $this->hashState('remote.logs', $state),
            'meta' => [],
        ];
    }

    /**
     * @return array{channel: string, revision: string, meta: array<string, mixed>}
     */
    private function computeRemoteReleases(User $user): array
    {
        $state = [
            'app_releases' => $this->aggregateScopedReleases($user),
            'managed_apps' => $this->aggregateScopedManagedApps($user),
        ];

        return [
            'channel' => 'remote.releases',
            'revision' => $this->hashState('remote.releases', $state),
            'meta' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function findProjectOrFail(array $params): AppProject
    {
        $projectId = $this->requirePositiveIntParam($params, 'project_id');
        $project = AppProject::find($projectId);

        if ($project === null) {
            throw (new ModelNotFoundException)->setModel(AppProject::class, [$projectId]);
        }

        return $project;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function findAuthorizedDeviceOrFail(User $user, array $params): AppDevice
    {
        $deviceId = $this->requirePositiveIntParam($params, 'device_id');
        $device = AppDevice::with('managedApp')->find($deviceId);

        if ($device === null) {
            throw (new ModelNotFoundException)->setModel(AppDevice::class, [$deviceId]);
        }

        Gate::forUser($user)->authorize('view', $device);

        return $device;
    }

    /**
     * @return array{app: ManagedApp, device: ?AppDevice, scope: string}
     */
    private function resolveAuthorizedScope(User $user, string $scope): array
    {
        if (preg_match('/^device-([1-9]\d*)$/', $scope, $matches) === 1) {
            $deviceId = (int) $matches[1];
            $device = AppDevice::with('managedApp')->find($deviceId);

            if ($device === null || $device->managedApp === null) {
                throw (new ModelNotFoundException)->setModel(AppDevice::class, [$deviceId]);
            }

            Gate::forUser($user)->authorize('view', $device);

            return [
                'app' => $device->managedApp,
                'device' => $device,
                'scope' => "device-{$device->id}",
            ];
        }

        if (preg_match('/^(?:app-)?([1-9]\d*)$/', $scope, $matches) === 1) {
            $appId = (int) $matches[1];
            $app = ManagedApp::find($appId);

            if ($app === null) {
                throw (new ModelNotFoundException)->setModel(ManagedApp::class, [$appId]);
            }

            Gate::forUser($user)->authorize('view', $app);

            return [
                'app' => $app,
                'device' => null,
                'scope' => "app-{$app->id}",
            ];
        }

        throw ValidationException::withMessages([
            'scope' => ["Format scope '{$scope}' tidak valid. Gunakan 'app-{id}' atau 'device-{id}'."],
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function requirePositiveIntParam(array $params, string $key): int
    {
        $raw = $params[$key] ?? null;

        if (! is_int($raw) && (! is_string($raw) || ! ctype_digit(trim($raw)))) {
            throw ValidationException::withMessages([
                $key => ["Parameter {$key} wajib berupa bilangan bulat positif."],
            ]);
        }

        $value = (int) trim((string) $raw);
        if ($value <= 0) {
            throw ValidationException::withMessages([
                $key => ["Parameter {$key} wajib berupa bilangan bulat positif."],
            ]);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function requireStringParam(array $params, string $key): string
    {
        $raw = $params[$key] ?? null;
        if (! is_scalar($raw)) {
            throw ValidationException::withMessages([
                $key => ["Parameter {$key} wajib diisi."],
            ]);
        }

        $value = trim((string) $raw);
        if ($value === '') {
            throw ValidationException::withMessages([
                $key => ["Parameter {$key} wajib diisi."],
            ]);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function requireServiceParam(array $params, string $key): string
    {
        $value = $this->requireStringParam($params, $key);
        if (preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $value) !== 1) {
            throw ValidationException::withMessages([
                $key => ["Parameter {$key} tidak valid."],
            ]);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function projectFingerprint(AppProject $project): array
    {
        return [
            'id' => $project->id,
            'app_template_id' => $project->app_template_id,
            'name' => $project->name,
            'slug' => $project->slug,
            'status' => $project->status,
            'workspace_path' => $project->workspace_path,
            'features_hash' => sha1((string) json_encode($project->features ?? [])),
            'configuration_hash' => sha1((string) json_encode($project->configuration ?? [])),
            'updated_at' => $project->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function deviceFingerprint(AppDevice $device, bool $isOnline): array
    {
        return [
            'id' => $device->id,
            'managed_app_id' => $device->managed_app_id,
            'device_code' => $device->device_code,
            'hostname' => $device->hostname,
            'os_info' => $device->os_info,
            'app_version' => $device->app_version,
            'status' => $device->status,
            'is_online' => $isOnline,
            'last_ip' => $device->last_ip,
            'revoked_at' => $device->revoked_at?->format('Y-m-d H:i:s'),
            'last_seen_at' => $device->last_seen_at?->format('Y-m-d H:i:s'),
            'metadata_hash' => sha1((string) json_encode($device->metadata ?? [])),
            'updated_at' => $device->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateProjects(): array
    {
        $base = DB::table('app_projects');
        $agg = (clone $base)
            ->selectRaw("COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at, MAX(name) as max_name, COALESCE(SUM(LENGTH(COALESCE(name, '')) + LENGTH(COALESCE(slug, ''))), 0) as text_len")
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_name' => $agg?->max_name,
            'text_len' => (int) ($agg?->text_len ?? 0),
            'statuses' => $this->statusBreakdown($base, 'status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateBuilds(): array
    {
        $base = DB::table('app_builds');
        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at, MAX(started_at) as max_started_at, MAX(finished_at) as max_finished_at, COALESCE(SUM(COALESCE(exit_code, 0)), 0) as exit_sum')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_started_at' => $agg?->max_started_at,
            'max_finished_at' => $agg?->max_finished_at,
            'exit_sum' => (int) ($agg?->exit_sum ?? 0),
            'statuses' => $this->statusBreakdown($base, 'status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateProjectBuilds(int $projectId): array
    {
        $base = DB::table('app_builds')->where('app_project_id', $projectId);
        $agg = (clone $base)
            ->selectRaw("COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at, MAX(started_at) as max_started_at, MAX(finished_at) as max_finished_at, COALESCE(SUM(COALESCE(exit_code, 0)), 0) as exit_sum, COALESCE(SUM(LENGTH(COALESCE(error_message, '')) + LENGTH(COALESCE(artifact_path, ''))), 0) as detail_len")
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_started_at' => $agg?->max_started_at,
            'max_finished_at' => $agg?->max_finished_at,
            'exit_sum' => (int) ($agg?->exit_sum ?? 0),
            'detail_len' => (int) ($agg?->detail_len ?? 0),
            'statuses' => $this->statusBreakdown($base, 'status'),
        ];
    }

    /**
     * @return array{count: int, max_id: ?int, max_revision_number: int, max_updated_at: mixed}
     */
    private function aggregateProjectRevisions(int $projectId): array
    {
        $agg = DB::table('app_revisions')
            ->where('app_project_id', $projectId)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(revision_number) as max_rev, MAX(updated_at) as max_updated_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_revision_number' => (int) ($agg?->max_rev ?? 0),
            'max_updated_at' => $agg?->max_updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateTemplates(): array
    {
        $agg = DB::table('app_templates')
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at, COALESCE(SUM(CASE WHEN is_active THEN 1 ELSE 0 END), 0) as active_count')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'active_count' => (int) ($agg?->active_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateServiceDefinitions(): array
    {
        $agg = DB::table('service_definitions')
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
        ];
    }

    private function scopedManagedAppsQuery(User $user): QueryBuilder
    {
        return DB::table('managed_apps')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });
    }

    private function scopedDevicesQuery(User $user): QueryBuilder
    {
        return DB::table('app_devices')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_devices.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedManagedApps(User $user): array
    {
        $base = $this->scopedManagedAppsQuery($user);
        $agg = (clone $base)
            ->selectRaw("COUNT(*) as total, MAX(managed_apps.id) as max_id, MAX(managed_apps.updated_at) as max_updated_at, MAX(managed_apps.current_version) as max_version, COALESCE(SUM(CASE WHEN managed_apps.is_active THEN 1 ELSE 0 END), 0) as active_count, COALESCE(SUM(LENGTH(COALESCE(managed_apps.name, '')) + LENGTH(COALESCE(managed_apps.current_version, ''))), 0) as text_len")
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_version' => $agg?->max_version,
            'active_count' => (int) ($agg?->active_count ?? 0),
            'text_len' => (int) ($agg?->text_len ?? 0),
            'build_statuses' => $this->statusBreakdown($base, 'managed_apps.build_status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedDevices(User $user, bool $includeOnlineHash): array
    {
        $base = $this->scopedDevicesQuery($user);
        $agg = (clone $base)
            ->selectRaw("COUNT(*) as total, MAX(app_devices.id) as max_id, MAX(app_devices.updated_at) as max_updated_at, MAX(app_devices.last_seen_at) as max_last_seen_at, MAX(app_devices.revoked_at) as max_revoked_at, COALESCE(SUM(LENGTH(COALESCE(app_devices.hostname, '')) + LENGTH(COALESCE(app_devices.app_version, '')) + LENGTH(COALESCE(app_devices.last_ip, ''))), 0) as text_len")
            ->first();

        $summary = [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_last_seen_at' => $agg?->max_last_seen_at,
            'max_revoked_at' => $agg?->max_revoked_at,
            'text_len' => (int) ($agg?->text_len ?? 0),
            'statuses' => $this->statusBreakdown($base, 'app_devices.status'),
        ];

        if ($includeOnlineHash) {
            $summary['online_ids_hash'] = $this->computeOnlineIdsHash($base);
        }

        return $summary;
    }

    private function computeOnlineIdsHash(QueryBuilder $deviceQuery): string
    {
        $timeout = (int) config('remote-control.heartbeat_timeout_seconds', 90);
        $threshold = now()->subSeconds($timeout)->format('Y-m-d H:i:s');

        $onlineIds = (clone $deviceQuery)
            ->whereNull('app_devices.revoked_at')
            ->where('app_devices.status', AppDevice::STATUS_ONLINE)
            ->whereNotNull('app_devices.last_seen_at')
            ->where('app_devices.last_seen_at', '>=', $threshold)
            ->orderBy('app_devices.id')
            ->pluck('app_devices.id')
            ->map(static fn ($id): string => (string) (int) $id)
            ->all();

        return sha1(implode(',', $onlineIds));
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateAppNonRevokedDevices(int $managedAppId): array
    {
        $base = DB::table('app_devices')
            ->where('managed_app_id', $managedAppId)
            ->whereNull('revoked_at');

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(updated_at) as max_updated_at, MAX(last_seen_at) as max_last_seen_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_last_seen_at' => $agg?->max_last_seen_at,
            'statuses' => $this->statusBreakdown($base, 'status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedEnrollments(User $user): array
    {
        $base = DB::table('device_enrollments')
            ->join('managed_apps', 'managed_apps.id', '=', 'device_enrollments.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(device_enrollments.id) as max_id, MAX(device_enrollments.updated_at) as max_updated_at, COALESCE(SUM(device_enrollments.uses_count), 0) as uses_sum')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'uses_sum' => (int) ($agg?->uses_sum ?? 0),
            'statuses' => $this->statusBreakdown($base, 'device_enrollments.status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedReleases(User $user): array
    {
        $base = DB::table('app_releases')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_releases.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(app_releases.id) as max_id, MAX(app_releases.updated_at) as max_updated_at, MAX(app_releases.published_at) as max_published_at, COALESCE(SUM(CASE WHEN app_releases.is_active THEN 1 ELSE 0 END), 0) as active_count, COALESCE(SUM(CASE WHEN app_releases.is_active THEN app_releases.id ELSE 0 END), 0) as active_id_sum')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_published_at' => $agg?->max_published_at,
            'active_count' => (int) ($agg?->active_count ?? 0),
            'active_id_sum' => (int) ($agg?->active_id_sum ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedServiceStatus(User $user): array
    {
        $base = DB::table('service_status')
            ->join('app_devices', 'app_devices.id', '=', 'service_status.device_id')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_devices.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(service_status.id) as max_id, MAX(service_status.updated_at) as max_updated_at, MAX(service_status.reported_at) as max_reported_at, COALESCE(SUM(service_status.active_config_version), 0) as version_sum')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_reported_at' => $agg?->max_reported_at,
            'version_sum' => (int) ($agg?->version_sum ?? 0),
            'statuses' => $this->statusBreakdown($base, 'service_status.current_status'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function snapshotDeviceServiceStatuses(int $deviceId): array
    {
        return DB::table('service_status')
            ->where('device_id', $deviceId)
            ->orderBy('service_key')
            ->get(['service_key', 'current_status', 'active_config_version', 'reported_at', 'updated_at', 'details'])
            ->map(static fn ($row): array => [
                'service_key' => (string) $row->service_key,
                'current_status' => (string) $row->current_status,
                'active_config_version' => (int) $row->active_config_version,
                'reported_at' => $row->reported_at,
                'updated_at' => $row->updated_at,
                'details_hash' => sha1((string) ($row->details ?? '')),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateCaptureServiceStatuses(int $managedAppId, ?int $deviceId): array
    {
        $base = DB::table('service_status')
            ->join('app_devices', 'app_devices.id', '=', 'service_status.device_id')
            ->where('app_devices.managed_app_id', $managedAppId)
            ->whereNull('app_devices.revoked_at')
            ->where('service_status.service_key', CaptureRuleConfigService::SERVICE_KEY)
            ->when($deviceId !== null, fn (QueryBuilder $q) => $q->where('service_status.device_id', $deviceId));

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(service_status.id) as max_id, MAX(service_status.updated_at) as max_updated_at, MAX(service_status.reported_at) as max_reported_at, COALESCE(SUM(service_status.active_config_version), 0) as version_sum')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_reported_at' => $agg?->max_reported_at,
            'version_sum' => (int) ($agg?->version_sum ?? 0),
            'statuses' => $this->statusBreakdown($base, 'service_status.current_status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedHeartbeats(User $user): array
    {
        $agg = DB::table('device_heartbeats')
            ->join('app_devices', 'app_devices.id', '=', 'device_heartbeats.device_id')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_devices.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            })
            ->selectRaw('COUNT(*) as total, MAX(device_heartbeats.id) as max_id, MAX(device_heartbeats.received_at) as max_received_at, MAX(device_heartbeats.updated_at) as max_updated_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_received_at' => $agg?->max_received_at,
            'max_updated_at' => $agg?->max_updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateDeviceHeartbeats(int $deviceId): array
    {
        $agg = DB::table('device_heartbeats')
            ->where('device_id', $deviceId)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(received_at) as max_received_at, MAX(updated_at) as max_updated_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_received_at' => $agg?->max_received_at,
            'max_updated_at' => $agg?->max_updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedActiveCommands(User $user): array
    {
        $nowStr = now()->format('Y-m-d H:i:s');

        $agg = DB::table('service_commands')
            ->join('app_devices', 'app_devices.id', '=', 'service_commands.device_id')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_devices.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            })
            ->whereIn('service_commands.status', [
                ServiceCommand::STATUS_PENDING,
                ServiceCommand::STATUS_DELIVERED,
            ])
            ->where(function (QueryBuilder $q) use ($nowStr): void {
                $q->whereNull('service_commands.expires_at')
                    ->orWhere('service_commands.expires_at', '>', $nowStr);
            })
            ->selectRaw('COUNT(*) as total, MAX(service_commands.id) as max_id, MAX(service_commands.updated_at) as max_updated_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedCommands(User $user): array
    {
        $base = DB::table('service_commands')
            ->join('app_devices', 'app_devices.id', '=', 'service_commands.device_id')
            ->join('managed_apps', 'managed_apps.id', '=', 'app_devices.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where('managed_apps.owner_id', $user->id)
                    ->orWhereNull('managed_apps.owner_id');
            });

        return $this->summarizeCommandQuery($base, 'service_commands.');
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateDeviceCommands(int $deviceId): array
    {
        $base = DB::table('service_commands')->where('device_id', $deviceId);

        return $this->summarizeCommandQuery($base, '');
    }

    /**
     * @return array<string, mixed>
     */
    private function summarizeCommandQuery(QueryBuilder $base, string $prefix): array
    {
        $nowStr = now()->format('Y-m-d H:i:s');

        $agg = (clone $base)
            ->selectRaw("COUNT(*) as total, MAX({$prefix}id) as max_id, MAX({$prefix}updated_at) as max_updated_at, MAX({$prefix}delivered_at) as max_delivered_at, MAX({$prefix}acknowledged_at) as max_acknowledged_at, MAX({$prefix}completed_at) as max_completed_at, MAX({$prefix}result_message) as max_result_message, COALESCE(SUM(LENGTH(COALESCE({$prefix}result_message, ''))), 0) as result_msg_len")
            ->first();

        $pendingActiveCount = (int) (clone $base)
            ->whereIn("{$prefix}status", [
                ServiceCommand::STATUS_PENDING,
                ServiceCommand::STATUS_DELIVERED,
            ])
            ->where(function (QueryBuilder $q) use ($prefix, $nowStr): void {
                $q->whereNull("{$prefix}expires_at")
                    ->orWhere("{$prefix}expires_at", '>', $nowStr);
            })
            ->count();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_updated_at' => $agg?->max_updated_at,
            'max_delivered_at' => $agg?->max_delivered_at,
            'max_acknowledged_at' => $agg?->max_acknowledged_at,
            'max_completed_at' => $agg?->max_completed_at,
            'max_result_message' => $agg?->max_result_message,
            'result_msg_len' => (int) ($agg?->result_msg_len ?? 0),
            'pending_active_count' => $pendingActiveCount,
            'statuses' => $this->statusBreakdown($base, "{$prefix}status"),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedLogs(User $user): array
    {
        $base = DB::table('service_logs')
            ->leftJoin('managed_apps', 'managed_apps.id', '=', 'service_logs.managed_app_id')
            ->where(function (QueryBuilder $q) use ($user): void {
                $q->where(function (QueryBuilder $sub) use ($user): void {
                    $sub->whereNotNull('service_logs.managed_app_id')
                        ->whereNotNull('managed_apps.id')
                        ->where(function (QueryBuilder $ownerQ) use ($user): void {
                            $ownerQ->where('managed_apps.owner_id', $user->id)
                                ->orWhereNull('managed_apps.owner_id');
                        });
                })->orWhere('service_logs.actor_user_id', $user->id);
            });

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(service_logs.id) as max_id, MAX(service_logs.created_at) as max_created_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_created_at' => $agg?->max_created_at,
            'levels' => $this->statusBreakdown($base, 'service_logs.level'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateDeviceLogs(int $deviceId): array
    {
        $base = DB::table('service_logs')->where('device_id', $deviceId);

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(created_at) as max_created_at')
            ->first();

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_created_at' => $agg?->max_created_at,
            'levels' => $this->statusBreakdown($base, 'level'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aggregateScopedServiceConfigs(int $managedAppId, string $serviceKey, ?int $deviceId): array
    {
        $base = DB::table('service_configs')
            ->where('managed_app_id', $managedAppId)
            ->where('service_key', $serviceKey)
            ->when(
                $deviceId !== null,
                fn (QueryBuilder $q) => $q->where('device_id', $deviceId),
                fn (QueryBuilder $q) => $q->whereNull('device_id'),
            );

        $agg = (clone $base)
            ->selectRaw('COUNT(*) as total, MAX(id) as max_id, MAX(config_version) as max_version, MAX(updated_at) as max_updated_at, COALESCE(SUM(CASE WHEN is_active THEN config_version ELSE 0 END), 0) as active_version_sum, COALESCE(SUM(CASE WHEN force_apply THEN 1 ELSE 0 END), 0) as force_apply_count')
            ->first();

        $activeRow = (clone $base)
            ->orderByDesc('is_active')
            ->orderByDesc('config_version')
            ->first(['id', 'config_version', 'config_json', 'is_active', 'force_apply', 'updated_at']);

        return [
            'count' => (int) ($agg?->total ?? 0),
            'max_id' => $agg?->max_id !== null ? (int) $agg->max_id : null,
            'max_version' => (int) ($agg?->max_version ?? 0),
            'max_updated_at' => $agg?->max_updated_at,
            'active_version_sum' => (int) ($agg?->active_version_sum ?? 0),
            'force_apply_count' => (int) ($agg?->force_apply_count ?? 0),
            'active_id' => $activeRow !== null ? (int) $activeRow->id : null,
            'active_version' => $activeRow !== null ? (int) $activeRow->config_version : 0,
            'active_updated_at' => $activeRow?->updated_at,
            'active_json_hash' => $activeRow !== null ? sha1((string) ($activeRow->config_json ?? '')) : null,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function statusBreakdown(QueryBuilder $base, string $column): array
    {
        $rows = (clone $base)
            ->selectRaw("{$column} as status_key, COUNT(*) as total")
            ->groupBy($column)
            ->orderBy($column)
            ->get();

        $breakdown = [];
        foreach ($rows as $row) {
            $key = $row->status_key === null ? '__null__' : (string) $row->status_key;
            $breakdown[$key] = (int) $row->total;
        }

        return $breakdown;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function hashState(string $channel, array $state): string
    {
        $encoded = json_encode(
            ['channel' => $channel, 'state' => $state],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return sha1($encoded);
    }
}
