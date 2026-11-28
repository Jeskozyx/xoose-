<?php

namespace Tests\Feature;

use App\Models\AppBuild;
use App\Models\AppDevice;
use App\Models\AppProject;
use App\Models\AppTemplate;
use App\Models\ManagedApp;
use App\Models\ServiceCommand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://demo.supabase.co/rest/v1',
            'services.supabase.key' => 'test-anon-key',
            'remote-control.heartbeat_timeout_seconds' => 90,
        ]);

        Http::preventStrayRequests();
    }

    public function test_guest_view_renders_deduplicated_supabase_folders_builder_metrics_and_locked_remote_metrics(): void
    {
        $admin = User::factory()->create();
        $template = $this->createTemplate();

        $builtProject = AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'LoveYou Studio',
            'slug' => 'loveyou-studio',
            'status' => 'built',
            'created_by' => $admin->id,
        ]);

        AppBuild::create([
            'app_project_id' => $builtProject->id,
            'status' => 'succeeded',
            'format' => 'onedir',
        ]);

        AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Draft App',
            'slug' => 'draft-app',
            'status' => 'draft',
            'created_by' => $admin->id,
        ]);

        // Remote data exists in DB, but guests must not receive admin-only remote metrics
        $managedApp = ManagedApp::create([
            'owner_id' => $admin->id,
            'name' => 'Secret Managed App',
            'slug' => 'secret-managed-app',
        ]);
        $this->createDevice($managedApp, 'ADMIN-PC', AppDevice::STATUS_ONLINE, now());

        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response([
                ['id' => 12, 'nama' => '  Roedi  ', 'status' => 'yes', 'tanggal_date' => '2026-11-26'],
                ['id' => 11, 'nama' => 'roedi', 'status' => 'yes', 'tanggal_date' => '2026-11-25'],
                ['id' => 10, 'nama' => '   ', 'status' => 'yes', 'tanggal_date' => '2026-11-25'],
                ['id' => 9, 'nama' => 'Sinta', 'status' => 'yes', 'tanggal_date' => '2026-11-24'],
            ], 200),
            'https://demo.supabase.co/rest/v1/hasil_ss*' => function (HttpClientRequest $request) {
                $userName = $request->data()['user_name'] ?? '';
                if ($userName === 'eq.Roedi') {
                    return Http::response([['id' => 1]], 206, ['Content-Range' => '0-0/7']);
                }

                return Http::response([], 200, ['Content-Range' => '*/0']);
            },
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('folders', function (array $folders): bool {
                return count($folders) === 2
                    && $folders[0]['title'] === 'Roedi'
                    && $folders[0]['items'] === 7
                    && $folders[0]['avatars'] === []
                    && $folders[1]['title'] === 'Sinta'
                    && $folders[1]['items'] === 0
                    && $folders[1]['avatars'] === [];
            })
            ->assertViewHas('metrics', [
                'folders_count' => 2,
                'folders_with_captures_count' => 1,
                'empty_folders_count' => 1,
                'total_screenshots' => 7,
                'projects_count' => 2,
                'built_projects_count' => 1,
                'managed_apps_count' => 0,
                'devices_count' => 0,
                'online_devices_count' => 0,
                'offline_devices_count' => 0,
                'pending_commands_count' => 0,
            ])
            ->assertViewHas('ecosystem', function (array $ecosystem): bool {
                return $ecosystem['supabase_host'] === 'demo.supabase.co'
                    && $ecosystem['supabase_base_url'] === 'https://demo.supabase.co'
                    && $ecosystem['supabase_configured'] === true
                    && $ecosystem['supabase_connected'] === true
                    && $ecosystem['supabase_status'] === 'online'
                    && $ecosystem['supabase_error'] === null
                    && is_bool($ecosystem['template_ready'])
                    && is_bool($ecosystem['engine_ready']);
            });

        $this->get('/dashboard')->assertOk();
    }

    public function test_authenticated_admin_view_scopes_owned_and_null_owner_apps_devices_and_commands(): void
    {
        $adminA = User::factory()->create();
        $adminB = User::factory()->create();

        $ownedApp = ManagedApp::create([
            'owner_id' => $adminA->id,
            'name' => 'Owned App',
            'slug' => 'owned-app',
        ]);
        $sharedNullOwnerApp = ManagedApp::create([
            'owner_id' => null,
            'name' => 'Shared Unowned App',
            'slug' => 'shared-unowned-app',
        ]);
        $otherAdminApp = ManagedApp::create([
            'owner_id' => $adminB->id,
            'name' => 'Other Admin App',
            'slug' => 'other-admin-app',
        ]);

        // Owned app: 1 live online, 1 stale heartbeat, 1 revoked
        $ownedOnline = $this->createDevice($ownedApp, 'OWNED-ONLINE', AppDevice::STATUS_ONLINE, now()->subSeconds(10));
        $this->createDevice($ownedApp, 'OWNED-STALE', AppDevice::STATUS_ONLINE, now()->subSeconds(300));
        $this->createDevice($ownedApp, 'OWNED-REVOKED', AppDevice::STATUS_ONLINE, now(), now()->subMinute());

        // Null-owner app: 1 live online
        $sharedOnline = $this->createDevice($sharedNullOwnerApp, 'SHARED-ONLINE', AppDevice::STATUS_ONLINE, now()->subSeconds(20));

        // Other admin app: 1 live online (must be excluded)
        $otherOnline = $this->createDevice($otherAdminApp, 'OTHER-ONLINE', AppDevice::STATUS_ONLINE, now()->subSeconds(5));

        // Commands: 1 active pending (owned), 1 active delivered (null-owner), 1 expired pending (excluded),
        // 1 succeeded (excluded), 1 active pending on other admin's device (excluded)
        $this->createCommand($ownedOnline, ServiceCommand::STATUS_PENDING, now()->addMinutes(5));
        $this->createCommand($ownedOnline, ServiceCommand::STATUS_PENDING, now()->subMinute());
        $this->createCommand($ownedOnline, ServiceCommand::STATUS_SUCCEEDED, now()->addMinutes(5));
        $this->createCommand($sharedOnline, ServiceCommand::STATUS_DELIVERED, now()->addMinutes(5));
        $this->createCommand($otherOnline, ServiceCommand::STATUS_PENDING, now()->addMinutes(5));

        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response([], 200),
        ]);

        $response = $this->actingAs($adminA)->get('/');

        $response->assertOk()
            ->assertViewHas('metrics', function (array $metrics): bool {
                return $metrics['managed_apps_count'] === 2
                    && $metrics['devices_count'] === 4
                    && $metrics['online_devices_count'] === 2
                    && $metrics['offline_devices_count'] === 2
                    && $metrics['pending_commands_count'] === 2;
            })
            ->assertViewHas('recentDevices', function ($recentDevices): bool {
                $hostnames = $recentDevices->pluck('hostname')->all();

                return count($hostnames) === 4
                    && in_array('OWNED-ONLINE', $hostnames, true)
                    && in_array('SHARED-ONLINE', $hostnames, true)
                    && ! in_array('OTHER-ONLINE', $hostnames, true);
            });
    }

    public function test_dashboard_empty_state_is_online_and_skips_hasil_ss_pool(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response([], 200),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewHas('folders', [])
            ->assertViewHas('metrics', fn (array $m) => $m['folders_count'] === 0 && $m['total_screenshots'] === 0 && $m['projects_count'] === 0)
            ->assertViewHas('ecosystem', fn (array $e) => $e['supabase_configured'] === true && $e['supabase_connected'] === true && $e['supabase_status'] === 'online' && $e['supabase_error'] === null);

        Http::assertSentCount(1);
    }

    public function test_dashboard_reports_supabase_offline_on_http_error_without_leaking_body(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response('SECRET_POSTGRES_TRACE', 500),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('SECRET_POSTGRES_TRACE')
            ->assertViewHas('folders', [])
            ->assertViewHas('ecosystem', function (array $ecosystem): bool {
                return $ecosystem['supabase_configured'] === true
                    && $ecosystem['supabase_connected'] === false
                    && $ecosystem['supabase_status'] === 'offline'
                    && is_string($ecosystem['supabase_error'])
                    && str_contains($ecosystem['supabase_error'], '500')
                    && ! str_contains($ecosystem['supabase_error'], 'SECRET_POSTGRES_TRACE');
            });
    }

    public function test_dashboard_reports_supabase_offline_on_connection_exception_without_leaking_exception(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => fn () => throw new ConnectionException('cURL error 28: internal-secret-host'),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('internal-secret-host')
            ->assertViewHas('folders', [])
            ->assertViewHas('ecosystem', function (array $ecosystem): bool {
                return $ecosystem['supabase_configured'] === true
                    && $ecosystem['supabase_connected'] === false
                    && $ecosystem['supabase_status'] === 'offline'
                    && is_string($ecosystem['supabase_error'])
                    && ! str_contains($ecosystem['supabase_error'], 'internal-secret-host');
            });
    }

    public function test_dashboard_and_folders_handle_missing_supabase_config_without_outbound_requests(): void
    {
        config([
            'services.supabase.url' => '',
            'services.supabase.key' => '',
        ]);

        Http::fake();

        $this->get('/')
            ->assertOk()
            ->assertViewHas('folders', [])
            ->assertViewHas('ecosystem', function (array $ecosystem): bool {
                return $ecosystem['supabase_configured'] === false
                    && $ecosystem['supabase_connected'] === false
                    && $ecosystem['supabase_status'] === 'unconfigured'
                    && is_string($ecosystem['supabase_error'])
                    && $ecosystem['supabase_base_url'] === '';
            });

        $this->get('/folders')
            ->assertOk()
            ->assertViewHas('folders', [])
            ->assertViewHas('screenshots', []);

        Http::assertNothingSent();
    }

    public function test_dashboard_and_folders_handle_non_array_and_malformed_json_responses(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response(['error' => 'unexpected object'], 200),
            'https://demo.supabase.co/rest/v1/hasil_ss*' => Http::response('"not-an-array"', 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('folders', [])
            ->assertViewHas('ecosystem', fn (array $e) => $e['supabase_connected'] === false && $e['supabase_status'] === 'offline');

        $this->get('/folders?folder=Roedi')
            ->assertOk()
            ->assertViewHas('screenshots', [])
            ->assertViewHas('userResponse', null);
    }

    public function test_store_folder_validates_missing_whitespace_non_string_and_oversized_nama(): void
    {
        Http::fake();

        $this->postJson('/api/folders', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama');

        $this->postJson('/api/folders', ['nama' => "   \t\n  "])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama');

        $this->postJson('/api/folders', ['nama' => ['not', 'a', 'string']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama');

        $this->postJson('/api/folders', ['nama' => str_repeat('a', 256)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama');

        Http::assertNothingSent();
    }

    public function test_store_folder_rejects_case_insensitive_duplicate_names(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response([
                ['id' => 1, 'nama' => 'Roedi'],
            ], 200),
        ]);

        $this->postJson('/api/folders', ['nama' => '  roedi  '])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors('nama');

        Http::assertSentCount(1);
        Http::assertNotSent(fn (HttpClientRequest $req) => $req->method() === 'POST');
    }

    public function test_store_folder_creates_trimmed_folder_and_returns_created_json(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => function (HttpClientRequest $request) {
                if ($request->method() === 'GET') {
                    return Http::response([], 200);
                }

                return Http::response([
                    ['id' => 99, 'nama' => 'Nadia', 'status' => 'yes', 'tanggal_date' => now()->toDateString()],
                ], 201);
            },
        ]);

        $this->postJson('/api/folders', ['nama' => '  Nadia  '])
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'folder' => [
                    'title' => 'Nadia',
                    'items' => 0,
                ],
                'data' => [
                    ['id' => 99, 'nama' => 'Nadia'],
                ],
            ]);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/user_responses')
                && ($request['nama'] ?? null) === 'Nadia'
                && ($request['status'] ?? null) === 'yes';
        });
    }

    public function test_dashboard_handles_pool_count_fallback_and_partial_pool_errors(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response([
                ['id' => 1, 'nama' => 'Alpha', 'status' => 'yes'],
                ['id' => 2, 'nama' => 'Beta', 'status' => 'yes'],
                ['id' => 3, 'nama' => 'Gamma', 'status' => 'yes'],
            ], 200),
            'https://demo.supabase.co/rest/v1/hasil_ss*' => function (HttpClientRequest $request) {
                $userName = $request->data()['user_name'] ?? '';
                if ($userName === 'eq.Alpha') {
                    // Missing Content-Range header -> fallback to array count
                    return Http::response([['id' => 1], ['id' => 2], ['id' => 3]], 200);
                }
                if ($userName === 'eq.Beta') {
                    // Non-array JSON response -> safely returns 0
                    return Http::response('"bad-json"', 200);
                }

                // Partial upstream error on Gamma -> safely returns 0 without crashing page
                return Http::response('pool failure', 500);
            },
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('folders', function (array $folders): bool {
                return count($folders) === 3
                    && $folders[0]['title'] === 'Alpha' && $folders[0]['items'] === 3
                    && $folders[1]['title'] === 'Beta' && $folders[1]['items'] === 0
                    && $folders[2]['title'] === 'Gamma' && $folders[2]['items'] === 0;
            })
            ->assertViewHas('ecosystem', fn (array $e) => $e['supabase_connected'] === true && $e['supabase_status'] === 'online');
    }

    public function test_store_folder_returns_503_when_supabase_config_is_missing(): void
    {
        config([
            'services.supabase.url' => '',
            'services.supabase.key' => '',
        ]);
        Http::fake();

        $this->postJson('/api/folders', ['nama' => 'Nadia'])
            ->assertStatus(503)
            ->assertJson(['success' => false]);

        Http::assertNothingSent();
    }

    public function test_store_folder_returns_502_on_upstream_post_error_without_leaking_body(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => function (HttpClientRequest $request) {
                if ($request->method() === 'GET') {
                    return Http::response([], 200);
                }

                return Http::response('RAW_UPSTREAM_PG_SECRET', 500);
            },
        ]);

        $upstreamError = $this->postJson('/api/folders', ['nama' => 'Nadia']);
        $upstreamError->assertStatus(502)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('RAW_UPSTREAM_PG_SECRET', $upstreamError->getContent());
    }

    public function test_store_folder_returns_502_on_duplicate_check_upstream_error_without_leaking_body(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => Http::response('SECRET_CHECK_FAILURE', 500),
        ]);

        $response = $this->postJson('/api/folders', ['nama' => 'Nadia']);
        $response->assertStatus(502)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('SECRET_CHECK_FAILURE', $response->getContent());

        Http::assertNotSent(fn (HttpClientRequest $req) => $req->method() === 'POST');
    }

    public function test_store_folder_returns_503_on_connection_exception_without_leaking_details(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => fn () => throw new ConnectionException('cURL timeout secret-host-99'),
        ]);

        $connError = $this->postJson('/api/folders', ['nama' => 'Nadia']);
        $connError->assertStatus(503)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('secret-host-99', $connError->getContent());
    }

    public function test_store_folder_handles_non_array_json_on_successful_insert(): void
    {
        Http::fake([
            'https://demo.supabase.co/rest/v1/user_responses*' => function (HttpClientRequest $request) {
                if ($request->method() === 'GET') {
                    return Http::response([], 200);
                }

                return Http::response('', 201);
            },
        ]);

        $this->postJson('/api/folders', ['nama' => 'Raka'])
            ->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [],
                'folder' => [
                    'title' => 'Raka',
                    'items' => 0,
                ],
            ]);
    }

    private function createTemplate(): AppTemplate
    {
        return AppTemplate::create([
            'name' => 'LoveYou Base',
            'slug' => 'loveyou-base-' . Str::lower(Str::random(6)),
            'version' => '1.0.0',
            'source_path' => 'D:/KULIAH/KODINGAN/screenshotusingpy',
        ]);
    }

    private function createDevice(
        ManagedApp $app,
        string $hostname,
        string $status,
        $lastSeenAt = null,
        $revokedAt = null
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
