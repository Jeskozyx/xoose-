<?php

namespace App\Services;

use App\Services\Storage\GoogleDriveStorageService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SupabaseResourceService
{
    protected string $restUrl;
    protected string $storageUrl;
    protected string $key;
    protected GoogleDriveStorageService $driveStorage;

    public function __construct(?GoogleDriveStorageService $driveStorage = null)
    {
        $rawUrl = config('services.supabase.url', 'https://wqjfunxfngowxwdmyzyj.supabase.co/rest/v1');
        $this->restUrl = rtrim($rawUrl, '/');
        // Ensure storage URL is properly derived (e.g. https://...supabase.co/storage/v1)
        $this->storageUrl = preg_replace('/\/rest\/v1\/?$/', '', $this->restUrl) . '/storage/v1';
        // Prefer service_role key if provided (bypasses RLS), fallback to anon key
        $serviceKey = config('services.supabase.service_key') ?: env('SUPABASE_SERVICE_ROLE_KEY');
        $this->key = $serviceKey ?: config('services.supabase.key', 'sb_publishable_u2lBe4CRF_2XEqbkniBjbw_p0gGEXgZ');
        $this->driveStorage = $driveStorage ?: app(GoogleDriveStorageService::class);
    }

    /**
     * Get real-time stats of Supabase database rows and storage files.
     */
    public function getStats(): array
    {
        $totalScreenshots = 0;
        $totalUsers = 0;
        $usersList = [];

        try {
            // Count hasil_ss
            $ssRes = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
                'Prefer'        => 'count=exact',
                'Range'         => '0-0',
            ])->timeout(5)->get($this->restUrl . '/hasil_ss', ['select' => 'id']);

            $crSS = $ssRes->header('Content-Range');
            if ($crSS && preg_match('/\/(\d+)$/', $crSS, $m)) {
                $totalScreenshots = (int) $m[1];
            }

            // Count & get users
            $uRes = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
                'Prefer'        => 'count=exact',
            ])->timeout(5)->get($this->restUrl . '/user_responses', [
                'select' => 'id,nama,created_at',
                'order'  => 'id.desc',
            ]);

            $crU = $uRes->header('Content-Range');
            if ($crU && preg_match('/\/(\d+)$/', $crU, $m)) {
                $totalUsers = (int) $m[1];
            }

            if ($uRes->successful()) {
                $usersList = collect($uRes->json() ?: [])
                    ->pluck('nama')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
            Log::warning('SupabaseResourceService@getStats error: ' . $e->getMessage());
        }

        return [
            'total_screenshots' => $totalScreenshots,
            'total_users'       => $totalUsers,
            'users'             => $usersList,
        ];
    }

    /**
     * Delete screenshot database records (hasil_ss) and their corresponding storage files.
     */
    public function deleteScreenshots(?string $userName = null, string $bucket = 'screenshots'): array
    {
        $deletedDb = 0;
        $deletedStorage = 0;
        $deletedDrive = 0;

        try {
            // 1. Resolve target query
            $query = [];
            if (!empty($userName) && $userName !== 'all') {
                $query['user_name'] = 'eq.' . $userName;
            } else {
                $query['id'] = 'gt.0';
            }

            // 1a. Delete matching Google Drive files BEFORE deleting hasil_ss rows
            if ($this->driveStorage->isConfigured()) {
                try {
                    $listRes = Http::withHeaders([
                        'apikey'        => $this->key,
                        'Authorization' => 'Bearer ' . $this->key,
                    ])->timeout(12)->get($this->restUrl . '/hasil_ss', array_merge($query, [
                        'select' => 'id,storage_path,image_url',
                    ]));

                    if ($listRes->successful() && is_array($listRes->json())) {
                        $driveIds = [];
                        foreach ($listRes->json() as $row) {
                            if (!is_array($row)) {
                                continue;
                            }
                            $fileId = GoogleDriveStorageService::extractFileIdFromRecord($row);
                            if ($fileId !== null) {
                                $driveIds[$fileId] = true;
                            }
                        }
                        foreach (array_keys($driveIds) as $fileId) {
                            try {
                                if ($this->driveStorage->deleteFile((string) $fileId)) {
                                    $deletedDrive++;
                                }
                            } catch (\Throwable $e) {
                                Log::warning('Google Drive file delete skipped: ' . $e->getMessage(), ['file_id' => $fileId]);
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('SupabaseResourceService Drive pre-scan failed: ' . $e->getMessage());
                }
            }

            // 2. Delete database rows from hasil_ss
            $deleteUrl = $this->restUrl . '/hasil_ss?' . http_build_query($query);

            $deleteRes = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
                'Prefer'        => 'count=exact',
            ])->timeout(15)->delete($deleteUrl);

            if ($deleteRes->successful()) {
                $cr = $deleteRes->header('Content-Range');
                if ($cr && preg_match('/\/(\d+)$/', $cr, $m)) {
                    $deletedDb = (int) $m[1];
                } elseif (is_array($deleteRes->json())) {
                    $deletedDb = count($deleteRes->json());
                }
            }

            // 3. Delete legacy files from Supabase Storage
            $deletedStorage = $this->deleteStorageFiles($bucket, $userName);
        } catch (\Throwable $e) {
            Log::error('SupabaseResourceService@deleteScreenshots error: ' . $e->getMessage());
        }

        return [
            'db_records'    => $deletedDb,
            'storage_files' => $deletedStorage,
            'gdrive_files'  => $deletedDrive,
        ];
    }

    /**
     * Delete a single screenshot row from Supabase hasil_ss along with its Google Drive or Supabase Storage binary.
     *
     * @return array{deleted: bool, gdrive_deleted: bool, storage_deleted: bool}
     */
    public function deleteSingleScreenshot(int $id, string $bucket = 'screenshots'): array
    {
        $gdriveDeleted = false;
        $storageDeleted = false;

        try {
            $fetchRes = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
            ])->timeout(10)->get($this->restUrl . '/hasil_ss', [
                'select' => 'id,storage_path,image_url',
                'id'     => 'eq.' . $id,
                'limit'  => 1,
            ]);

            $rows = $fetchRes->successful() ? $fetchRes->json() : null;
            $row = is_array($rows) && isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;

            if ($row) {
                $driveId = GoogleDriveStorageService::extractFileIdFromRecord($row);
                if ($driveId !== null && $this->driveStorage->isConfigured()) {
                    $gdriveDeleted = $this->driveStorage->deleteFile($driveId);
                } elseif (!empty($row['storage_path']) && is_string($row['storage_path'])) {
                    $prefix = $bucket . '/';
                    $objectPath = str_starts_with($row['storage_path'], $prefix)
                        ? substr($row['storage_path'], strlen($prefix))
                        : $row['storage_path'];
                    if ($objectPath !== '' && !str_starts_with($objectPath, 'gdrive://')) {
                        $delObj = Http::withHeaders([
                            'apikey'        => $this->key,
                            'Authorization' => 'Bearer ' . $this->key,
                            'Content-Type'  => 'application/json',
                        ])->timeout(10)->delete("{$this->storageUrl}/object/{$bucket}", [
                            'prefixes' => [$objectPath],
                        ]);
                        $storageDeleted = $delObj->successful();
                    }
                }
            }

            $delRow = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
            ])->timeout(10)->delete($this->restUrl . '/hasil_ss?' . http_build_query(['id' => 'eq.' . $id]));

            return [
                'deleted' => $delRow->successful(),
                'gdrive_deleted' => $gdriveDeleted,
                'storage_deleted' => $storageDeleted,
            ];
        } catch (\Throwable $e) {
            Log::error('SupabaseResourceService@deleteSingleScreenshot error: ' . $e->getMessage(), ['id' => $id]);

            return [
                'deleted' => false,
                'gdrive_deleted' => false,
                'storage_deleted' => false,
            ];
        }
    }

    /**
     * Delete user response records (user_responses).
     */
    public function deleteUsers(?string $userName = null): int
    {
        $deleted = 0;

        try {
            $query = [];
            if (!empty($userName) && $userName !== 'all') {
                $query['nama'] = 'eq.' . $userName;
            } else {
                $query['id'] = 'gt.0';
            }

            $deleteUrl = $this->restUrl . '/user_responses?' . http_build_query($query);

            $res = Http::withHeaders([
                'apikey'        => $this->key,
                'Authorization' => 'Bearer ' . $this->key,
                'Prefer'        => 'count=exact',
            ])->timeout(10)->delete($deleteUrl);

            if ($res->successful()) {
                $cr = $res->header('Content-Range');
                if ($cr && preg_match('/\/(\d+)$/', $cr, $m)) {
                    $deleted = (int) $m[1];
                } elseif (is_array($res->json())) {
                    $deleted = count($res->json());
                }
            }
        } catch (\Throwable $e) {
            Log::error('SupabaseResourceService@deleteUsers error: ' . $e->getMessage());
        }

        return $deleted;
    }

    /**
     * Delete all files in storage bucket (optionally scoped to a user folder prefix).
     */
    public function deleteStorageFiles(string $bucket = 'screenshots', ?string $prefix = null): int
    {
        $filesToDelete = $this->listStorageFiles($bucket, (!empty($prefix) && $prefix !== 'all') ? $prefix : '');
        if (empty($filesToDelete)) {
            return 0;
        }

        $deletedCount = 0;
        // Batch deletion in chunks of 100
        $chunks = array_chunk($filesToDelete, 100);

        foreach ($chunks as $chunk) {
            try {
                $delRes = Http::withHeaders([
                    'apikey'        => $this->key,
                    'Authorization' => 'Bearer ' . $this->key,
                    'Content-Type'  => 'application/json',
                ])->timeout(15)->delete("{$this->storageUrl}/object/{$bucket}", [
                    'prefixes' => $chunk,
                ]);

                if ($delRes->successful()) {
                    $deletedArray = $delRes->json();
                    $deletedCount += is_array($deletedArray) ? count($deletedArray) : 0;
                }
            } catch (\Throwable $e) {
                Log::warning('Storage delete chunk failed: ' . $e->getMessage());
            }
        }

        return $deletedCount;
    }

    /**
     * Recursively list all file path keys in Supabase storage bucket.
     */
    protected function listStorageFiles(string $bucket, string $prefix = ''): array
    {
        $files = [];
        $offset = 0;
        $limit = 100;

        while (true) {
            try {
                $res = Http::withHeaders([
                    'apikey'        => $this->key,
                    'Authorization' => 'Bearer ' . $this->key,
                    'Content-Type'  => 'application/json',
                ])->timeout(8)->post("{$this->storageUrl}/object/list/{$bucket}", [
                    'prefix' => $prefix,
                    'limit'  => $limit,
                    'offset' => $offset,
                ]);

                if (!$res->successful()) {
                    break;
                }

                $items = $res->json();
                if (empty($items) || !is_array($items)) {
                    break;
                }

                foreach ($items as $item) {
                    $name = $item['name'] ?? '';
                    if (!$name) continue;

                    $fullPath = $prefix ? rtrim($prefix, '/') . '/' . $name : $name;

                    // In Supabase Storage, folder placeholder entries have empty id and metadata
                    if (empty($item['id']) && empty($item['metadata'])) {
                        $subFiles = $this->listStorageFiles($bucket, $fullPath);
                        $files = array_merge($files, $subFiles);
                    } else {
                        $files[] = $fullPath;
                    }
                }

                if (count($items) < $limit) {
                    break;
                }
                $offset += $limit;
            } catch (\Throwable $e) {
                Log::warning('listStorageFiles error: ' . $e->getMessage());
                break;
            }
        }

        return $files;
    }

    /**
     * Perform total cleanup (screenshots, storage files, and user responses).
     */
    public function cleanAll(): array
    {
        $ssResult = $this->deleteScreenshots();
        $deletedUsers = $this->deleteUsers();

        return [
            'screenshots'   => $ssResult['db_records'],
            'storage_files' => $ssResult['storage_files'],
            'users'         => $deletedUsers,
        ];
    }
}
