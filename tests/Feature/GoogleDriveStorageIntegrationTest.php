<?php

namespace Tests\Feature;

use App\Models\AppDevice;
use App\Models\ManagedApp;
use App\Models\User;
use App\Services\Storage\GoogleDriveStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleDriveStorageIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.google_drive.client_id' => 'test-client-id.apps.googleusercontent.com',
            'services.google_drive.client_secret' => 'test-client-secret',
            'services.google_drive.refresh_token' => '1//0test-refresh-token',
            'services.google_drive.root_folder_id' => '191usRAvs5h4tcwk9Attv8gnrJ-Uz8Zk4',
            'services.supabase.url' => 'https://example.supabase.co/rest/v1',
            'services.supabase.key' => 'sb_publishable_test_key',
            'services.supabase.service_key' => null,
        ]);
    }

    public function test_google_drive_service_uploads_with_401_token_refresh_fallback(): void
    {
        $tokenCalls = 0;
        $uploadCalls = 0;

        Http::fake([
            'https://oauth2.googleapis.com/token' => function () use (&$tokenCalls) {
                $tokenCalls++;
                return Http::response([
                    'access_token' => $tokenCalls === 1 ? 'expired-token-1' : 'fresh-token-2',
                    'expires_in' => 3599,
                    'token_type' => 'Bearer',
                ], 200);
            },
            'https://www.googleapis.com/drive/v3/files*' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response(['files' => []], 200);
                }
                if (str_contains((string) ($req->data()['name'] ?? ''), 'DEV-01')) {
                    return Http::response(['id' => 'folderDevice01'], 200);
                }
                return Http::response(['id' => 'folderDate01'], 200);
            },
            'https://www.googleapis.com/upload/drive/v3/files*' => function (Request $req) use (&$uploadCalls) {
                $uploadCalls++;
                if ($uploadCalls === 1) {
                    return Http::response(['error' => ['code' => 401, 'message' => 'Invalid Credentials']], 401);
                }
                $this->assertTrue($req->hasHeader('Authorization', 'Bearer fresh-token-2'));
                return Http::response([
                    'id' => 'gdriveFileAbc123456',
                    'name' => 'ss_test.webp',
                    'size' => '1234',
                    'mimeType' => 'image/webp',
                ], 200);
            },
        ]);

        $drive = app(GoogleDriveStorageService::class);
        $result = $drive->uploadScreenshot('FAKE_WEBP_BYTES', 'ss_test.webp', 'DEV-01', 'image/webp', '2026-11-29');

        $this->assertSame('gdrive', $result['provider']);
        $this->assertSame('gdriveFileAbc123456', $result['file_id']);
        $this->assertSame('folderDate01', $result['folder_id']);
        $this->assertSame(2, $tokenCalls);
        $this->assertSame(2, $uploadCalls);
    }

    public function test_agent_screenshot_endpoint_authenticates_device_uploads_to_gdrive_and_logs_supabase(): void
    {
        $rawToken = 'xly_dev_' . str_repeat('ab', 32);
        $app = ManagedApp::create([
            'name' => 'LoveYou Test App',
            'slug' => 'loveyou-test',
            'is_active' => true,
        ]);
        $device = AppDevice::create([
            'managed_app_id' => $app->id,
            'device_uuid' => '11111111-2222-3333-4444-555555555555',
            'device_code' => 'DEV-DRIVE01',
            'hostname' => 'DESKTOP-LOVEYOU',
            'token_hash' => hash('sha256', $rawToken),
            'status' => AppDevice::STATUS_ONLINE,
        ]);

        // Unauthenticated call must fail 401
        $this->postJson('/api/v1/agent/screenshots', [])->assertStatus(401);

        $capturedSupabasePayload = null;
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'drive-tok-1', 'expires_in' => 3599], 200),
            'https://www.googleapis.com/drive/v3/files*' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response(['files' => []], 200);
                }
                return Http::response(['id' => 'folderId12345'], 200);
            },
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'gdriveUploadedFile987654',
                'name' => 'ss_desktop.webp',
                'size' => '512',
                'mimeType' => 'image/webp',
            ], 200),
            'https://example.supabase.co/rest/v1/hasil_ss*' => function (Request $req) use (&$capturedSupabasePayload) {
                $capturedSupabasePayload = $req->data();
                return Http::response([['id' => 991, 'filename' => 'ss_desktop.webp']], 201);
            },
        ]);

        $fakeImage = UploadedFile::fake()->createWithContent('ss_desktop.webp', 'RIFF....WEBPFAKE');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->post('/api/v1/agent/screenshots', [
            'screenshot' => $fakeImage,
            'filename' => 'ss_desktop.webp',
            'user_name' => 'Roedi',
            'resolution' => '1920x1080',
            'active_window' => 'Google Chrome',
            'source' => 'desktop_mss',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'storage_provider' => 'gdrive',
                'gdrive_file_id' => 'gdriveUploadedFile987654',
                'storage_path' => 'gdrive://gdriveUploadedFile987654',
                'image_url' => '/remote/media/gdrive/gdriveUploadedFile987654',
                'user_name' => 'Roedi',
            ]);

        $this->assertNotNull($capturedSupabasePayload);
        $this->assertSame('/remote/media/gdrive/gdriveUploadedFile987654', $capturedSupabasePayload['image_url']);
        $this->assertSame('gdrive://gdriveUploadedFile987654', $capturedSupabasePayload['storage_path']);
        $this->assertSame('Roedi', $capturedSupabasePayload['user_name']);
        $this->assertArrayNotHasKey('storage_provider', $capturedSupabasePayload);
        $this->assertArrayNotHasKey('gdrive_file_id', $capturedSupabasePayload);
        $this->assertNotNull($device->fresh()->last_seen_at);
    }

    public function test_authenticated_media_proxy_streams_gdrive_file_and_blocks_guests(): void
    {
        $fileId = 'gdriveProxyFile12345';

        // Guests must be redirected to login
        $this->get("/remote/media/gdrive/{$fileId}")
            ->assertRedirect(route('login'));

        $admin = User::factory()->create();

        // Invalid file ID format returns 400
        $this->actingAs($admin)
            ->get('/remote/media/gdrive/bad_!id')
            ->assertStatus(400);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'drive-tok-proxy', 'expires_in' => 3599], 200),
            "https://www.googleapis.com/drive/v3/files/{$fileId}*" => Http::response(
                'BINARY_WEBP_CONTENT',
                200,
                ['Content-Type' => 'image/webp']
            ),
        ]);

        $response = $this->actingAs($admin)->get("/remote/media/gdrive/{$fileId}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('max-age=86400', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('BINARY_WEBP_CONTENT', $response->getContent());
    }

    public function test_cleanup_and_single_delete_remove_both_supabase_and_google_drive_files(): void
    {
        $deletedDriveIds = [];

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'drive-tok-del', 'expires_in' => 3599], 200),
            'https://www.googleapis.com/drive/v3/files/*' => function (Request $req) use (&$deletedDriveIds) {
                if ($req->method() === 'DELETE') {
                    $deletedDriveIds[] = basename(parse_url($req->url(), PHP_URL_PATH));
                    return Http::response('', 204);
                }
                return Http::response([], 200);
            },
            'https://example.supabase.co/rest/v1/hasil_ss*' => function (Request $req) {
                if ($req->method() === 'GET') {
                    return Http::response([
                        [
                            'id' => 55,
                            'storage_path' => 'gdrive://driveFileSingle55',
                            'image_url' => '/remote/media/gdrive/driveFileSingle55',
                        ],
                    ], 200);
                }
                return Http::response([['id' => 55]], 200, ['Content-Range' => '0-0/1']);
            },
            'https://example.supabase.co/storage/v1/object/list/screenshots' => Http::response([], 200),
        ]);

        // 1. Single screenshot delete removes Drive file + Supabase row
        $this->deleteJson(route('builder.resources.screenshots.destroy', ['id' => 55]))
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'gdrive_deleted' => true,
            ]);

        // 2. Batch cleanup deletes Drive files + Supabase hasil_ss rows
        $this->postJson(route('builder.resources.cleanup'), ['action' => 'screenshots'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertSame(['driveFileSingle55', 'driveFileSingle55'], $deletedDriveIds);
        $this->assertSame(
            'abc1234567890',
            GoogleDriveStorageService::extractFileIdFromRecord(['image_url' => '/remote/media/gdrive/abc1234567890?v=1'])
        );
    }
}
