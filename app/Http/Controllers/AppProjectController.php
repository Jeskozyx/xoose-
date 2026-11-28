<?php

namespace App\Http\Controllers;

use App\Models\AppProject;
use App\Models\AppTemplate;
use App\Services\TemplateManifestService;
use App\Services\WorkspaceService;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AppProjectController extends Controller
{
    public function __construct(
        protected TemplateManifestService $manifestService,
        protected WorkspaceService $workspaceService
    ) {}

    /**
     * Display a listing of projects and available templates.
     */
    public function index()
    {
        $this->manifestService->ensureDefaultTemplateRegistered();

        $templates = AppTemplate::where('is_active', true)->get();
        $projects = AppProject::with(['template', 'latestBuild', 'latestRevision'])
            ->orderByDesc('id')
            ->get();

        return view('builder.index', compact('projects', 'templates'));
    }

    /**
     * Show the form for creating a new project.
     */
    public function create(Request $request)
    {
        $defaultTemplate = $this->manifestService->ensureDefaultTemplateRegistered();
        $templateId = $request->query('template_id', $defaultTemplate->id);
        $template = AppTemplate::findOrFail($templateId);

        $schema = $this->manifestService->getFormSchema();
        $existingSlugs = AppProject::pluck('slug')->all();
        $suggestedSlug = $this->generateUniqueSlug('loveyou-app', $existingSlugs);
        $savedIcons = $this->workspaceService->listSavedIcons();

        return view('builder.create', compact('template', 'schema', 'suggestedSlug', 'existingSlugs', 'savedIcons'));
    }

    /**
     * Generate a unique project slug that is not yet used in app_projects.
     */
    protected function generateUniqueSlug(string $base = 'loveyou-app', ?array $existingSlugs = null): string
    {
        $taken = $existingSlugs ?? AppProject::pluck('slug')->all();
        $slug = $base;
        $counter = 2;

        while (in_array($slug, $taken, true)) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Store a newly created project in database and initialize workspace.
     */
    public function store(Request $request)
    {
        $defaults = $this->manifestService->getDefaultValues();
        $schema = $this->manifestService->getFormSchema();

        // Process feature checkboxes explicitly so unchecked items become false
        $rawFeatures = $request->input('features', []);
        $features = [];
        foreach ($schema['features'] as $feat) {
            $key = $feat['key'];
            $features[$key] = !empty($rawFeatures[$key]);
        }

        $input = $request->all();
        $input['features'] = $features;
        $input['configuration'] = array_merge($defaults['configuration'], $request->input('configuration', []));

        // 1. Resolve App Icon (#1: .exe / Desktop / Storage / Taskbar)
        $appIconEnabled = !$request->boolean('app_icon_section_present') || $request->boolean('enable_app_icon', true);
        if (!$appIconEnabled) {
            $appPreset = 'heart';
        } elseif ($request->filled('icon_preset')) {
            $appPreset = (string) $request->input('icon_preset');
        } elseif ($request->hasFile('custom_icon')) {
            $appPreset = 'custom';
        } else {
            $appPreset = 'heart';
        }

        // 2. Resolve System Tray Icon (#2: optional independent icon)
        $useSeparateTray = $request->boolean('use_separate_tray_icon', false)
            || ($request->filled('tray_icon_preset') && !$request->boolean('tray_icon_section_present'))
            || ($request->hasFile('custom_tray_icon') && !$request->boolean('tray_icon_section_present'));

        if ($useSeparateTray) {
            if ($request->filled('tray_icon_preset')) {
                $trayPreset = (string) $request->input('tray_icon_preset');
            } elseif ($request->hasFile('custom_tray_icon')) {
                $trayPreset = 'custom';
            } else {
                $trayPreset = 'heart';
            }
        } else {
            $trayPreset = $appPreset;
        }

        $input['configuration']['icon'] = $this->previewResolvedIconFilename($appPreset, 'heart.ico');
        $input['configuration']['tray_icon'] = $useSeparateTray
            ? $this->previewResolvedIconFilename($trayPreset, $input['configuration']['icon'])
            : $input['configuration']['icon'];

        $iconValidator = $this->makeDualIconValidator(
            request: $request,
            appPreset: $appPreset,
            hasExistingAppCustom: false,
            useSeparateTray: $useSeparateTray,
            trayPreset: $trayPreset,
            hasExistingTrayCustom: false,
        );

        try {
            $validated = $this->manifestService->validateInput($input, uniqueSlug: true);
        } catch (ValidationException $e) {
            if ($iconValidator->fails()) {
                $e->validator->errors()->merge($iconValidator->errors());
            }
            throw $e;
        }

        if ($iconValidator->fails()) {
            throw new ValidationException($iconValidator);
        }

        // Persist newly uploaded icons into the reusable local library BEFORE creating project/revision
        $appIconFile = $this->commitIconSelection(
            preset: $appPreset,
            uploadedFile: $request->file('custom_icon'),
            label: $request->input('custom_icon_label'),
            fallbackIcon: 'heart.ico'
        );

        $trayIconFile = $useSeparateTray
            ? $this->commitIconSelection(
                preset: $trayPreset,
                uploadedFile: $request->file('custom_tray_icon'),
                label: $request->input('custom_tray_icon_label'),
                fallbackIcon: $appIconFile
            )
            : $appIconFile;

        $validated['configuration']['icon'] = $appIconFile;
        $validated['configuration']['tray_icon'] = $trayIconFile;
        $template = $this->manifestService->ensureDefaultTemplateRegistered();

        // 1. Create project with final App + Tray icon configuration
        $project = AppProject::create([
            'app_template_id' => $template->id,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'status' => 'draft',
            'features' => $validated['features'] ?? [],
            'configuration' => $validated['configuration'] ?? [],
        ]);

        // 2. Create revision 1 (already contains both resolved icon filenames)
        $project->revisions()->create([
            'revision_number' => 1,
            'features' => $project->features,
            'configuration' => $project->configuration,
            'change_summary' => 'Inisialisasi proyek aplikasi pertama kali',
        ]);

        // 3. Initialize workspace (copies both persisted custom icons into backend/resources/ after --force sync)
        try {
            $this->workspaceService->syncWorkspace($project, force: true);
        } catch (\Throwable $e) {
            $project->update(['status' => 'failed']);
            return redirect()
                ->route('builder.projects.show', $project)
                ->with('error', 'Proyek dibuat tetapi inisialisasi workspace gagal: ' . $e->getMessage());
        }

        return redirect()
            ->route('builder.projects.show', $project)
            ->with('success', "Proyek '{$project->name}' berhasil dibuat dan workspace telah disiapkan!");
    }

    /**
     * Display the specified project.
     */
    public function show(AppProject $project)
    {
        $project->load(['template', 'revisions', 'builds']);
        $schema = $this->manifestService->getFormSchema();

        $appIconName = $this->workspaceService->normalizeIconFilename($project->configuration['icon'] ?? 'heart.ico') ?? 'heart.ico';
        $trayIconName = $this->workspaceService->normalizeIconFilename($project->configuration['tray_icon'] ?? $appIconName) ?? $appIconName;
        $iconSummary = [
            'app_icon' => $appIconName,
            'tray_icon' => $trayIconName,
            'app_preview_url' => $this->workspaceService->hasPersistentCustomIcon($appIconName)
                ? route('builder.icons.preview', ['filename' => $appIconName])
                : null,
            'tray_preview_url' => $this->workspaceService->hasPersistentCustomIcon($trayIconName)
                ? route('builder.icons.preview', ['filename' => $trayIconName])
                : null,
            'is_separate_tray' => strtolower($appIconName) !== strtolower($trayIconName),
        ];

        return view('builder.show', compact('project', 'schema', 'iconSummary'));
    }

    /**
     * Show the form for editing the project configuration.
     */
    public function edit(AppProject $project)
    {
        $schema = $this->manifestService->getFormSchema();
        $savedIcons = $this->workspaceService->listSavedIcons();

        return view('builder.edit', compact('project', 'schema', 'savedIcons'));
    }

    /**
     * Update project configuration, record a new revision, and sync workspace.
     */
    public function update(Request $request, AppProject $project)
    {
        $schema = $this->manifestService->getFormSchema();

        // Process feature checkboxes explicitly so unchecked items become false
        $rawFeatures = $request->input('features', []);
        $features = [];
        foreach ($schema['features'] as $feat) {
            $key = $feat['key'];
            $features[$key] = !empty($rawFeatures[$key]);
        }

        // Don't change slug once project is created
        $defaults = $this->manifestService->getDefaultValues();
        $data = $request->all();
        $data['slug'] = $project->slug;
        $data['features'] = $features;

        $existingAppIcon = $this->workspaceService->normalizeIconFilename($project->configuration['icon'] ?? 'heart.ico') ?? 'heart.ico';
        $existingTrayIcon = $this->workspaceService->normalizeIconFilename($project->configuration['tray_icon'] ?? $existingAppIcon) ?? $existingAppIcon;
        $hasExistingAppCustom = $this->workspaceService->isCustomIcon($existingAppIcon);
        $hasExistingTrayCustom = $this->workspaceService->isCustomIcon($existingTrayIcon);

        // 1. Resolve App Icon (#1)
        $appIconEnabled = !$request->boolean('app_icon_section_present') || $request->boolean('enable_app_icon', true);
        if (!$appIconEnabled) {
            $appPreset = 'heart';
        } elseif ($request->filled('icon_preset')) {
            $appPreset = (string) $request->input('icon_preset');
        } elseif ($request->hasFile('custom_icon')) {
            $appPreset = 'custom';
        } else {
            $appPreset = $this->presetFromFilename($existingAppIcon);
        }

        // 2. Resolve System Tray Icon (#2)
        if ($request->boolean('tray_icon_section_present')) {
            $useSeparateTray = $request->boolean('use_separate_tray_icon', false);
        } elseif ($request->has('use_separate_tray_icon')) {
            $useSeparateTray = $request->boolean('use_separate_tray_icon', false);
        } elseif ($request->filled('tray_icon_preset') || $request->hasFile('custom_tray_icon')) {
            $useSeparateTray = true;
        } else {
            $useSeparateTray = strtolower($existingTrayIcon) !== strtolower($existingAppIcon);
        }

        if ($useSeparateTray) {
            if ($request->filled('tray_icon_preset')) {
                $trayPreset = (string) $request->input('tray_icon_preset');
            } elseif ($request->hasFile('custom_tray_icon')) {
                $trayPreset = 'custom';
            } else {
                $trayPreset = $this->presetFromFilename($existingTrayIcon);
            }
        } else {
            $trayPreset = $appPreset;
        }

        $configData = array_merge(
            $defaults['configuration'],
            is_array($project->configuration) ? $project->configuration : [],
            $request->input('configuration', [])
        );
        $configData['icon'] = $this->previewResolvedIconFilename($appPreset, $existingAppIcon);
        $configData['tray_icon'] = $useSeparateTray
            ? $this->previewResolvedIconFilename($trayPreset, $existingTrayIcon)
            : $configData['icon'];
        $data['configuration'] = $configData;

        $iconValidator = $this->makeDualIconValidator(
            request: $request,
            appPreset: $appPreset,
            hasExistingAppCustom: $hasExistingAppCustom,
            useSeparateTray: $useSeparateTray,
            trayPreset: $trayPreset,
            hasExistingTrayCustom: $hasExistingTrayCustom,
        );

        try {
            $validated = $this->manifestService->validateInput($data);
        } catch (ValidationException $e) {
            if ($iconValidator->fails()) {
                $e->validator->errors()->merge($iconValidator->errors());
            }
            throw $e;
        }

        if ($iconValidator->fails()) {
            throw new ValidationException($iconValidator);
        }

        $appIconFile = $this->commitIconSelection(
            preset: $appPreset,
            uploadedFile: $request->file('custom_icon'),
            label: $request->input('custom_icon_label'),
            fallbackIcon: $existingAppIcon
        );

        $trayIconFile = $useSeparateTray
            ? $this->commitIconSelection(
                preset: $trayPreset,
                uploadedFile: $request->file('custom_tray_icon'),
                label: $request->input('custom_tray_icon_label'),
                fallbackIcon: $existingTrayIcon
            )
            : $appIconFile;

        $validated['configuration']['icon'] = $appIconFile;
        $validated['configuration']['tray_icon'] = $trayIconFile;

        $nextRevNumber = ($project->revisions()->max('revision_number') ?? 0) + 1;

        // Record revision
        $project->revisions()->create([
            'revision_number' => $nextRevNumber,
            'features' => $validated['features'] ?? [],
            'configuration' => $validated['configuration'] ?? [],
            'change_summary' => $request->input('change_summary', "Update revisi #{$nextRevNumber}"),
        ]);

        $project->update([
            'name' => $validated['name'],
            'features' => $validated['features'] ?? [],
            'configuration' => $validated['configuration'] ?? [],
        ]);

        // Sinkronkan baseline default_config pada ManagedApp jika proyek terhubung ke Remote Manager
        if ($project->managedApp) {
            $project->managedApp->update([
                'default_config' => app(\App\Services\Remote\ConfigVersionService::class)->extractAllBuilderBaselines($project),
            ]);
        }

        // Resync workspace (copies both persisted custom icons into backend/resources/ after --force sync)
        try {
            $this->workspaceService->syncWorkspace($project, force: true);
        } catch (\Throwable $e) {
            return redirect()
                ->route('builder.projects.show', $project)
                ->with('error', 'Konfigurasi disimpan tetapi sinkronisasi workspace gagal: ' . $e->getMessage());
        }

        return redirect()
            ->route('builder.projects.show', $project)
            ->with('success', "Revisi #{$nextRevNumber} berhasil disimpan dan workspace telah disinkronkan!");
    }

    /**
     * Remove the specified project (preserves reusable local icon library).
     */
    public function destroy(AppProject $project)
    {
        $name = $project->name;
        $this->workspaceService->deleteProjectCustomIcons($project);
        $project->delete();

        return redirect()
            ->route('builder.projects.index')
            ->with('success', "Proyek '{$name}' telah dihapus.");
    }

    /**
     * Serve a locally saved custom .ico preview for the App Builder icon selector.
     */
    public function previewIcon(string $filename)
    {
        $path = $this->workspaceService->resolveExistingCustomIconPath($filename);
        if ($path === null) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'image/x-icon',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Delete a locally saved custom .ico from the reusable icon library.
     */
    public function destroyIcon(Request $request, string $filename)
    {
        $deleted = $this->workspaceService->deleteLibraryIcon($filename);
        if (!$deleted) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'File ikon tidak ditemukan di koleksi lokal.',
                ], 404);
            }

            return back()->with('error', 'File ikon tidak ditemukan di koleksi lokal.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Ikon '{$filename}' dihapus dari koleksi lokal.",
            ]);
        }

        return back()->with('success', "Ikon '{$filename}' berhasil dihapus dari koleksi lokal.");
    }

    /**
     * Map an existing icon filename into its form preset token.
     */
    protected function presetFromFilename(string $filename): string
    {
        $lower = strtolower($filename);
        if ($lower === 'heart.ico') {
            return 'heart';
        }
        if ($lower === 'chrome.ico') {
            return 'chrome';
        }
        if ($this->workspaceService->hasPersistentCustomIcon($filename)) {
            return 'saved:' . $filename;
        }

        return 'custom';
    }

    /**
     * Preview what icon filename a preset resolves to for manifest pre-validation.
     */
    protected function previewResolvedIconFilename(string $preset, string $fallbackIcon): string
    {
        if ($preset === 'chrome') {
            return 'chrome.ico';
        }
        if ($preset === 'heart') {
            return 'heart.ico';
        }
        if (str_starts_with($preset, 'saved:')) {
            $candidate = $this->workspaceService->normalizeIconFilename(substr($preset, 6));
            return $candidate ?? $fallbackIcon;
        }

        return $this->workspaceService->normalizeIconFilename($fallbackIcon) ?? 'heart.ico';
    }

    /**
     * Commit an icon selection (preset, saved library icon, or newly uploaded .ico saved to local library).
     */
    protected function commitIconSelection(
        string $preset,
        ?UploadedFile $uploadedFile,
        mixed $label,
        string $fallbackIcon
    ): string {
        if ($preset === 'chrome') {
            return 'chrome.ico';
        }
        if ($preset === 'heart') {
            return 'heart.ico';
        }
        if (str_starts_with($preset, 'saved:')) {
            $savedName = $this->workspaceService->normalizeIconFilename(substr($preset, 6));
            if ($savedName !== null && $this->workspaceService->hasPersistentCustomIcon($savedName)) {
                return $savedName;
            }
        }
        if ($preset === 'custom' && $uploadedFile instanceof UploadedFile && $uploadedFile->isValid()) {
            $stored = $this->workspaceService->storeReusableIcon(
                $uploadedFile,
                is_string($label) ? $label : null
            );

            return $stored['filename'];
        }

        return $this->workspaceService->normalizeIconFilename($fallbackIcon) ?? 'heart.ico';
    }

    /**
     * Build validator for both App Icon (#1) and optional separate System Tray Icon (#2).
     */
    protected function makeDualIconValidator(
        Request $request,
        string $appPreset,
        bool $hasExistingAppCustom,
        bool $useSeparateTray,
        string $trayPreset,
        bool $hasExistingTrayCustom
    ): ValidatorContract {
        $presetRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (!is_string($value) || $value === '') {
                $fail('Pilihan preset ikon tidak valid.');
                return;
            }
            if (in_array($value, ['heart', 'chrome', 'custom'], true)) {
                return;
            }
            if (str_starts_with($value, 'saved:')) {
                $candidate = substr($value, 6);
                if ($this->workspaceService->hasPersistentCustomIcon($candidate)) {
                    return;
                }
                $fail('Ikon tersimpan yang dipilih tidak lagi ditemukan di koleksi lokal.');
                return;
            }
            $fail('Pilihan preset ikon tidak valid.');
        };

        $icoBinaryRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (!($value instanceof UploadedFile) || !$value->isValid()) {
                $fail('File ikon kustom gagal diunggah atau tidak valid.');
                return;
            }

            if (strtolower($value->getClientOriginalExtension()) !== 'ico') {
                $fail('File ikon harus menggunakan ekstensi .ico.');
                return;
            }

            if (!$this->isValidIcoBinary($value)) {
                $fail('File yang diunggah bukan berkas ikon Windows (.ico) yang valid.');
            }
        };

        $rules = [
            'icon_preset' => ['required', $presetRule],
            'custom_icon_label' => ['nullable', 'string', 'max:60'],
        ];

        if ($appPreset === 'custom') {
            $rules['custom_icon'] = $hasExistingAppCustom
                ? ['nullable', 'file', 'max:2048', $icoBinaryRule]
                : ['required', 'file', 'max:2048', $icoBinaryRule];
        }

        if ($useSeparateTray) {
            $rules['tray_icon_preset'] = ['required', $presetRule];
            $rules['custom_tray_icon_label'] = ['nullable', 'string', 'max:60'];
            if ($trayPreset === 'custom') {
                $rules['custom_tray_icon'] = $hasExistingTrayCustom
                    ? ['nullable', 'file', 'max:2048', $icoBinaryRule]
                    : ['required', 'file', 'max:2048', $icoBinaryRule];
            }
        }

        $payload = [
            'icon_preset' => $appPreset,
            'custom_icon' => $request->file('custom_icon'),
            'custom_icon_label' => $request->input('custom_icon_label'),
            'tray_icon_preset' => $trayPreset,
            'custom_tray_icon' => $request->file('custom_tray_icon'),
            'custom_tray_icon_label' => $request->input('custom_tray_icon_label'),
        ];

        return Validator::make($payload, $rules, [
            'custom_icon.required' => 'Silakan pilih file ikon aplikasi (.ico) saat menggunakan opsi Upload Ikon Baru.',
            'custom_icon.file' => 'File ikon aplikasi kustom gagal diunggah atau tidak valid.',
            'custom_icon.max' => 'Ukuran file ikon aplikasi (.ico) maksimal 2 MB.',
            'custom_tray_icon.required' => 'Silakan pilih file ikon System Tray (.ico) saat menggunakan opsi Upload Ikon Baru.',
            'custom_tray_icon.file' => 'File ikon System Tray kustom gagal diunggah atau tidak valid.',
            'custom_tray_icon.max' => 'Ukuran file ikon System Tray (.ico) maksimal 2 MB.',
        ]);
    }

    /**
     * Validate Windows .ico binary header (ICONDIR: 00 00 01 00 + image count >= 1).
     * Works reliably for both classic BMP-in-ICO and modern Vista+ PNG-in-ICO files
     * regardless of PHP finfo MIME detection quirks.
     */
    protected function isValidIcoBinary(UploadedFile $file): bool
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || !is_readable($realPath)) {
            return false;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $header = fread($handle, 22);
        } finally {
            fclose($handle);
        }

        if ($header === false || strlen($header) < 6) {
            return false;
        }

        if (substr($header, 0, 4) !== "\x00\x00\x01\x00") {
            return false;
        }

        $unpacked = unpack('vcount', substr($header, 4, 2));
        $imageCount = (int) ($unpacked['count'] ?? 0);

        return $imageCount >= 1;
    }
}
