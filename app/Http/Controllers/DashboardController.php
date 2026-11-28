<?php

namespace App\Http\Controllers;

use App\Models\AppDevice;
use App\Models\AppProject;
use App\Models\ManagedApp;
use App\Models\ServiceCommand;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman Dashboard operasional Xoose (Supabase Folders + App Builder + Remote Control).
     */
    public function index()
    {
        $folderResult = $this->fetchFoldersWithStatus();
        $folders = $folderResult['folders'];

        $totalScreenshots = collect($folders)->sum(fn ($folder) => (int) ($folder['items'] ?? 0));
        $foldersWithCapturesCount = collect($folders)->filter(fn ($folder) => (int) ($folder['items'] ?? 0) > 0)->count();
        $emptyFoldersCount = count($folders) - $foldersWithCapturesCount;

        $recentProjects = collect();
        $projectsCount = 0;
        $builtProjectsCount = 0;

        $managedAppsCount = 0;
        $devicesCount = 0;
        $onlineDevicesCount = 0;
        $offlineDevicesCount = 0;
        $pendingCommandsCount = 0;
        $recentDevices = collect();

        try {
            if (Schema::hasTable('app_projects')) {
                $projectsCount = AppProject::count();
                $builtProjectsCount = AppProject::where('status', 'built')->count();
                $recentProjects = AppProject::with('latestBuild')
                    ->latest('updated_at')
                    ->take(5)
                    ->get();
            }

            if (auth()->check() && Schema::hasTable('managed_apps')) {
                $ownerId = auth()->id();
                $ownerScope = static function ($query) use ($ownerId): void {
                    $query->where('owner_id', $ownerId)
                        ->orWhereNull('owner_id');
                };

                $managedAppsCount = ManagedApp::query()
                    ->where($ownerScope)
                    ->count();

                if (Schema::hasTable('app_devices')) {
                    $deviceQuery = AppDevice::query()
                        ->whereHas('managedApp', $ownerScope);

                    $devicesCount = (clone $deviceQuery)->count();

                    $timeout = (int) config('remote-control.heartbeat_timeout_seconds', 90);
                    $onlineDevicesCount = (clone $deviceQuery)
                        ->whereNull('revoked_at')
                        ->where('status', AppDevice::STATUS_ONLINE)
                        ->where('last_seen_at', '>=', now()->subSeconds($timeout))
                        ->count();

                    $offlineDevicesCount = max(0, $devicesCount - $onlineDevicesCount);

                    $recentDevices = (clone $deviceQuery)
                        ->with('managedApp')
                        ->orderByDesc('last_seen_at')
                        ->orderByDesc('id')
                        ->take(5)
                        ->get();
                }

                if (Schema::hasTable('service_commands')) {
                    $pendingCommandsCount = ServiceCommand::query()
                        ->whereIn('status', [ServiceCommand::STATUS_PENDING, ServiceCommand::STATUS_DELIVERED])
                        ->where(function ($query): void {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        })
                        ->whereHas('device.managedApp', $ownerScope)
                        ->count();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Dashboard local metrics load skipped: ' . $e->getMessage());
        }

        $supabaseConfig = $this->supabaseConfig();
        $templatePath = trim((string) config('application-builder.paths.template', ''));
        $enginePath = trim((string) config('application-builder.paths.engine', ''));

        $ecosystem = [
            'supabase_host'       => $supabaseConfig['host'] !== '' ? $supabaseConfig['host'] : 'Belum dikonfigurasi',
            'supabase_base_url'   => $supabaseConfig['base_url'],
            'supabase_configured' => $folderResult['configured'],
            'supabase_connected'  => $folderResult['connected'],
            'supabase_status'     => $folderResult['status'],
            'supabase_error'      => $folderResult['error'],
            'template_ready'      => $templatePath !== '' && is_dir($templatePath),
            'engine_ready'        => $enginePath !== '' && is_dir($enginePath),
        ];

        $metrics = [
            'folders_count'               => count($folders),
            'folders_with_captures_count' => $foldersWithCapturesCount,
            'empty_folders_count'         => $emptyFoldersCount,
            'total_screenshots'           => $totalScreenshots,
            'projects_count'              => $projectsCount,
            'built_projects_count'        => $builtProjectsCount,
            'managed_apps_count'          => $managedAppsCount,
            'devices_count'               => $devicesCount,
            'online_devices_count'        => $onlineDevicesCount,
            'offline_devices_count'       => $offlineDevicesCount,
            'pending_commands_count'      => $pendingCommandsCount,
        ];

        return view('dashboard', compact(
            'folders',
            'recentProjects',
            'recentDevices',
            'metrics',
            'ecosystem'
        ));
    }

    /**
     * Tampilkan halaman Folders dengan data dari tabel Supabase hasil_ss (difilter per user).
     */
    public function folders(Request $request)
    {
        $supabaseConfig = $this->supabaseConfig();
        $folderResult = $this->fetchFoldersWithStatus();
        $folders = $folderResult['folders'];

        // Default ke folder user pertama jika tidak ada query ?folder=...
        $defaultFolder = ! empty($folders[0]['title']) ? $folders[0]['title'] : 'all';
        $requestedFolder = trim((string) $request->query('folder', ''));
        $folderName = $requestedFolder !== '' ? $requestedFolder : $defaultFolder;

        $screenshots = [];
        $activeWindows = [];
        $userResponse = null;

        if ($supabaseConfig['configured']) {
            try {
                $queryParams = [
                    'select' => '*',
                    'order'  => 'id.desc',
                ];

                // Filter per user: jika bukan 'all', hanya ambil screenshot milik user_name tersebut
                if ($folderName !== 'all' && $folderName !== 'hasil_ss') {
                    $queryParams['user_name'] = 'eq.' . $folderName;
                }

                $response = Http::withHeaders([
                    'apikey'        => $supabaseConfig['key'],
                    'Authorization' => 'Bearer ' . $supabaseConfig['key'],
                ])
                    ->timeout(8)
                    ->get($supabaseConfig['rest_url'] . '/hasil_ss', $queryParams);

                if ($response->successful()) {
                    $decoded = $response->json();
                    if (is_array($decoded) && array_is_list($decoded)) {
                        $screenshots = array_values(array_filter($decoded, 'is_array'));

                        // Kumpulkan daftar unique active window untuk filter
                        $activeWindows = collect($screenshots)
                            ->pluck('active_window')
                            ->filter(fn ($w) => ! empty(trim((string) $w)))
                            ->map(fn ($w) => trim((string) $w))
                            ->unique()
                            ->values()
                            ->take(12)
                            ->all();
                    } else {
                        Log::warning('Supabase hasil_ss returned malformed JSON response.');
                    }
                } else {
                    Log::warning('Supabase hasil_ss fetch failed: ' . $response->status() . ' - ' . mb_substr($response->body(), 0, 500));
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengambil data dari Supabase hasil_ss: ' . $e->getMessage());
            }

            // Ambil detail data dari tabel user_responses untuk nama folder ini
            if ($folderName !== 'all' && $folderName !== 'hasil_ss') {
                try {
                    $uRes = Http::withHeaders([
                        'apikey'        => $supabaseConfig['key'],
                        'Authorization' => 'Bearer ' . $supabaseConfig['key'],
                    ])
                        ->timeout(5)
                        ->get($supabaseConfig['rest_url'] . '/user_responses', [
                            'select' => '*',
                            'nama'   => 'eq.' . $folderName,
                            'limit'  => 1,
                        ]);

                    if ($uRes->successful()) {
                        $uData = $uRes->json();
                        if (is_array($uData) && isset($uData[0]) && is_array($uData[0])) {
                            $userResponse = $uData[0];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengambil user_response detail: ' . $e->getMessage());
                }
            }
        }

        // Tentukan metadata device_name, resolution, dan status dari tabel hasil_ss & user_responses
        $latestSS = ! empty($screenshots) ? $screenshots[0] : null;
        $folderDeviceName = $latestSS['device_name'] ?? (! empty($screenshots) ? collect($screenshots)->pluck('device_name')->filter()->first() : null);
        $folderResolution = $latestSS['resolution'] ?? (! empty($screenshots) ? collect($screenshots)->pluck('resolution')->filter()->first() : null);
        $folderSsStatus = $latestSS['status'] ?? null;
        $folderUserStatus = $userResponse['status'] ?? null;

        return view('folders', compact(
            'screenshots',
            'folderName',
            'folders',
            'activeWindows',
            'userResponse',
            'folderDeviceName',
            'folderResolution',
            'folderSsStatus',
            'folderUserStatus'
        ));
    }

    /**
     * Helper untuk mengambil data folders dari user_responses dan menghitung jumlah screenshot per user.
     */
    protected function fetchFolders(): array
    {
        return $this->fetchFoldersWithStatus()['folders'];
    }

    /**
     * Ambil daftar folder dari Supabase beserta status koneksi riilnya.
     *
     * @return array{folders: array<int, array<string, mixed>>, configured: bool, connected: bool, status: string, error: ?string}
     */
    protected function fetchFoldersWithStatus(): array
    {
        $supabaseConfig = $this->supabaseConfig();

        if (! $supabaseConfig['configured']) {
            return [
                'folders'    => [],
                'configured' => false,
                'connected'  => false,
                'status'     => 'unconfigured',
                'error'      => 'Konfigurasi Supabase (URL atau API key) belum lengkap.',
            ];
        }

        try {
            // 1. Ambil data users dari user_responses
            $response = Http::withHeaders([
                'apikey'        => $supabaseConfig['key'],
                'Authorization' => 'Bearer ' . $supabaseConfig['key'],
            ])
                ->timeout(6)
                ->get($supabaseConfig['rest_url'] . '/user_responses', [
                    'select' => '*',
                    'order'  => 'id.desc',
                ]);

            if (! $response->successful()) {
                Log::warning('Supabase user_responses fetch failed', [
                    'status' => $response->status(),
                    'body'   => mb_substr($response->body(), 0, 500),
                ]);

                return [
                    'folders'    => [],
                    'configured' => true,
                    'connected'  => false,
                    'status'     => 'offline',
                    'error'      => 'Layanan Supabase mengembalikan status HTTP ' . $response->status() . '.',
                ];
            }

            $rows = $response->json();
            if (! is_array($rows) || ! array_is_list($rows)) {
                Log::warning('Supabase user_responses returned non-list JSON response.');

                return [
                    'folders'    => [],
                    'configured' => true,
                    'connected'  => false,
                    'status'     => 'offline',
                    'error'      => 'Format respons dari Supabase tidak valid.',
                ];
            }

            // Deduplikasi case-insensitive & whitespace-insensitive, abaikan nama kosong
            $uniqueUsers = [];
            $seenNames = [];

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $cleanName = $this->trimWhitespace((string) ($row['nama'] ?? ''));
                if ($cleanName === '') {
                    continue;
                }

                $normKey = mb_strtolower($cleanName, 'UTF-8');
                if (isset($seenNames[$normKey])) {
                    continue;
                }

                $seenNames[$normKey] = true;
                $uniqueUsers[] = [
                    'nama'     => $cleanName,
                    'norm_key' => $normKey,
                    'row'      => $row,
                ];
            }

            if ($uniqueUsers === []) {
                return [
                    'folders'    => [],
                    'configured' => true,
                    'connected'  => true,
                    'status'     => 'online',
                    'error'      => null,
                ];
            }

            // 2. Hitung jumlah screenshot per user secara paralel menggunakan Prefer: count=exact
            $ssCounts = [];
            try {
                $poolKeyToNorm = [];
                $countResponses = Http::pool(function (Pool $pool) use ($uniqueUsers, $supabaseConfig, &$poolKeyToNorm) {
                    $requests = [];
                    foreach ($uniqueUsers as $index => $entry) {
                        $poolKey = 'u_' . $index;
                        $poolKeyToNorm[$poolKey] = $entry['norm_key'];

                        $requests[] = $pool->as($poolKey)
                            ->withHeaders([
                                'apikey'        => $supabaseConfig['key'],
                                'Authorization' => 'Bearer ' . $supabaseConfig['key'],
                                'Prefer'        => 'count=exact',
                                'Range'         => '0-0',
                            ])
                            ->timeout(4)
                            ->get($supabaseConfig['rest_url'] . '/hasil_ss', [
                                'select'    => 'id',
                                'user_name' => 'eq.' . $entry['nama'],
                            ]);
                    }

                    return $requests;
                });

                foreach ($countResponses as $poolKey => $res) {
                    $normKey = $poolKeyToNorm[$poolKey] ?? null;
                    if ($normKey === null) {
                        continue;
                    }

                    if ($res instanceof Response && in_array($res->status(), [200, 206], true)) {
                        $cr = $res->header('Content-Range'); // e.g. "0-0/9" or "*/0"
                        if ($cr && preg_match('/\/(\d+)$/', $cr, $m)) {
                            $ssCounts[$normKey] = (int) $m[1];
                        } else {
                            $decoded = $res->json();
                            $ssCounts[$normKey] = is_array($decoded) && array_is_list($decoded) ? count($decoded) : 0;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Pool count hasil_ss failed: ' . $e->getMessage());
            }

            $themes = ['lavender', 'sky', 'peach'];
            $folders = [];

            foreach ($uniqueUsers as $index => $entry) {
                $row = $entry['row'];
                $title = $entry['nama'];
                $normKey = $entry['norm_key'];

                $folders[] = [
                    'id'         => 'folder-' . ($row['id'] ?? $index),
                    'db_id'      => $row['id'] ?? null,
                    'title'      => $title,
                    'items'      => $ssCounts[$normKey] ?? 0,
                    'theme'      => $themes[$index % count($themes)],
                    'avatars'    => [],
                    'extra'      => 0,
                    'status'     => $row['status'] ?? 'Active',
                    'date'       => $row['tanggal_date'] ?? null,
                    'created_at' => $row['created_at'] ?? null,
                ];
            }

            return [
                'folders'    => $folders,
                'configured' => true,
                'connected'  => true,
                'status'     => 'online',
                'error'      => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal koneksi ke Supabase user_responses: ' . $e->getMessage());

            return [
                'folders'    => [],
                'configured' => true,
                'connected'  => false,
                'status'     => 'offline',
                'error'      => 'Tidak dapat terhubung ke server Supabase saat ini.',
            ];
        }
    }

    /**
     * Tambah folder baru ke Supabase user_responses.
     */
    public function storeFolder(Request $request)
    {
        if ($request->has('nama') && is_string($request->input('nama'))) {
            $request->merge([
                'nama' => $this->trimWhitespace($request->input('nama')),
            ]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:1', 'max:255'],
        ], [
            'nama.required' => 'Nama folder wajib diisi.',
            'nama.string'   => 'Nama folder harus berupa teks.',
            'nama.min'      => 'Nama folder tidak boleh kosong.',
            'nama.max'      => 'Nama folder maksimal 255 karakter.',
        ]);

        $nama = $this->trimWhitespace($validated['nama']);
        if ($nama === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nama folder wajib diisi.',
                'errors'  => [
                    'nama' => ['Nama folder wajib diisi.'],
                ],
            ], 422);
        }

        $supabaseConfig = $this->supabaseConfig();
        if (! $supabaseConfig['configured']) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi Supabase belum lengkap. Folder tidak dapat disimpan saat ini.',
            ], 503);
        }

        try {
            // Cek duplikasi case-insensitive & whitespace-insensitive terlebih dahulu
            $escapedForIlike = str_replace(['\\', '%', '_', '*'], ['\\\\', '\\%', '\\_', '\\*'], $nama);
            $checkResponse = Http::withHeaders([
                'apikey'        => $supabaseConfig['key'],
                'Authorization' => 'Bearer ' . $supabaseConfig['key'],
            ])
                ->timeout(6)
                ->get($supabaseConfig['rest_url'] . '/user_responses', [
                    'select' => 'id,nama',
                    'nama'   => 'ilike.' . $escapedForIlike,
                ]);

            if (! $checkResponse->successful()) {
                Log::warning('Supabase duplicate check failed before storeFolder', [
                    'status' => $checkResponse->status(),
                    'body'   => mb_substr($checkResponse->body(), 0, 500),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memverifikasi folder di Supabase. Silakan coba lagi.',
                ], 502);
            }

            $existingRows = $checkResponse->json();
            if (is_array($existingRows) && array_is_list($existingRows)) {
                $targetNorm = mb_strtolower($nama, 'UTF-8');
                foreach ($existingRows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $existingName = $this->trimWhitespace((string) ($row['nama'] ?? ''));
                    if ($existingName !== '' && mb_strtolower($existingName, 'UTF-8') === $targetNorm) {
                        return response()->json([
                            'success' => false,
                            'message' => "Folder \"{$nama}\" sudah ada.",
                            'errors'  => [
                                'nama' => ["Folder \"{$nama}\" sudah ada."],
                            ],
                        ], 422);
                    }
                }
            }

            $response = Http::withHeaders([
                'apikey'        => $supabaseConfig['key'],
                'Authorization' => 'Bearer ' . $supabaseConfig['key'],
                'Content-Type'  => 'application/json',
                'Prefer'        => 'return=representation',
            ])
                ->timeout(6)
                ->post($supabaseConfig['rest_url'] . '/user_responses', [
                    'nama'         => $nama,
                    'tanggal_date' => now()->toDateString(),
                    'status'       => 'yes',
                ]);

            if ($response->successful()) {
                $decoded = $response->json();
                $data = is_array($decoded) ? $decoded : [];

                return response()->json([
                    'success' => true,
                    'message' => 'Folder berhasil disimpan.',
                    'data'    => $data,
                    'folder'  => [
                        'title' => $nama,
                        'items' => 0,
                    ],
                ], 201);
            }

            Log::warning('Supabase storeFolder upstream error', [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan folder ke Supabase. Silakan coba lagi nanti.',
            ], 502);
        } catch (\Throwable $e) {
            Log::warning('Supabase storeFolder exception: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat terhubung ke Supabase saat menyimpan folder.',
            ], 503);
        }
    }

    /**
     * Ambil dan normalisasi konfigurasi Supabase dari config/services.php.
     *
     * @return array{configured: bool, rest_url: string, base_url: string, host: string, key: string}
     */
    protected function supabaseConfig(): array
    {
        $rawUrl = trim((string) config('services.supabase.url', ''));
        $key = trim((string) config('services.supabase.key', ''));
        $restUrl = rtrim($rawUrl, '/');
        $validUrl = $restUrl !== '' && filter_var($restUrl, FILTER_VALIDATE_URL) !== false;
        $configured = $validUrl && $key !== '';

        $baseUrl = $validUrl
            ? (string) preg_replace('#/rest/v1$#i', '', $restUrl)
            : '';

        $host = $validUrl
            ? (string) (parse_url($restUrl, PHP_URL_HOST) ?: '')
            : '';

        return [
            'configured' => $configured,
            'rest_url'   => $restUrl,
            'base_url'   => $baseUrl,
            'host'       => $host,
            'key'        => $key,
        ];
    }

    /**
     * Pangkas spasi ASCII maupun Unicode di awal dan akhir string.
     */
    protected function trimWhitespace(string $value): string
    {
        $trimmed = preg_replace('/^\s+|\s+$/u', '', $value);

        return $trimmed !== null ? $trimmed : trim($value);
    }
}
