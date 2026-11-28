<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppBuild;
use App\Models\AppDevice;
use App\Models\AppProject;
use App\Models\AppRelease;
use App\Models\AppRevision;
use App\Models\AppTemplate;
use App\Models\DeviceEnrollment;
use App\Models\DeviceHeartbeat;
use App\Models\ManagedApp;
use App\Models\ServiceCommand;
use App\Models\ServiceConfig;
use App\Models\ServiceDefinition;
use App\Models\ServiceLog;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Services\Remote\CaptureRuleConfigService;
use Database\Seeders\ServiceDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LiveSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $adminA;

    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        config(['remote-control.heartbeat_timeout_seconds' => 90]);
        $this->seed(ServiceDefinitionSeeder::class);

        $this->adminA = User::factory()->create(['email' => 'livesync-a@xoose.local']);
        $this->adminB = User::factory()->create(['email' => 'livesync-b@xoose.local']);
    }

    public function test_public_dashboard_channel_tracks_builder_and_scoped_remote_changes_with_timeout_flip(): void
    {
        $template = $this->createTemplate();

        // 1. Guest baseline + since unchanged
        $res1 = $this->getJson(route('live-sync.revision', ['channel' => 'dashboard']));
        $this->assertValidRevisionResponse($res1, 'dashboard', expectedChanged: true);
        $guestRev1 = (string) $res1->json('revision');

        $res1Same = $this->getJson(route('live-sync.revision', [
            'channel' => 'dashboard',
            'since' => $guestRev1,
        ]));
        $this->assertValidRevisionResponse($res1Same, 'dashboard', expectedChanged: false);
        $this->assertSame($guestRev1, $res1Same->json('revision'));

        // 2. Project & build mutations flip guest dashboard revision
        $project = $this->createProject($template, 'Dash App', 'dash-app');
        $res2 = $this->getJson(route('live-sync.revision', [
            'channel' => 'dashboard',
            'since' => $guestRev1,
        ]));
        $this->assertValidRevisionResponse($res2, 'dashboard', expectedChanged: true);
        $guestRev2 = (string) $res2->json('revision');
        $this->assertNotSame($guestRev1, $guestRev2);

        AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'succeeded',
            'format' => 'onedir',
        ]);
        $res3 = $this->getJson(route('live-sync.revision', [
            'channel' => 'dashboard',
            'since' => $guestRev2,
        ]));
        $this->assertValidRevisionResponse($res3, 'dashboard', expectedChanged: true);
        $guestRev3 = (string) $res3->json('revision');

        // 3. Admin-only remote mutations MUST NOT flip guest dashboard revision
        $appA = $this->createManagedApp($this->adminA, 'Admin A App', 'admin-a-dash');
        $deviceA = $this->createDevice($appA, 'PC-ADMIN-A', AppDevice::STATUS_ONLINE, now());

        $resGuestAfterRemote = $this->getJson(route('live-sync.revision', [
            'channel' => 'dashboard',
            'since' => $guestRev3,
        ]));
        $this->assertValidRevisionResponse($resGuestAfterRemote, 'dashboard', expectedChanged: false);
        $this->assertSame($guestRev3, $resGuestAfterRemote->json('revision'));

        // 4. Authenticated Admin A dashboard tracks own + null-owner apps/devices/commands, ignores Admin B
        $authRes1 = $this->actingAs($this->adminA)
            ->getJson(route('live-sync.revision', ['channel' => 'dashboard']));
        $this->assertValidRevisionResponse($authRes1, 'dashboard', expectedChanged: true);
        $authRev1 = (string) $authRes1->json('revision');
        $this->assertNotSame($guestRev3, $authRev1);

        $appB = $this->createManagedApp($this->adminB, 'Admin B App', 'admin-b-dash');
        $deviceB = $this->createDevice($appB, 'PC-ADMIN-B', AppDevice::STATUS_ONLINE, now());
        $this->createCommand($deviceB, ServiceCommand::STATUS_PENDING, now()->addMinutes(5));

        $authAfterB = $this->actingAs($this->adminA)
            ->getJson(route('live-sync.revision', [
                'channel' => 'dashboard',
                'since' => $authRev1,
            ]));
        $this->assertValidRevisionResponse($authAfterB, 'dashboard', expectedChanged: false);

        // Adding pending command on Admin A device flips Admin A revision
        $cmdA = $this->createCommand($deviceA, ServiceCommand::STATUS_PENDING, now()->addSeconds(40));
        $authAfterCmd = $this->actingAs($this->adminA)
            ->getJson(route('live-sync.revision', [
                'channel' => 'dashboard',
                'since' => $authRev1,
            ]));
        $this->assertValidRevisionResponse($authAfterCmd, 'dashboard', expectedChanged: true);
        $authRevAfterCmd = (string) $authAfterCmd->json('revision');

        // 5. Heartbeat timeout online->offline (and command TTL expiry) automatically flips revision without DB write
        $this->travel(120)->seconds();
        $authAfterTimeout = $this->actingAs($this->adminA)
            ->getJson(route('live-sync.revision', [
                'channel' => 'dashboard',
                'since' => $authRevAfterCmd,
            ]));
        $this->assertValidRevisionResponse($authAfterTimeout, 'dashboard', expectedChanged: true);
        $this->assertNotSame($authRevAfterCmd, $authAfterTimeout->json('revision'));
        $this->assertNotNull($cmdA->id);
    }

    public function test_builder_index_and_create_channels_detect_changes_and_expose_existing_slugs(): void
    {
        $template = $this->createTemplate();
        $project = $this->createProject($template, 'Alpha Builder', 'alpha-builder');

        // builder.index baseline + since unchanged
        $idx1 = $this->getJson(route('live-sync.revision', ['channel' => 'builder.index']));
        $this->assertValidRevisionResponse($idx1, 'builder.index', expectedChanged: true);
        $idxRev1 = (string) $idx1->json('revision');

        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.index',
            'since' => $idxRev1,
        ]))->assertOk()->assertJsonPath('changed', false);

        // Raw SQL status mutation without updated_at bump still flips builder.index
        DB::table('app_projects')->where('id', $project->id)->update(['status' => 'built']);
        $idx2 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.index',
            'since' => $idxRev1,
        ]));
        $this->assertValidRevisionResponse($idx2, 'builder.index', expectedChanged: true);
        $idxRev2 = (string) $idx2->json('revision');

        // New build flips builder.index
        AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'building',
            'format' => 'onefile',
        ]);
        $idx3 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.index',
            'since' => $idxRev2,
        ]));
        $this->assertValidRevisionResponse($idx3, 'builder.index', expectedChanged: true);
        $idxRev3 = (string) $idx3->json('revision');

        // Template activation mutation flips builder.index
        $template->update(['is_active' => false]);
        $idx4 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.index',
            'since' => $idxRev3,
        ]));
        $this->assertValidRevisionResponse($idx4, 'builder.index', expectedChanged: true);

        // builder.create returns meta.existing_slugs and updates live when new project added
        $create1 = $this->getJson(route('live-sync.revision', ['channel' => 'builder.create']));
        $this->assertValidRevisionResponse($create1, 'builder.create', expectedChanged: true);
        $this->assertSame(['alpha-builder'], $create1->json('meta.existing_slugs'));
        $createRev1 = (string) $create1->json('revision');

        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.create',
            'since' => $createRev1,
        ]))->assertOk()->assertJsonPath('changed', false);

        $this->createProject($template, 'Beta Builder', 'beta-builder');
        $create2 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.create',
            'since' => $createRev1,
        ]));
        $this->assertValidRevisionResponse($create2, 'builder.create', expectedChanged: true);
        $this->assertSame(['alpha-builder', 'beta-builder'], $create2->json('meta.existing_slugs'));
    }

    public function test_builder_show_edit_and_editor_channels_track_project_mutations_and_handle_404_422(): void
    {
        $template = $this->createTemplate();
        $project = $this->createProject($template, 'Detail Project', 'detail-project');

        $show1 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.show',
            'project_id' => $project->id,
        ]));
        $edit1 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.edit',
            'project_id' => $project->id,
        ]));
        $editor1 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.editor',
            'project_id' => $project->id,
        ]));

        $this->assertValidRevisionResponse($show1, 'builder.show', expectedChanged: true);
        $this->assertValidRevisionResponse($edit1, 'builder.edit', expectedChanged: true);
        $this->assertValidRevisionResponse($editor1, 'builder.editor', expectedChanged: true);

        $showRev1 = (string) $show1->json('revision');
        $editRev1 = (string) $edit1->json('revision');
        $editorRev1 = (string) $editor1->json('revision');

        // since unchanged
        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.show',
            'project_id' => $project->id,
            'since' => $showRev1,
        ]))->assertOk()->assertJsonPath('changed', false);

        // New build flips builder.show
        AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'queued',
            'format' => 'onedir',
        ]);
        $show2 = $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.show',
            'project_id' => $project->id,
            'since' => $showRev1,
        ]));
        $this->assertValidRevisionResponse($show2, 'builder.show', expectedChanged: true);
        $showRev2 = (string) $show2->json('revision');

        // New revision flips show, edit, and editor
        AppRevision::create([
            'app_project_id' => $project->id,
            'revision_number' => 1,
            'features' => ['auto_start' => true],
            'configuration' => ['interval_seconds' => 5],
            'change_summary' => 'Init revision',
        ]);

        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.show',
            'project_id' => $project->id,
            'since' => $showRev2,
        ]))->assertOk()->assertJsonPath('changed', true);

        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.edit',
            'project_id' => $project->id,
            'since' => $editRev1,
        ]))->assertOk()->assertJsonPath('changed', true);

        $this->getJson(route('live-sync.revision', [
            'channel' => 'builder.editor',
            'project_id' => $project->id,
            'since' => $editorRev1,
        ]))->assertOk()->assertJsonPath('changed', true);

        // Missing or non-numeric project_id -> 422
        $this->getJson(route('live-sync.revision', ['channel' => 'builder.show']))->assertStatus(422);
        $this->getJson(route('live-sync.revision', ['channel' => 'builder.edit', 'project_id' => 'abc']))->assertStatus(422);

        // Deleting project -> 404 on show/edit/editor
        $deletedId = $project->id;
        $project->delete();

        $this->getJson(route('live-sync.revision', ['channel' => 'builder.show', 'project_id' => $deletedId]))->assertStatus(404);
        $this->getJson(route('live-sync.revision', ['channel' => 'builder.edit', 'project_id' => $deletedId]))->assertStatus(404);
        $this->getJson(route('live-sync.revision', ['channel' => 'builder.editor', 'project_id' => $deletedId]))->assertStatus(404);
    }

    public function test_invalid_channels_and_cross_endpoint_channels_return_422(): void
    {
        $publicInvalid = $this->getJson(route('live-sync.revision', ['channel' => 'does.not.exist']));
        $publicInvalid->assertStatus(422);
        $this->assertNoStoreCacheHeader($publicInvalid);

        $this->getJson(route('live-sync.revision'))->assertStatus(422);
        $this->getJson(route('live-sync.revision', ['channel' => 'remote.devices']))->assertStatus(422);

        $remoteInvalid = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'does.not.exist']));
        $remoteInvalid->assertStatus(422);
        $this->assertNoStoreCacheHeader($remoteInvalid);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision'))
            ->assertStatus(422);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'builder.index']))
            ->assertStatus(422);
    }

    public function test_remote_endpoint_protects_against_guests_with_302_and_401(): void
    {
        $this->get(route('remote.live-sync.revision', ['channel' => 'remote.devices']))
            ->assertRedirect(route('login'));

        $this->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices']))
            ->assertStatus(401);
    }

    public function test_remote_apps_and_devices_channels_enforce_owner_isolation_and_heartbeat_timeout(): void
    {
        $appA = $this->createManagedApp($this->adminA, 'App A', 'app-a');
        $appShared = $this->createManagedApp(null, 'Shared App', 'app-shared');
        $appB = $this->createManagedApp($this->adminB, 'App B', 'app-b');

        $deviceA = $this->createDevice($appA, 'HOST-A', AppDevice::STATUS_ONLINE, now());
        $deviceShared = $this->createDevice($appShared, 'HOST-SHARED', AppDevice::STATUS_OFFLINE, now()->subMinutes(10));
        $deviceB = $this->createDevice($appB, 'HOST-B', AppDevice::STATUS_ONLINE, now());

        // remote.apps baseline + since unchanged
        $apps1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps']));
        $this->assertValidRevisionResponse($apps1, 'remote.apps', expectedChanged: true);
        $appsRev1 = (string) $apps1->json('revision');

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps', 'since' => $appsRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // remote.devices baseline + since unchanged
        $dev1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices']));
        $this->assertValidRevisionResponse($dev1, 'remote.devices', expectedChanged: true);
        $devRev1 = (string) $dev1->json('revision');

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices', 'since' => $devRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Admin B mutating own app, device, enrollment, heartbeat, service_status, release MUST NOT affect Admin A
        DeviceEnrollment::create([
            'managed_app_id' => $appB->id,
            'enrollment_code' => 'ENROLL-B-' . Str::upper(Str::random(6)),
            'status' => DeviceEnrollment::STATUS_PENDING,
        ]);
        DeviceHeartbeat::create([
            'device_id' => $deviceB->id,
            'app_version' => '1.0.1',
            'received_at' => now(),
        ]);
        ServiceStatus::create([
            'device_id' => $deviceB->id,
            'service_key' => 'screenshot_service',
            'current_status' => 'Running',
            'active_config_version' => 1,
            'reported_at' => now(),
        ]);
        AppRelease::create([
            'managed_app_id' => $appB->id,
            'version' => '1.1.0',
            'artifact_path' => 'builds/b/1.1.0/app.exe',
            'sha256_checksum' => hash('sha256', 'b-1.1.0'),
            'is_active' => true,
        ]);
        $deviceB->update(['hostname' => 'HOST-B-RENAMED']);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps', 'since' => $appsRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices', 'since' => $devRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Admin A enrollment flips remote.apps
        DeviceEnrollment::create([
            'managed_app_id' => $appA->id,
            'enrollment_code' => 'ENROLL-A-' . Str::upper(Str::random(6)),
            'status' => DeviceEnrollment::STATUS_PENDING,
        ]);
        $apps2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps', 'since' => $appsRev1]));
        $this->assertValidRevisionResponse($apps2, 'remote.apps', expectedChanged: true);
        $appsRev2 = (string) $apps2->json('revision');

        // Raw SQL Offline -> Online update on shared null-owner device flips remote.devices
        DB::table('app_devices')->where('id', $deviceShared->id)->update([
            'status' => AppDevice::STATUS_ONLINE,
            'last_seen_at' => now()->format('Y-m-d H:i:s'),
        ]);
        $dev2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices', 'since' => $devRev1]));
        $this->assertValidRevisionResponse($dev2, 'remote.devices', expectedChanged: true);
        $devRev2 = (string) $dev2->json('revision');

        // Service status update on Admin A device flips remote.devices
        ServiceStatus::create([
            'device_id' => $deviceA->id,
            'service_key' => 'screenshot_service',
            'current_status' => 'Running',
            'active_config_version' => 2,
            'reported_at' => now(),
        ]);
        $dev3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices', 'since' => $devRev2]));
        $this->assertValidRevisionResponse($dev3, 'remote.devices', expectedChanged: true);
        $devRev3 = (string) $dev3->json('revision');

        // Heartbeat timeout online -> offline flips BOTH remote.apps and remote.devices WITHOUT DB mutation
        $appsBeforeTimeout = (string) $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps']))
            ->json('revision');
        $this->assertNotSame($appsRev2, $appsBeforeTimeout);

        $this->travel(120)->seconds();

        $appsAfterTimeout = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.apps', 'since' => $appsBeforeTimeout]));
        $this->assertValidRevisionResponse($appsAfterTimeout, 'remote.apps', expectedChanged: true);

        $devAfterTimeout = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.devices', 'since' => $devRev3]));
        $this->assertValidRevisionResponse($devAfterTimeout, 'remote.devices', expectedChanged: true);
    }

    public function test_remote_device_show_and_services_channels_enforce_policy_403_404_and_timeout_flip(): void
    {
        $appA = $this->createManagedApp($this->adminA, 'App A', 'app-a-dev');
        $deviceA = $this->createDevice($appA, 'DEV-A-01', AppDevice::STATUS_ONLINE, now());

        // Admin B receives 403 on Admin A's device
        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
            ]))
            ->assertStatus(403);

        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => $deviceA->id,
            ]))
            ->assertStatus(403);

        // Missing device returns 404; invalid/missing param returns 422
        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => 999999,
            ]))
            ->assertStatus(404);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => 999999,
            ]))
            ->assertStatus(404);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.device.show']))
            ->assertStatus(422);

        // Admin A baseline + since unchanged
        $show1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
            ]));
        $svc1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => $deviceA->id,
            ]));

        $this->assertValidRevisionResponse($show1, 'remote.device.show', expectedChanged: true);
        $this->assertValidRevisionResponse($svc1, 'remote.services', expectedChanged: true);
        $this->assertTrue($show1->json('meta.is_online'));

        $showRev1 = (string) $show1->json('revision');
        $svcRev1 = (string) $svc1->json('revision');

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
                'since' => $showRev1,
            ]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Mutating service_status flips both remote.device.show and remote.services
        ServiceStatus::create([
            'device_id' => $deviceA->id,
            'service_key' => 'screenshot_service',
            'current_status' => 'Paused',
            'active_config_version' => 1,
            'reported_at' => now(),
        ]);

        $show2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
                'since' => $showRev1,
            ]));
        $svc2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => $deviceA->id,
                'since' => $svcRev1,
            ]));
        $this->assertValidRevisionResponse($show2, 'remote.device.show', expectedChanged: true);
        $this->assertValidRevisionResponse($svc2, 'remote.services', expectedChanged: true);

        $showRev2 = (string) $show2->json('revision');
        $svcRev2 = (string) $svc2->json('revision');

        // Inserting a log flips remote.device.show
        ServiceLog::create([
            'managed_app_id' => $appA->id,
            'device_id' => $deviceA->id,
            'service_key' => 'screenshot_service',
            'level' => 'info',
            'event_type' => 'agent_event',
            'message' => 'Device log entry',
            'created_at' => now(),
        ]);
        $show3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
                'since' => $showRev2,
            ]));
        $this->assertValidRevisionResponse($show3, 'remote.device.show', expectedChanged: true);
        $showRev3 = (string) $show3->json('revision');

        // Updating service definition flips remote.services
        $def = ServiceDefinition::firstOrFail();
        $def->forceFill(['updated_at' => now()->addSecond()])->save();
        $svc3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => $deviceA->id,
                'since' => $svcRev2,
            ]));
        $this->assertValidRevisionResponse($svc3, 'remote.services', expectedChanged: true);
        $svcRev3 = (string) $svc3->json('revision');

        // Heartbeat timeout automatically flips remote.device.show and remote.services
        $this->travel(120)->seconds();

        $showTimeout = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.device.show',
                'device_id' => $deviceA->id,
                'since' => $showRev3,
            ]));
        $this->assertValidRevisionResponse($showTimeout, 'remote.device.show', expectedChanged: true);
        $this->assertFalse($showTimeout->json('meta.is_online'));

        $svcTimeout = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.services',
                'device_id' => $deviceA->id,
                'since' => $svcRev3,
            ]));
        $this->assertValidRevisionResponse($svcTimeout, 'remote.services', expectedChanged: true);
        $this->assertFalse($svcTimeout->json('meta.is_online'));
    }

    public function test_remote_configs_and_capture_rules_channels_return_active_version_and_enforce_scope_isolation(): void
    {
        // Capture rules works cleanly with optional scope when admin has 0 apps
        $crEmpty = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.capture-rules']));
        $this->assertValidRevisionResponse($crEmpty, 'remote.capture-rules', expectedChanged: true);
        $this->assertNull($crEmpty->json('meta.scope'));
        $this->assertSame(0, $crEmpty->json('meta.active_version'));

        $appA = $this->createManagedApp($this->adminA, 'Config App A', 'cfg-app-a');
        $deviceA = $this->createDevice($appA, 'CFG-PC-A', AppDevice::STATUS_ONLINE, now());

        // remote.configs baseline (active_version = 0)
        $cfg1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
                'service' => 'screenshot_service',
            ]));
        $this->assertValidRevisionResponse($cfg1, 'remote.configs', expectedChanged: true);
        $this->assertSame(0, $cfg1->json('meta.active_version'));
        $cfgRev1 = (string) $cfg1->json('revision');

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
                'service' => 'screenshot_service',
                'since' => $cfgRev1,
            ]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Insert ServiceConfig v1 -> flips revision & meta.active_version === 1
        ServiceConfig::create([
            'managed_app_id' => $appA->id,
            'device_id' => null,
            'service_key' => 'screenshot_service',
            'config_version' => 1,
            'config_json' => ['interval_seconds' => 10],
            'is_active' => true,
            'updated_by' => $this->adminA->id,
        ]);
        $cfg2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
                'service' => 'screenshot_service',
                'since' => $cfgRev1,
            ]));
        $this->assertValidRevisionResponse($cfg2, 'remote.configs', expectedChanged: true);
        $this->assertSame(1, $cfg2->json('meta.active_version'));
        $cfgRev2 = (string) $cfg2->json('revision');

        // Insert ServiceConfig v2 -> flips revision & meta.active_version === 2
        ServiceConfig::where('managed_app_id', $appA->id)
            ->where('service_key', 'screenshot_service')
            ->update(['is_active' => false]);
        ServiceConfig::create([
            'managed_app_id' => $appA->id,
            'device_id' => null,
            'service_key' => 'screenshot_service',
            'config_version' => 2,
            'config_json' => ['interval_seconds' => 25],
            'is_active' => true,
            'updated_by' => $this->adminA->id,
        ]);
        $cfg3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
                'service' => 'screenshot_service',
                'since' => $cfgRev2,
            ]));
        $this->assertValidRevisionResponse($cfg3, 'remote.configs', expectedChanged: true);
        $this->assertSame(2, $cfg3->json('meta.active_version'));

        // Device scope works for Admin A
        $devCfg = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "device-{$deviceA->id}",
                'service' => 'screenshot_service',
            ]));
        $this->assertValidRevisionResponse($devCfg, 'remote.configs', expectedChanged: true);
        $this->assertSame("device-{$deviceA->id}", $devCfg->json('meta.scope'));

        // Admin B receives 403 on Admin A's app scope and device scope (configs & capture-rules)
        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
                'service' => 'screenshot_service',
            ]))
            ->assertStatus(403);

        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "device-{$deviceA->id}",
                'service' => 'screenshot_service',
            ]))
            ->assertStatus(403);

        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.capture-rules',
                'scope' => "app-{$appA->id}",
            ]))
            ->assertStatus(403);

        $this->actingAs($this->adminB)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.capture-rules',
                'scope' => "device-{$deviceA->id}",
            ]))
            ->assertStatus(403);

        // Missing scope record -> 404; invalid/missing params -> 422
        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => 'app-999999',
                'service' => 'screenshot_service',
            ]))
            ->assertStatus(404);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => 'device-999999',
                'service' => 'screenshot_service',
            ]))
            ->assertStatus(404);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => 'invalid-scope',
                'service' => 'screenshot_service',
            ]))
            ->assertStatus(422);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.configs',
                'scope' => "app-{$appA->id}",
            ]))
            ->assertStatus(422);

        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.capture-rules',
                'scope' => 'app-999999',
            ]))
            ->assertStatus(404);

        // remote.capture-rules with default scope tracks browser_capture_service config updates
        $cr1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.capture-rules']));
        $this->assertValidRevisionResponse($cr1, 'remote.capture-rules', expectedChanged: true);
        $this->assertSame("app-{$appA->id}", $cr1->json('meta.scope'));
        $crRev1 = (string) $cr1->json('revision');

        ServiceConfig::create([
            'managed_app_id' => $appA->id,
            'device_id' => null,
            'service_key' => CaptureRuleConfigService::SERVICE_KEY,
            'config_version' => 1,
            'config_json' => CaptureRuleConfigService::defaultConfig(),
            'is_active' => true,
            'updated_by' => $this->adminA->id,
        ]);

        $cr2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', [
                'channel' => 'remote.capture-rules',
                'since' => $crRev1,
            ]));
        $this->assertValidRevisionResponse($cr2, 'remote.capture-rules', expectedChanged: true);
        $this->assertSame(1, $cr2->json('meta.active_version'));
    }

    public function test_remote_commands_logs_and_releases_channels_enforce_scoping_and_detect_mutations(): void
    {
        $appA = $this->createManagedApp($this->adminA, 'Ops App A', 'ops-app-a');
        $appShared = $this->createManagedApp(null, 'Ops Shared', 'ops-shared');
        $appB = $this->createManagedApp($this->adminB, 'Ops App B', 'ops-app-b');

        $deviceA = $this->createDevice($appA, 'OPS-PC-A', AppDevice::STATUS_ONLINE, now());
        $deviceB = $this->createDevice($appB, 'OPS-PC-B', AppDevice::STATUS_ONLINE, now());

        $cmdA = $this->createCommand($deviceA, ServiceCommand::STATUS_PENDING, now()->addMinutes(5));

        // 1. remote.commands
        $cmdRes1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.commands']));
        $this->assertValidRevisionResponse($cmdRes1, 'remote.commands', expectedChanged: true);
        $cmdRev1 = (string) $cmdRes1->json('revision');

        // Admin B command does not affect Admin A
        $this->createCommand($deviceB, ServiceCommand::STATUS_PENDING, now()->addMinutes(5));
        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.commands', 'since' => $cmdRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Raw SQL mutation pending -> succeeded with result_message flips remote.commands
        DB::table('service_commands')->where('id', $cmdA->id)->update([
            'status' => ServiceCommand::STATUS_SUCCEEDED,
            'result_message' => 'Service restarted cleanly',
        ]);
        $cmdRes2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.commands', 'since' => $cmdRev1]));
        $this->assertValidRevisionResponse($cmdRes2, 'remote.commands', expectedChanged: true);

        // 2. remote.logs (matches ServiceLogController::index scoping)
        $logRes1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.logs']));
        $this->assertValidRevisionResponse($logRes1, 'remote.logs', expectedChanged: true);
        $logRev1 = (string) $logRes1->json('revision');

        // Admin B log (appB OR actor=adminB with null app) MUST NOT affect Admin A
        ServiceLog::create([
            'managed_app_id' => $appB->id,
            'actor_user_id' => $this->adminB->id,
            'service_key' => 'system',
            'level' => 'info',
            'event_type' => 'admin_audit',
            'message' => 'Admin B private log',
            'created_at' => now(),
        ]);
        ServiceLog::create([
            'managed_app_id' => null,
            'actor_user_id' => $this->adminB->id,
            'service_key' => 'auth',
            'level' => 'info',
            'event_type' => 'admin_audit',
            'message' => 'Admin B login log',
            'created_at' => now(),
        ]);
        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.logs', 'since' => $logRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Actor-only log for Admin A (managed_app_id = null, actor_user_id = adminA) DOES flip Admin A
        ServiceLog::create([
            'managed_app_id' => null,
            'actor_user_id' => $this->adminA->id,
            'service_key' => 'auth',
            'level' => 'info',
            'event_type' => 'admin_audit',
            'message' => 'Admin A login log',
            'created_at' => now(),
        ]);
        $logRes2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.logs', 'since' => $logRev1]));
        $this->assertValidRevisionResponse($logRes2, 'remote.logs', expectedChanged: true);
        $logRev2 = (string) $logRes2->json('revision');

        // Null-owner shared app log DOES flip Admin A
        ServiceLog::create([
            'managed_app_id' => $appShared->id,
            'service_key' => 'screenshot_service',
            'level' => 'warning',
            'event_type' => 'agent_event',
            'message' => 'Shared app warning',
            'created_at' => now(),
        ]);
        $logRes3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.logs', 'since' => $logRev2]));
        $this->assertValidRevisionResponse($logRes3, 'remote.logs', expectedChanged: true);

        // 3. remote.releases
        $relRes1 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.releases']));
        $this->assertValidRevisionResponse($relRes1, 'remote.releases', expectedChanged: true);
        $relRev1 = (string) $relRes1->json('revision');

        // Admin B release MUST NOT flip Admin A
        AppRelease::create([
            'managed_app_id' => $appB->id,
            'version' => '2.0.0',
            'artifact_path' => 'builds/ops-b/2.0.0/app.exe',
            'sha256_checksum' => hash('sha256', 'ops-b-2.0.0'),
            'is_active' => true,
        ]);
        $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.releases', 'since' => $relRev1]))
            ->assertOk()
            ->assertJsonPath('changed', false);

        // Creating and switching active release on Admin A app flips remote.releases
        $rel1 = AppRelease::create([
            'managed_app_id' => $appA->id,
            'version' => '1.1.0',
            'artifact_path' => 'builds/ops-a/1.1.0/app.exe',
            'sha256_checksum' => hash('sha256', 'ops-a-1.1.0'),
            'is_active' => false,
        ]);
        $rel2 = AppRelease::create([
            'managed_app_id' => $appA->id,
            'version' => '1.2.0',
            'artifact_path' => 'builds/ops-a/1.2.0/app.exe',
            'sha256_checksum' => hash('sha256', 'ops-a-1.2.0'),
            'is_active' => true,
        ]);

        $relRes2 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.releases', 'since' => $relRev1]));
        $this->assertValidRevisionResponse($relRes2, 'remote.releases', expectedChanged: true);
        $relRev2 = (string) $relRes2->json('revision');

        // Switching active release in-place via raw SQL still flips revision
        DB::table('app_releases')->where('id', $rel2->id)->update(['is_active' => false]);
        DB::table('app_releases')->where('id', $rel1->id)->update(['is_active' => true]);

        $relRes3 = $this->actingAs($this->adminA)
            ->getJson(route('remote.live-sync.revision', ['channel' => 'remote.releases', 'since' => $relRev2]));
        $this->assertValidRevisionResponse($relRes3, 'remote.releases', expectedChanged: true);
    }

    private function assertValidRevisionResponse(TestResponse $response, string $channel, bool $expectedChanged): void
    {
        $response->assertOk()
            ->assertJsonStructure([
                'channel',
                'revision',
                'changed',
                'server_time',
                'meta',
            ])
            ->assertJsonPath('channel', $channel)
            ->assertJsonPath('changed', $expectedChanged);

        $revision = $response->json('revision');
        $this->assertIsString($revision);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $revision);
        $this->assertIsString($response->json('server_time'));
        $this->assertIsArray($response->json('meta'));

        $this->assertNoStoreCacheHeader($response);
    }

    private function assertNoStoreCacheHeader(TestResponse $response): void
    {
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
    }

    private function createTemplate(): AppTemplate
    {
        return AppTemplate::create([
            'name' => 'LoveYou Base',
            'slug' => 'loveyou-' . Str::lower(Str::random(6)),
            'version' => '1.0.0',
            'source_path' => 'D:/KULIAH/KODINGAN/screenshotusingpy',
            'is_active' => true,
        ]);
    }

    private function createProject(AppTemplate $template, string $name, string $slug): AppProject
    {
        return AppProject::create([
            'app_template_id' => $template->id,
            'name' => $name,
            'slug' => $slug,
            'status' => 'draft',
            'features' => ['auto_start' => true],
            'configuration' => ['interval_seconds' => 10],
        ]);
    }

    private function createManagedApp(?User $owner, string $name, string $slug): ManagedApp
    {
        return ManagedApp::create([
            'owner_id' => $owner?->id,
            'name' => $name,
            'slug' => $slug,
            'current_version' => '1.0.0',
            'build_status' => 'idle',
            'is_active' => true,
        ]);
    }

    private function createDevice(
        ManagedApp $app,
        string $hostname,
        string $status,
        $lastSeenAt = null,
        $revokedAt = null,
    ): AppDevice {
        return AppDevice::create([
            'device_uuid' => (string) Str::uuid(),
            'managed_app_id' => $app->id,
            'device_code' => 'DEV-' . Str::upper(Str::random(8)),
            'hostname' => $hostname,
            'app_version' => '1.0.0',
            'status' => $status,
            'last_seen_at' => $lastSeenAt,
            'revoked_at' => $revokedAt,
        ]);
    }

    private function createCommand(AppDevice $device, string $status, $expiresAt): ServiceCommand
    {
        return ServiceCommand::create([
            'command_id' => (string) Str::uuid(),
            'device_id' => $device->id,
            'service_key' => 'screenshot_service',
            'action' => 'restart',
            'status' => $status,
            'expires_at' => $expiresAt,
        ]);
    }
}
