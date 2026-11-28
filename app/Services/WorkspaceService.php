<?php

namespace App\Services;

use App\Models\AppProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class WorkspaceService
{
    public const BUILTIN_ICONS = ['heart.ico', 'chrome.ico'];

    protected string $pythonBinary;
    protected string $workspaceRoot;
    protected string $tempDir;
    protected TemplateManifestService $manifestService;

    public function __construct(TemplateManifestService $manifestService)
    {
        $this->manifestService = $manifestService;
        $this->pythonBinary = config('application-builder.python', 'python');
        $this->workspaceRoot = config('application-builder.paths.workspace', 'D:/KULIAH/KODINGAN/xoose-loveyou/workspace');
        $this->tempDir = config('application-builder.paths.temp', 'D:/KULIAH/KODINGAN/xoose-loveyou/temp');
    }

    /**
     * Root persistent directory outside ephemeral workspaces for developer-uploaded .ico files.
     */
    public function getCustomIconsDirectory(): string
    {
        return storage_path('app/builder-icons');
    }

    /**
     * Reusable local icon library directory shared across all future projects.
     */
    public function getIconLibraryDirectory(): string
    {
        return rtrim($this->getCustomIconsDirectory(), '/\\') . DIRECTORY_SEPARATOR . 'library';
    }

    /**
     * Metadata index file for the local reusable icon library.
     */
    public function getIconLibraryIndexPath(): string
    {
        return rtrim($this->getIconLibraryDirectory(), '/\\') . DIRECTORY_SEPARATOR . 'index.json';
    }

    /**
     * Normalize an icon filename into a safe basename ending in .ico.
     */
    public function normalizeIconFilename(?string $icon): ?string
    {
        if (!is_string($icon)) {
            return null;
        }

        $trimmed = trim(str_replace('\\', '/', $icon));
        if ($trimmed === '') {
            return null;
        }

        $base = basename($trimmed);
        if ($base === '' || $base === '.' || $base === '..' || !preg_match('/^[A-Za-z0-9._-]+\.ico$/i', $base)) {
            return null;
        }

        return $base;
    }

    /**
     * Determine whether an icon filename refers to a custom uploaded icon rather than a built-in preset.
     */
    public function isCustomIcon(?string $icon): bool
    {
        $normalized = $this->normalizeIconFilename($icon);

        return $normalized !== null && !in_array(strtolower($normalized), self::BUILTIN_ICONS, true);
    }

    /**
     * Resolve the persistent storage path in the reusable library (or legacy root if present).
     */
    public function getPersistentIconPath(string $iconFilename): string
    {
        $safeName = $this->normalizeIconFilename($iconFilename);
        if ($safeName === null) {
            throw new RuntimeException('Nama file ikon kustom tidak valid.');
        }

        $libraryPath = rtrim($this->getIconLibraryDirectory(), '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (File::exists($libraryPath)) {
            return $libraryPath;
        }

        $legacyPath = rtrim($this->getCustomIconsDirectory(), '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (File::exists($legacyPath)) {
            return $legacyPath;
        }

        return $libraryPath;
    }

    /**
     * Resolve existing persistent custom icon path, or null when missing.
     */
    public function resolveExistingCustomIconPath(?string $iconFilename): ?string
    {
        if (!$this->isCustomIcon($iconFilename)) {
            return null;
        }

        $path = $this->getPersistentIconPath($iconFilename);

        return File::exists($path) ? $path : null;
    }

    /**
     * Check whether a persistent custom icon file exists in local storage (library or legacy root).
     */
    public function hasPersistentCustomIcon(?string $iconFilename): bool
    {
        return $this->resolveExistingCustomIconPath($iconFilename) !== null;
    }

    /**
     * Read metadata entries from local library index.json.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function readIconLibraryIndex(): array
    {
        $indexPath = $this->getIconLibraryIndexPath();
        if (!File::exists($indexPath)) {
            return [];
        }

        $decoded = json_decode((string) File::get($indexPath), true);
        if (!is_array($decoded)) {
            return [];
        }

        $mapped = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry) || empty($entry['filename'])) {
                continue;
            }
            $safe = $this->normalizeIconFilename((string) $entry['filename']);
            if ($safe !== null && $this->isCustomIcon($safe)) {
                $entry['filename'] = $safe;
                $mapped[strtolower($safe)] = $entry;
            }
        }

        return $mapped;
    }

    /**
     * Persist metadata entries to local library index.json.
     *
     * @param array<string, array<string, mixed>> $entries
     */
    protected function writeIconLibraryIndex(array $entries): void
    {
        $libraryDir = $this->getIconLibraryDirectory();
        File::makeDirectory($libraryDir, 0755, true, true);

        $ordered = array_values($entries);
        usort($ordered, fn (array $a, array $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        File::put(
            $this->getIconLibraryIndexPath(),
            json_encode($ordered, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Build a human-friendly label from an icon filename when no explicit label was provided.
     */
    protected function humanizeIconFilename(string $filename): string
    {
        $stem = preg_replace('/\.ico$/i', '', $filename) ?? $filename;
        $stem = preg_replace('/-(?:custom|[a-f0-9]{8})$/i', '', $stem) ?? $stem;
        $label = trim(preg_replace('/[_-]+/', ' ', $stem) ?? $stem);

        return $label !== '' ? Str::title($label) : $filename;
    }

    /**
     * List all locally saved reusable custom .ico icons (newest first).
     * Automatically discovers files in library/ as well as legacy builder-icons/ files.
     *
     * @return array<int, array{filename: string, label: string, original_name: string, size_bytes: int, sha256: string, created_at: string}>
     */
    public function listSavedIcons(): array
    {
        $index = $this->readIconLibraryIndex();
        $found = [];

        $scanDirs = [
            $this->getIconLibraryDirectory(),
            $this->getCustomIconsDirectory(),
        ];

        foreach ($scanDirs as $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }

            foreach (File::files($dir) as $fileInfo) {
                $safe = $this->normalizeIconFilename($fileInfo->getFilename());
                if ($safe === null || !$this->isCustomIcon($safe)) {
                    continue;
                }

                $key = strtolower($safe);
                if (isset($found[$key])) {
                    continue;
                }

                $meta = $index[$key] ?? [];
                $fullPath = $fileInfo->getPathname();
                $size = (int) ($meta['size_bytes'] ?? @filesize($fullPath) ?: 0);
                $sha256 = (string) ($meta['sha256'] ?? @hash_file('sha256', $fullPath) ?: '');
                $createdAt = (string) ($meta['created_at'] ?? date(DATE_ATOM, (int) $fileInfo->getMTime()));
                $label = trim((string) ($meta['label'] ?? ''));

                $found[$key] = [
                    'filename' => $safe,
                    'label' => $label !== '' ? $label : $this->humanizeIconFilename($safe),
                    'original_name' => (string) ($meta['original_name'] ?? $safe),
                    'size_bytes' => $size,
                    'sha256' => $sha256,
                    'created_at' => $createdAt,
                ];
            }
        }

        $items = array_values($found);
        usort($items, fn (array $a, array $b) => strcmp($b['created_at'], $a['created_at']));

        return $items;
    }

    /**
     * Persist an uploaded custom .ico into the reusable local icon library (deduplicated by SHA-256).
     *
     * @return array{filename: string, label: string, original_name: string, size_bytes: int, sha256: string, created_at: string}
     */
    public function storeReusableIcon(UploadedFile $uploadedFile, ?string $label = null): array
    {
        $realPath = $uploadedFile->getRealPath();
        $contents = $realPath !== false ? @file_get_contents($realPath) : false;
        if ($contents === false || $contents === '') {
            throw new RuntimeException('Gagal membaca konten file ikon (.ico) yang diunggah.');
        }

        $sha256 = hash('sha256', $contents);
        $shortHash = substr($sha256, 0, 8);
        $originalName = $uploadedFile->getClientOriginalName() ?: 'custom-icon.ico';
        $cleanLabel = trim((string) ($label ?? ''));

        $libraryDir = $this->getIconLibraryDirectory();
        File::makeDirectory($libraryDir, 0755, true, true);

        $index = $this->readIconLibraryIndex();

        // Deduplicate by SHA-256 if the exact same .ico is already in the local library
        foreach ($index as $key => $entry) {
            if (($entry['sha256'] ?? '') === $sha256 && $this->hasPersistentCustomIcon($entry['filename'])) {
                if ($cleanLabel !== '' && $cleanLabel !== ($entry['label'] ?? '')) {
                    $index[$key]['label'] = Str::limit($cleanLabel, 60, '');
                    $this->writeIconLibraryIndex($index);
                }

                return [
                    'filename' => (string) $index[$key]['filename'],
                    'label' => (string) ($index[$key]['label'] ?? $this->humanizeIconFilename((string) $index[$key]['filename'])),
                    'original_name' => (string) ($index[$key]['original_name'] ?? $originalName),
                    'size_bytes' => (int) ($index[$key]['size_bytes'] ?? strlen($contents)),
                    'sha256' => $sha256,
                    'created_at' => (string) ($index[$key]['created_at'] ?? now()->toIso8601String()),
                ];
            }
        }

        $baseSource = $cleanLabel !== ''
            ? $cleanLabel
            : (preg_replace('/\.ico$/i', '', $originalName) ?: 'custom-icon');
        $slugBase = Str::slug($baseSource);
        if ($slugBase === '') {
            $slugBase = 'custom-icon';
        }
        $slugBase = Str::limit($slugBase, 48, '');

        $filename = $this->normalizeIconFilename("{$slugBase}-{$shortHash}.ico");
        if ($filename === null || !$this->isCustomIcon($filename)) {
            $filename = "icon-{$shortHash}.ico";
        }

        $targetPath = rtrim($libraryDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        File::put($targetPath, $contents);

        $entry = [
            'filename' => $filename,
            'label' => $cleanLabel !== '' ? Str::limit($cleanLabel, 60, '') : $this->humanizeIconFilename($originalName),
            'original_name' => basename(str_replace('\\', '/', $originalName)),
            'size_bytes' => strlen($contents),
            'sha256' => $sha256,
            'created_at' => now()->toIso8601String(),
        ];

        $index[strtolower($filename)] = $entry;
        $this->writeIconLibraryIndex($index);

        return $entry;
    }

    /**
     * Backward-compatible helper that saves an uploaded custom .ico into the local reusable library
     * and returns its canonical filename.
     */
    public function storeCustomIcon(string $slug, UploadedFile $uploadedFile, ?string $label = null): string
    {
        $stored = $this->storeReusableIcon($uploadedFile, $label);

        return $stored['filename'];
    }

    /**
     * Delete an icon from the local reusable library (or legacy root) explicitly requested by user.
     */
    public function deleteLibraryIcon(?string $iconFilename): bool
    {
        $safeName = $this->normalizeIconFilename($iconFilename);
        if ($safeName === null || !$this->isCustomIcon($safeName)) {
            return false;
        }

        $deleted = false;
        $libraryPath = rtrim($this->getIconLibraryDirectory(), '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (File::exists($libraryPath)) {
            File::delete($libraryPath);
            $deleted = true;
        }

        $legacyPath = rtrim($this->getCustomIconsDirectory(), '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (File::exists($legacyPath)) {
            File::delete($legacyPath);
            $deleted = true;
        }

        $index = $this->readIconLibraryIndex();
        $key = strtolower($safeName);
        if (isset($index[$key])) {
            unset($index[$key]);
            $this->writeIconLibraryIndex($index);
            $deleted = true;
        }

        return $deleted;
    }

    /**
     * Delete a single legacy persistent custom icon file outside the reusable library if it exists.
     */
    public function deletePersistentCustomIcon(?string $iconFilename): void
    {
        $safeName = $this->normalizeIconFilename($iconFilename);
        if ($safeName === null || !$this->isCustomIcon($safeName)) {
            return;
        }

        // Only delete legacy root file; keep shared reusable library icons intact for future projects.
        $legacyPath = rtrim($this->getCustomIconsDirectory(), '/\\') . DIRECTORY_SEPARATOR . $safeName;
        if (File::exists($legacyPath)) {
            File::delete($legacyPath);
        }
    }

    /**
     * Preserve reusable library icons when deleting a project (only removes legacy per-project file).
     */
    public function deleteProjectCustomIcons(AppProject $project): void
    {
        $this->deletePersistentCustomIcon($project->slug . '-custom.ico');
    }

    /**
     * Copy both configured App Icon and System Tray Icon (when custom) into workspace backend/resources/.
     */
    public function ensureCustomIconsInWorkspace(AppProject $project, string $workspacePath): void
    {
        $appIcon = $this->normalizeIconFilename($project->configuration['icon'] ?? 'heart.ico') ?? 'heart.ico';
        $trayIcon = $this->normalizeIconFilename($project->configuration['tray_icon'] ?? $appIcon) ?? $appIcon;

        $resourcesDir = rtrim($workspacePath, '/\\') . '/backend/resources';

        foreach (array_unique([$appIcon, $trayIcon]) as $iconName) {
            if (!$this->isCustomIcon($iconName)) {
                continue;
            }

            $persistentIconPath = $this->resolveExistingCustomIconPath($iconName);
            if ($persistentIconPath !== null) {
                File::makeDirectory($resourcesDir, 0755, true, true);
                File::copy($persistentIconPath, $resourcesDir . '/' . $iconName);
            }
        }
    }

    /**
     * Salvage any legacy workspace-only custom icons into persistent storage before --force sync.
     */
    protected function salvageLegacyWorkspaceIcons(AppProject $project, array $iconNames): void
    {
        foreach (array_unique($iconNames) as $iconName) {
            if (!$this->isCustomIcon($iconName) || $this->hasPersistentCustomIcon($iconName)) {
                continue;
            }

            $legacyWorkspaceIcon = rtrim($this->workspaceRoot, '/\\') . '/' . $project->slug . '/backend/resources/' . $iconName;
            if (File::exists($legacyWorkspaceIcon)) {
                File::makeDirectory($this->getIconLibraryDirectory(), 0755, true, true);
                $dest = rtrim($this->getIconLibraryDirectory(), '/\\') . DIRECTORY_SEPARATOR . $iconName;
                File::copy($legacyWorkspaceIcon, $dest);
            }
        }
    }

    /**
     * Create or refresh project workspace via Python CLI.
     */
    public function syncWorkspace(AppProject $project, bool $force = true): string
    {
        // 1. Resolve App Icon (#1) & System Tray Icon (#2) and salvage legacy workspace-only files
        $appIcon = $this->normalizeIconFilename($project->configuration['icon'] ?? 'heart.ico') ?? 'heart.ico';
        $trayIcon = $this->normalizeIconFilename($project->configuration['tray_icon'] ?? $appIcon) ?? $appIcon;
        $this->salvageLegacyWorkspaceIcons($project, [$appIcon, $trayIcon]);

        // 2. Generate full project manifest with both icons
        $manifestData = $this->manifestService->generateProjectManifest(
            $project->name,
            $project->slug,
            $project->features ?: [],
            $project->configuration ?: [],
            $appIcon,
            $trayIcon
        );

        if (!File::exists($this->tempDir)) {
            File::makeDirectory($this->tempDir, 0755, true);
        }

        $tempManifestFile = rtrim($this->tempDir, '/\\') . '/manifest_' . $project->slug . '_' . time() . '.json';
        File::put($tempManifestFile, json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // 3. Prepare array arguments for Symfony Process
        $args = [
            $this->pythonBinary,
            '-m',
            'xoose_builder.cli',
            'workspace',
            '--manifest',
            $tempManifestFile,
            '--workspace-root',
            $this->workspaceRoot,
        ];

        if ($force) {
            $args[] = '--force';
        }

        $userProfile = getenv('USERPROFILE') ?: (getenv('HOME') ?: 'C:\\Users\\Jeskozyx');
        $homeDrive = getenv('HOMEDRIVE') ?: 'C:';
        $homePath = getenv('HOMEPATH') ?: '\\Users\\Jeskozyx';
        $systemPath = getenv('PATH') ?: (getenv('Path') ?: ($_SERVER['Path'] ?? ($_SERVER['PATH'] ?? '')));
        if (empty($systemPath)) {
            $systemPath = 'C:\\WINDOWS\\system32;C:\\WINDOWS;C:\\WINDOWS\\System32\\Wbem;C:\\WINDOWS\\System32\\WindowsPowerShell\\v1.0\\;C:\\Users\\Jeskozyx\\AppData\\Local\\Programs\\Python\\Python314\\Scripts\\;C:\\Users\\Jeskozyx\\AppData\\Local\\Programs\\Python\\Python314\\';
        }

        $env = array_merge($_SERVER, $_ENV, [
            'PATH' => $systemPath,
            'Path' => $systemPath,
            'USERPROFILE' => $userProfile,
            'HOMEDRIVE' => $homeDrive,
            'HOMEPATH' => $homePath,
            'APPDATA' => getenv('APPDATA') ?: ($userProfile . '\\AppData\\Roaming'),
            'LOCALAPPDATA' => getenv('LOCALAPPDATA') ?: ($userProfile . '\\AppData\\Local'),
            'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
            'WINDIR' => getenv('WINDIR') ?: 'C:\\Windows',
            'TEMP' => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP' => getenv('TMP') ?: sys_get_temp_dir(),
        ]);

        try {
            $process = new Process($args, null, $env);
            $process->setTimeout(60);
            $process->run();
        } finally {
            // Always clean up temp manifest file
            if (File::exists($tempManifestFile)) {
                File::delete($tempManifestFile);
            }
        }

        $stdout = trim($process->getOutput());
        $stderr = trim($process->getErrorOutput());

        $result = json_decode($stdout, true);

        if (!$process->isSuccessful() || empty($result['success'])) {
            $errorMsg = $result['error'] ?? $stderr ?: 'Gagal membuat workspace proyek.';
            throw new RuntimeException("Workspace Error ({$project->slug}): {$errorMsg}");
        }

        $workspacePath = $result['workspace_path'] ?? ($this->workspaceRoot . '/' . $project->slug);

        // 4. Restore persisted custom .ico files (App + Tray) into workspace AFTER --force recreation
        $this->ensureCustomIconsInWorkspace($project, $workspacePath);

        // Update project with workspace path and status
        $project->update([
            'workspace_path' => $workspacePath,
            'status' => 'ready',
        ]);

        return $workspacePath;
    }
}
