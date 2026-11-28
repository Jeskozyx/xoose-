<?php

namespace Tests\Feature;

use App\Models\AppBuild;
use App\Models\AppProject;
use App\Models\AppTemplate;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AppBuilderTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_projects_index_page_loads_successfully(): void
    {
        $response = $this->get(route('builder.projects.index'));
        $response->assertStatus(200);
        $response->assertSee('Application Builder');
    }

    public function test_project_create_page_loads(): void
    {
        $response = $this->get(route('builder.projects.create'));
        $response->assertStatus(200);
        $response->assertSee('Konfigurasi Proyek Aplikasi');
    }

    public function test_project_creation_and_workspace_initialization(): void
    {
        $slug = 'test-suite-app-' . time();
        $payload = [
            'name' => 'Test Suite App',
            'slug' => $slug,
            'features' => [
                'auto_start' => true,
                'tray_notifications' => false,
            ],
            'configuration' => [
                'interval_seconds' => 4,
                'image_format' => 'jpg',
                'jpg_quality' => 85,
            ],
        ];

        $response = $this->post(route('builder.projects.store'), $payload);

        $project = AppProject::where('slug', $slug)->first();
        $this->assertNotNull($project, 'Project record should exist in database.');
        $response->assertRedirect(route('builder.projects.show', $project));

        // Assert Revision 1 created
        $this->assertEquals(1, $project->revisions()->count());
        $this->assertEquals(1, $project->revisions->first()->revision_number);

        // Assert Workspace exists
        $this->assertNotNull($project->workspace_path);
        $this->assertTrue(File::exists($project->workspace_path));
        $this->assertTrue(File::exists($project->workspace_path . '/backend/config.ini'));

        // Assert config was applied
        $configContent = File::get($project->workspace_path . '/backend/config.ini');
        $this->assertStringContainsString('interval_seconds = 4', $configContent);
        $this->assertStringContainsString('auto_start = true', $configContent);

        // Clean up created workspace
        if (File::exists($project->workspace_path)) {
            File::deleteDirectory($project->workspace_path);
        }
    }

    public function test_editor_security_rejects_unauthorized_files(): void
    {
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);

        $project = AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Security Test App',
            'slug' => 'security-test-app',
            'workspace_path' => config('application-builder.paths.workspace') . '/security-test-app',
        ]);

        // 1. Rejects sensitive / arbitrary file access
        $response = $this->get(route('builder.editor.show', [$project, 'file' => '.env']));
        $response->assertStatus(403);

        $response2 = $this->get(route('builder.editor.show', [$project, 'file' => '../backend/screenshot_service.py']));
        $response2->assertStatus(403);
    }

    public function test_build_status_api_returns_json(): void
    {
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);

        $project = AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Build Status Test',
            'slug' => 'build-status-test',
        ]);

        $build = AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'queued',
            'format' => 'onedir',
        ]);

        $response = $this->get(route('builder.builds.status', $build));
        $response->assertStatus(200);
        $response->assertJson([
            'id' => $build->id,
            'status' => 'queued',
            'format' => 'onedir',
        ]);
    }

    public function test_project_creation_with_icon_preset(): void
    {
        $slug = 'test-icon-app-' . time();
        $payload = [
            'name' => 'Icon Test App',
            'slug' => $slug,
            'icon_preset' => 'chrome',
            'features' => [],
            'configuration' => [
                'interval_seconds' => 5,
            ],
        ];

        $response = $this->post(route('builder.projects.store'), $payload);
        $project = AppProject::where('slug', $slug)->first();
        $this->assertNotNull($project);
        $this->assertEquals('chrome.ico', $project->configuration['icon'] ?? null);

        // Clean up
        if ($project->workspace_path && File::exists($project->workspace_path)) {
            File::deleteDirectory($project->workspace_path);
        }
    }

    public function test_download_rejects_incomplete_or_invalid_build(): void
    {
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);

        $project = AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Download Test App',
            'slug' => 'download-test-app',
        ]);

        $build = AppBuild::create([
            'app_project_id' => $project->id,
            'status' => 'building', // Not yet succeeded
        ]);

        $response = $this->get(route('builder.builds.download', $build));
        $response->assertStatus(404);
    }

    public function test_unchecked_features_are_saved_as_false_and_reflected_in_config_ini(): void
    {
        $slug = 'test-unchecked-feat-' . time();
        $payload = [
            'name' => 'Unchecked Features Test',
            'slug' => $slug,
            'features' => [
                'auto_start' => '1',
                // keep_local_file is unchecked, so not present in form POST
            ],
            'configuration' => [
                'interval_seconds' => 5,
            ],
        ];

        $response = $this->post(route('builder.projects.store'), $payload);
        $project = AppProject::where('slug', $slug)->first();
        $this->assertNotNull($project);
        $this->assertFalse($project->features['keep_local_file']);

        $configContent = File::get($project->workspace_path . '/backend/config.ini');
        $this->assertStringContainsString('keep_local_file = false', $configContent);

        // Clean up
        if ($project->workspace_path && File::exists($project->workspace_path)) {
            File::deleteDirectory($project->workspace_path);
        }
    }

    public function test_duplicate_slug_returns_validation_error_and_create_suggests_unique_slug(): void
    {
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);

        AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'LoveYou Sweetheart',
            'slug' => 'loveyou-app',
        ]);

        // Create page should automatically suggest 'loveyou-app-2'
        $createResponse = $this->get(route('builder.projects.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('value="loveyou-app-2"', false);

        // Submitting duplicate slug should return validation error instead of 500
        $storeResponse = $this->from(route('builder.projects.create'))
            ->post(route('builder.projects.store'), [
                'name' => 'LoveYou Sweetheart',
                'slug' => 'loveyou-app',
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ]);

        $storeResponse->assertRedirect(route('builder.projects.create'));
        $storeResponse->assertSessionHasErrors('slug');
        $this->assertEquals(1, AppProject::where('slug', 'loveyou-app')->count());
    }

    /**
     * Build a minimal, structurally valid 1x1 32-bit RGBA Windows .ico binary payload.
     */
    protected function makeValidIcoBinary(int $r = 20, int $g = 108, int $b = 67, int $a = 255): string
    {
        // BITMAPINFOHEADER (40 bytes) for 1x1 RGBA BMP inside ICO (height = 2 * 1 = 2)
        $bmpHeader = pack(
            'VVVvvVVVVVV',
            40, // biSize
            1,  // biWidth
            2,  // biHeight (XOR + AND masks)
            1,  // biPlanes
            32, // biBitCount
            0,  // biCompression (BI_RGB)
            8,  // biSizeImage (4-byte pixel + 4-byte padded AND mask)
            0,
            0,
            0,
            0
        );
        $pixelBgra = pack('CCCC', $b, $g, $r, $a);
        $andMask = pack('V', 0);
        $imageData = $bmpHeader . $pixelBgra . $andMask;

        // ICONDIR (6 bytes) + ICONDIRENTRY (16 bytes)
        $iconDir = pack('vvv', 0, 1, 1);
        $iconEntry = pack(
            'CCCCvvVV',
            1,                   // width
            1,                   // height
            0,                   // color count
            0,                   // reserved
            1,                   // planes
            32,                  // bit count
            strlen($imageData),  // bytes in res
            22                   // image offset (6 + 16)
        );

        return $iconDir . $iconEntry . $imageData;
    }

    public function test_custom_ico_upload_persists_in_storage_revision_1_and_survives_force_sync(): void
    {
        $slug = 'test-custom-ico-' . time();
        $icoBytes = $this->makeValidIcoBinary(20, 108, 67, 255);
        $uploadedIco = UploadedFile::fake()->createWithContent('emerald-app.ico', $icoBytes);
        $storedIconName = null;
        $workspacePath = null;
        $workspaceService = app(WorkspaceService::class);

        try {
            $response = $this->post(route('builder.projects.store'), [
                'name' => 'Custom Icon Studio App',
                'slug' => $slug,
                'app_icon_section_present' => '1',
                'enable_app_icon' => '1',
                'icon_preset' => 'custom',
                'custom_icon' => $uploadedIco,
                'custom_icon_label' => 'Emerald Studio',
                'tray_icon_section_present' => '1',
                'features' => [
                    'auto_start' => '1',
                ],
                'configuration' => [
                    'interval_seconds' => 6,
                ],
            ]);

            $project = AppProject::where('slug', $slug)->first();
            $this->assertNotNull($project, 'Project with custom icon should be created.');
            $response->assertRedirect(route('builder.projects.show', $project));
            $response->assertSessionHasNoErrors();

            $workspacePath = $project->workspace_path;
            $storedIconName = $project->configuration['icon'] ?? null;
            $this->assertNotNull($storedIconName);
            $this->assertStringStartsWith('emerald-studio-', $storedIconName);
            $this->assertStringEndsWith('.ico', $storedIconName);

            // 1. Project configuration & Revision #1 BOTH record the custom icon (and tray follows app when unchecked)
            $this->assertSame($storedIconName, $project->configuration['tray_icon'] ?? null);
            $rev1 = $project->revisions()->where('revision_number', 1)->first();
            $this->assertNotNull($rev1);
            $this->assertSame($storedIconName, $rev1->configuration['icon'] ?? null);
            $this->assertSame($storedIconName, $rev1->configuration['tray_icon'] ?? null);

            // 2. Reusable local library holds exact uploaded bytes & serves preview
            $persistentPath = $workspaceService->resolveExistingCustomIconPath($storedIconName);
            $this->assertNotNull($persistentPath, 'Persistent custom .ico should exist in local library.');
            $this->assertStringContainsString('builder-icons' . DIRECTORY_SEPARATOR . 'library', $persistentPath);
            $this->assertSame($icoBytes, File::get($persistentPath));

            $previewResponse = $this->get(route('builder.icons.preview', ['filename' => $storedIconName]));
            $previewResponse->assertStatus(200);
            $previewResponse->assertHeader('Content-Type', 'image/x-icon');
            $servedFile = $previewResponse->baseResponse->getFile();
            $this->assertSame($icoBytes, File::get($servedFile->getPathname()));

            // 3. Workspace backend/resources/ has the custom .ico AFTER initial --force sync
            $workspaceIconPath = $workspacePath . '/backend/resources/' . $storedIconName;
            $this->assertTrue(File::exists($workspaceIconPath), 'Custom .ico must survive initial workspace --force sync.');
            $this->assertSame($icoBytes, File::get($workspaceIconPath));

            // 4. config.ini points [TRAY] app_icon and icon to the custom .ico filename
            $configIni = File::get($workspacePath . '/backend/config.ini');
            $this->assertStringContainsString('app_icon = ' . $storedIconName, $configIni);
            $this->assertStringContainsString('icon = ' . $storedIconName, $configIni);

            // 5. Subsequent forced workspace resync STILL restores custom .ico
            $workspaceService->syncWorkspace($project->fresh(), force: true);
            $this->assertTrue(File::exists($workspaceIconPath), 'Custom .ico must survive subsequent --force workspace sync.');
            $this->assertSame($icoBytes, File::get($workspaceIconPath));

            // 6. Edit & Show views display active custom icon from local library
            $editResponse = $this->get(route('builder.projects.edit', $project));
            $editResponse->assertStatus(200);
            $editResponse->assertSee($storedIconName);
            $editResponse->assertSee('Emerald Studio');

            $showResponse = $this->get(route('builder.projects.show', $project));
            $showResponse->assertStatus(200);
            $showResponse->assertSee($storedIconName);

            // 7. Deleting project preserves the shared local library icon for future reuse
            $deleteResponse = $this->delete(route('builder.projects.destroy', $project));
            $deleteResponse->assertRedirect(route('builder.projects.index'));
            $this->assertTrue(
                $workspaceService->hasPersistentCustomIcon($storedIconName),
                'Deleting a project must preserve reusable custom icons in local library.'
            );
        } finally {
            if ($workspacePath && File::exists($workspacePath)) {
                File::deleteDirectory($workspacePath);
            }
            if ($storedIconName) {
                $workspaceService->deleteLibraryIcon($storedIconName);
            }
        }
    }

    public function test_custom_ico_edit_preserves_replaces_and_switches_back_to_heart(): void
    {
        $slug = 'test-chrome-custom-edit-' . time();
        $icoBytesV1 = $this->makeValidIcoBinary(16, 120, 80, 255);
        $icoBytesV2 = $this->makeValidIcoBinary(180, 30, 70, 255);
        $iconV1 = null;
        $iconV2 = null;
        $workspacePath = null;
        $workspaceService = app(WorkspaceService::class);

        try {
            // Create project with custom .ico (note slug contains "chrome" to test preset detection)
            $this->post(route('builder.projects.store'), [
                'name' => 'Custom Edit Flow App',
                'slug' => $slug,
                'icon_preset' => 'custom',
                'custom_icon' => UploadedFile::fake()->createWithContent('first.ico', $icoBytesV1),
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])->assertSessionHasNoErrors();

            $project = AppProject::where('slug', $slug)->firstOrFail();
            $workspacePath = $project->workspace_path;
            $iconV1 = $project->configuration['icon'] ?? null;
            $this->assertNotNull($iconV1);
            $workspaceIconV1 = $workspacePath . '/backend/resources/' . $iconV1;

            // Edit view should detect saved library preset (NOT chrome) even though slug contains "chrome"
            $editPage = $this->get(route('builder.projects.edit', $project));
            $editPage->assertStatus(200);
            $editPage->assertSee('Ikon saat ini: ' . $iconV1);
            $this->assertMatchesRegularExpression(
                '/name="icon_preset"\s+value="saved:' . preg_quote($iconV1, '/') . '"\s+checked/s',
                $editPage->getContent()
            );

            // Step A: Update unrelated setting without re-uploading icon -> custom icon preserved across resync
            $this->put(route('builder.projects.update', $project), [
                'name' => 'Custom Edit Flow App v2',
                'icon_preset' => 'saved:' . $iconV1,
                'features' => ['auto_start' => '0'],
                'configuration' => array_merge($project->configuration, ['interval_seconds' => 11]),
                'change_summary' => 'Ubah interval tanpa mengganti ikon',
            ])->assertRedirect(route('builder.projects.show', $project))
                ->assertSessionHasNoErrors();

            $project->refresh();
            $this->assertSame($iconV1, $project->configuration['icon'] ?? null);
            $this->assertSame($icoBytesV1, File::get($workspaceService->resolveExistingCustomIconPath($iconV1)));
            $this->assertTrue(File::exists($workspaceIconV1));
            $this->assertSame($icoBytesV1, File::get($workspaceIconV1));
            $this->assertStringContainsString('interval_seconds = 11', File::get($workspacePath . '/backend/config.ini'));
            $this->assertStringContainsString('icon = ' . $iconV1, File::get($workspacePath . '/backend/config.ini'));

            // Step B: Upload replacement custom .ico -> new icon stored in library & workspace updated (old icon stays reusable in library)
            $this->put(route('builder.projects.update', $project), [
                'name' => 'Custom Edit Flow App v3',
                'icon_preset' => 'custom',
                'custom_icon' => UploadedFile::fake()->createWithContent('second.ico', $icoBytesV2),
                'features' => ['auto_start' => '0'],
                'configuration' => array_merge($project->configuration, ['interval_seconds' => 12]),
                'change_summary' => 'Ganti ikon kustom',
            ])->assertRedirect(route('builder.projects.show', $project))
                ->assertSessionHasNoErrors();

            $project->refresh();
            $iconV2 = $project->configuration['icon'] ?? null;
            $this->assertNotNull($iconV2);
            $this->assertNotSame($iconV1, $iconV2);
            $workspaceIconV2 = $workspacePath . '/backend/resources/' . $iconV2;
            $this->assertSame($icoBytesV2, File::get($workspaceService->resolveExistingCustomIconPath($iconV2)));
            $this->assertSame($icoBytesV2, File::get($workspaceIconV2));
            $this->assertTrue($workspaceService->hasPersistentCustomIcon($iconV1), 'Previously uploaded icon should remain available in local library.');

            // Step C: Switch back to built-in heart preset -> workspace purged of custom icon, library retains icons for reuse
            $this->put(route('builder.projects.update', $project), [
                'name' => 'Custom Edit Flow App v4',
                'icon_preset' => 'heart',
                'features' => ['auto_start' => '0'],
                'configuration' => array_merge($project->configuration, ['interval_seconds' => 13]),
                'change_summary' => 'Kembalikan ke Heart Icon',
            ])->assertRedirect(route('builder.projects.show', $project))
                ->assertSessionHasNoErrors();

            $project->refresh();
            $this->assertSame('heart.ico', $project->configuration['icon'] ?? null);
            $this->assertSame('heart.ico', $project->configuration['tray_icon'] ?? null);
            $this->assertTrue($workspaceService->hasPersistentCustomIcon($iconV2), 'Switching preset must keep custom icon saved in local library.');
            $this->assertFalse(File::exists($workspaceIconV2), 'Custom icon should no longer exist in workspace after switching to heart.');
            $this->assertStringContainsString('icon = heart.ico', File::get($workspacePath . '/backend/config.ini'));
        } finally {
            if ($workspacePath && File::exists($workspacePath)) {
                File::deleteDirectory($workspacePath);
            }
            if ($iconV1) {
                $workspaceService->deleteLibraryIcon($iconV1);
            }
            if ($iconV2) {
                $workspaceService->deleteLibraryIcon($iconV2);
            }
        }
    }

    public function test_dual_app_and_tray_icons_and_reusable_local_library_workflow(): void
    {
        $slugA = 'test-dual-icon-a-' . time();
        $slugB = 'test-dual-icon-b-' . (time() + 1);
        $appIcoBytes = $this->makeValidIcoBinary(14, 116, 144, 255);
        $trayIcoBytes = $this->makeValidIcoBinary(217, 119, 6, 255);

        $appIconFile = null;
        $trayIconFile = null;
        $workspacePathA = null;
        $workspacePathB = null;
        $workspaceService = app(WorkspaceService::class);

        try {
            // 1. Create Project A with DIFFERENT App Icon (#1) and System Tray Icon (#2)
            $this->post(route('builder.projects.store'), [
                'name' => 'Dual Icon Alpha',
                'slug' => $slugA,
                'app_icon_section_present' => '1',
                'enable_app_icon' => '1',
                'icon_preset' => 'custom',
                'custom_icon' => UploadedFile::fake()->createWithContent('desktop-brand.ico', $appIcoBytes),
                'custom_icon_label' => 'Logo Utama Desktop',
                'tray_icon_section_present' => '1',
                'use_separate_tray_icon' => '1',
                'tray_icon_preset' => 'custom',
                'custom_tray_icon' => UploadedFile::fake()->createWithContent('tray-minimal.ico', $trayIcoBytes),
                'custom_tray_icon_label' => 'Ikon Tray Minimal',
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])->assertSessionHasNoErrors();

            $projectA = AppProject::where('slug', $slugA)->firstOrFail();
            $workspacePathA = $projectA->workspace_path;
            $appIconFile = $projectA->configuration['icon'] ?? null;
            $trayIconFile = $projectA->configuration['tray_icon'] ?? null;

            $this->assertNotNull($appIconFile);
            $this->assertNotNull($trayIconFile);
            $this->assertNotSame($appIconFile, $trayIconFile);

            // Both custom .ico files exist in workspace/backend/resources and config.ini separates them
            $this->assertSame($appIcoBytes, File::get($workspacePathA . '/backend/resources/' . $appIconFile));
            $this->assertSame($trayIcoBytes, File::get($workspacePathA . '/backend/resources/' . $trayIconFile));
            $configIniA = File::get($workspacePathA . '/backend/config.ini');
            $this->assertStringContainsString('app_icon = ' . $appIconFile, $configIniA);
            $this->assertStringContainsString('icon = ' . $trayIconFile, $configIniA);

            // 2. Create page now lists BOTH saved local icons for one-click reuse
            $createPage = $this->get(route('builder.projects.create'));
            $createPage->assertStatus(200);
            $createPage->assertSee('Logo Utama Desktop');
            $createPage->assertSee('Ikon Tray Minimal');
            $createPage->assertSee(route('builder.icons.preview', ['filename' => $appIconFile]), false);
            $createPage->assertSee(route('builder.icons.preview', ['filename' => $trayIconFile]), false);

            // 3. Create Project B reusing BOTH saved icons from local library WITHOUT uploading any files
            $this->post(route('builder.projects.store'), [
                'name' => 'Dual Icon Beta Reuse',
                'slug' => $slugB,
                'app_icon_section_present' => '1',
                'enable_app_icon' => '1',
                'icon_preset' => 'saved:' . $appIconFile,
                'tray_icon_section_present' => '1',
                'use_separate_tray_icon' => '1',
                'tray_icon_preset' => 'saved:' . $trayIconFile,
                'configuration' => [
                    'interval_seconds' => 8,
                ],
            ])->assertSessionHasNoErrors();

            $projectB = AppProject::where('slug', $slugB)->firstOrFail();
            $workspacePathB = $projectB->workspace_path;
            $this->assertSame($appIconFile, $projectB->configuration['icon'] ?? null);
            $this->assertSame($trayIconFile, $projectB->configuration['tray_icon'] ?? null);
            $this->assertSame($appIcoBytes, File::get($workspacePathB . '/backend/resources/' . $appIconFile));
            $this->assertSame($trayIcoBytes, File::get($workspacePathB . '/backend/resources/' . $trayIconFile));
            $configIniB = File::get($workspacePathB . '/backend/config.ini');
            $this->assertStringContainsString('app_icon = ' . $appIconFile, $configIniB);
            $this->assertStringContainsString('icon = ' . $trayIconFile, $configIniB);

            // 4. Edit Project B unchecking Checkbox 2 -> tray icon syncs back to App Icon (#1)
            $this->put(route('builder.projects.update', $projectB), [
                'name' => 'Dual Icon Beta Unified',
                'app_icon_section_present' => '1',
                'enable_app_icon' => '1',
                'icon_preset' => 'saved:' . $appIconFile,
                'tray_icon_section_present' => '1',
                'configuration' => array_merge($projectB->configuration, ['interval_seconds' => 9]),
            ])->assertRedirect(route('builder.projects.show', $projectB))
                ->assertSessionHasNoErrors();

            $projectB->refresh();
            $this->assertSame($appIconFile, $projectB->configuration['icon'] ?? null);
            $this->assertSame($appIconFile, $projectB->configuration['tray_icon'] ?? null);

            // 5. Explicit DELETE /builder/icons/{filename} removes saved icon from local library
            $this->deleteJson(route('builder.icons.destroy', ['filename' => $trayIconFile]))
                ->assertStatus(200)
                ->assertJson(['success' => true]);

            $this->assertFalse($workspaceService->hasPersistentCustomIcon($trayIconFile));
            $this->get(route('builder.icons.preview', ['filename' => $trayIconFile]))
                ->assertStatus(404);

            // 6. Selecting a non-existent saved: icon or invalid custom_tray_icon fails validation
            $this->from(route('builder.projects.create'))
                ->post(route('builder.projects.store'), [
                    'name' => 'Invalid Saved Icon App',
                    'slug' => 'test-missing-saved-' . time(),
                    'app_icon_section_present' => '1',
                    'enable_app_icon' => '1',
                    'icon_preset' => 'saved:does-not-exist-12345678.ico',
                    'tray_icon_section_present' => '1',
                    'use_separate_tray_icon' => '1',
                    'tray_icon_preset' => 'custom',
                    'custom_tray_icon' => UploadedFile::fake()->createWithContent('bad-tray.ico', 'not an ico'),
                    'configuration' => [
                        'interval_seconds' => 5,
                    ],
                ])
                ->assertRedirect(route('builder.projects.create'))
                ->assertSessionHasErrors(['icon_preset', 'custom_tray_icon']);
        } finally {
            if ($workspacePathA && File::exists($workspacePathA)) {
                File::deleteDirectory($workspacePathA);
            }
            if ($workspacePathB && File::exists($workspacePathB)) {
                File::deleteDirectory($workspacePathB);
            }
            if ($appIconFile) {
                $workspaceService->deleteLibraryIcon($appIconFile);
            }
            if ($trayIconFile) {
                $workspaceService->deleteLibraryIcon($trayIconFile);
            }
        }
    }

    public function test_custom_ico_validation_rejects_missing_or_invalid_files(): void
    {
        $missingSlug = 'test-missing-ico-' . time();

        // 1. Create with icon_preset=custom but no file
        $this->from(route('builder.projects.create'))
            ->post(route('builder.projects.store'), [
                'name' => 'Missing Icon App',
                'slug' => $missingSlug,
                'icon_preset' => 'custom',
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])
            ->assertRedirect(route('builder.projects.create'))
            ->assertSessionHasErrors('custom_icon');
        $this->assertDatabaseMissing('app_projects', ['slug' => $missingSlug]);

        // 2. Create with non-.ico extension
        $wrongExtSlug = 'test-wrong-ext-' . time();
        $this->from(route('builder.projects.create'))
            ->post(route('builder.projects.store'), [
                'name' => 'Wrong Ext App',
                'slug' => $wrongExtSlug,
                'icon_preset' => 'custom',
                'custom_icon' => UploadedFile::fake()->createWithContent('icon.png', $this->makeValidIcoBinary()),
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])
            ->assertRedirect(route('builder.projects.create'))
            ->assertSessionHasErrors('custom_icon');
        $this->assertDatabaseMissing('app_projects', ['slug' => $wrongExtSlug]);

        // 3. Create with .ico extension but invalid binary contents
        $corruptSlug = 'test-corrupt-ico-' . time();
        $this->from(route('builder.projects.create'))
            ->post(route('builder.projects.store'), [
                'name' => 'Corrupt Icon App',
                'slug' => $corruptSlug,
                'icon_preset' => 'custom',
                'custom_icon' => UploadedFile::fake()->createWithContent('fake.ico', 'this is plain text not an ico file'),
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])
            ->assertRedirect(route('builder.projects.create'))
            ->assertSessionHasErrors('custom_icon');
        $this->assertDatabaseMissing('app_projects', ['slug' => $corruptSlug]);
        $this->assertFalse(File::exists(storage_path('app/builder-icons/' . $corruptSlug . '-custom.ico')));

        // 4. Edit heart project switching to custom without uploading file
        $template = AppTemplate::firstOrCreate(['slug' => 'loveyou'], [
            'name' => 'LoveYou',
            'version' => '1.0.0',
            'source_path' => config('application-builder.paths.template'),
        ]);
        $existingProject = AppProject::create([
            'app_template_id' => $template->id,
            'name' => 'Heart Project',
            'slug' => 'heart-to-custom-' . time(),
            'configuration' => [
                'icon' => 'heart.ico',
                'interval_seconds' => 5,
            ],
        ]);

        $this->from(route('builder.projects.edit', $existingProject))
            ->put(route('builder.projects.update', $existingProject), [
                'name' => 'Heart Project',
                'icon_preset' => 'custom',
                'configuration' => [
                    'interval_seconds' => 5,
                ],
            ])
            ->assertRedirect(route('builder.projects.edit', $existingProject))
            ->assertSessionHasErrors('custom_icon');

        $existingProject->refresh();
        $this->assertSame('heart.ico', $existingProject->configuration['icon'] ?? null);
    }
}
