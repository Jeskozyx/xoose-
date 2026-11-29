<?php

namespace App\Services\Storage;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleDriveStorageService
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const FILES_URL = 'https://www.googleapis.com/drive/v3/files';
    private const UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files';
    private const TOKEN_CACHE_KEY = 'xoose_gdrive_access_token';

    /**
     * Check whether all required Google Drive OAuth 2.0 credentials are configured.
     */
    public function isConfigured(): bool
    {
        return trim((string) config('services.google_drive.client_id', '')) !== ''
            && trim((string) config('services.google_drive.client_secret', '')) !== ''
            && trim((string) config('services.google_drive.refresh_token', '')) !== ''
            && trim((string) config('services.google_drive.root_folder_id', '')) !== '';
    }

    /**
     * Extract a Google Drive file ID from a hasil_ss record (storage_path or image_url).
     */
    public static function extractFileIdFromRecord(array $row): ?string
    {
        $storagePath = trim((string) ($row['storage_path'] ?? ''));
        if (preg_match('/^gdrive:\/\/([A-Za-z0-9_-]{10,128})$/', $storagePath, $matches)) {
            return $matches[1];
        }

        $imageUrl = trim((string) ($row['image_url'] ?? ''));
        if (preg_match('~/remote/media/gdrive/([A-Za-z0-9_-]{10,128})(?:[/?#]|$)~', $imageUrl, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Fetch and cache an OAuth 2.0 access token using the configured refresh_token.
     */
    public function getAccessToken(bool $forceRefresh = false): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial Google Drive OAuth 2.0 belum lengkap di .env.');
        }

        if ($forceRefresh) {
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        return Cache::remember(self::TOKEN_CACHE_KEY, now()->addMinutes(50), function () {
            $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'client_id' => config('services.google_drive.client_id'),
                'client_secret' => config('services.google_drive.client_secret'),
                'refresh_token' => config('services.google_drive.refresh_token'),
                'grant_type' => 'refresh_token',
            ]);

            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('Gagal refresh token Google Drive: ' . $response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * Find an existing subfolder by name under parentId or create it if missing.
     */
    public function findOrCreateFolder(string $folderName, string $parentId): string
    {
        $safeName = trim((string) preg_replace('/[^A-Za-z0-9._-]/', '_', $folderName)) ?: 'unknown';
        $cacheKey = 'xoose_gdrive_folder_' . md5($parentId . '|' . $safeName);

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($safeName, $parentId) {
            $token = $this->getAccessToken();
            $escapedName = str_replace(['\\', "'"], ['\\\\', "\\'"], $safeName);
            $query = "mimeType='application/vnd.google-apps.folder' and name='{$escapedName}' and '{$parentId}' in parents and trashed=false";

            $search = Http::withToken($token)->timeout(20)->get(self::FILES_URL, [
                'q' => $query,
                'fields' => 'files(id, name)',
                'pageSize' => 1,
            ]);

            if ($search->status() === 401) {
                $token = $this->getAccessToken(true);
                $search = Http::withToken($token)->timeout(20)->get(self::FILES_URL, [
                    'q' => $query,
                    'fields' => 'files(id, name)',
                    'pageSize' => 1,
                ]);
            }

            if ($search->successful() && ! empty($search->json('files'))) {
                return (string) $search->json('files.0.id');
            }

            $create = Http::withToken($token)->timeout(20)->post(self::FILES_URL . '?fields=id', [
                'name' => $safeName,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentId],
            ]);

            if ($create->status() === 401) {
                $token = $this->getAccessToken(true);
                $create = Http::withToken($token)->timeout(20)->post(self::FILES_URL . '?fields=id', [
                    'name' => $safeName,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => [$parentId],
                ]);
            }

            if ($create->failed() || ! $create->json('id')) {
                throw new RuntimeException('Gagal membuat folder Google Drive: ' . $create->body());
            }

            return (string) $create->json('id');
        });
    }

    /**
     * Upload a binary screenshot into Root / <deviceCode> / <YYYY-MM-DD> / <fileName>.
     *
     * @return array{provider: string, file_id: string, name: string, size: int, mime_type: string, folder_id: string}
     */
    public function uploadScreenshot(
        string $binaryContent,
        string $fileName,
        string $deviceCode,
        string $mimeType = 'image/webp',
        ?string $capturedDate = null
    ): array {
        $rootFolderId = trim((string) config('services.google_drive.root_folder_id', ''));
        if ($rootFolderId === '') {
            throw new RuntimeException('GOOGLE_DRIVE_ROOT_FOLDER_ID belum diatur di .env');
        }

        $dateSegment = $capturedDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $capturedDate)
            ? $capturedDate
            : now()->format('Y-m-d');

        $deviceFolderId = $this->findOrCreateFolder($deviceCode, $rootFolderId);
        $dateFolderId = $this->findOrCreateFolder($dateSegment, $deviceFolderId);

        $boundary = 'xoose_boundary_' . bin2hex(random_bytes(8));
        $metadata = json_encode([
            'name' => basename($fileName),
            'parents' => [$dateFolderId],
        ], JSON_UNESCAPED_SLASHES);

        $body = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . "{$metadata}\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . "{$binaryContent}\r\n"
            . "--{$boundary}--";

        $uploadEndpoint = self::UPLOAD_URL . '?uploadType=multipart&fields=id,name,size,mimeType';
        $response = Http::withToken($this->getAccessToken())
            ->retry(2, 500, function (\Exception $exception) {
                if ($exception instanceof \Illuminate\Http\Client\RequestException && $exception->response) {
                    $status = $exception->response->status();
                    return $status === 429 || $status >= 500;
                }
                return true;
            }, throw: false)
            ->timeout(30)
            ->withBody($body, "multipart/related; boundary={$boundary}")
            ->post($uploadEndpoint);

        if ($response->status() === 401) {
            $response = Http::withToken($this->getAccessToken(true))
                ->timeout(30)
                ->withBody($body, "multipart/related; boundary={$boundary}")
                ->post($uploadEndpoint);
        }

        if ($response->failed() || ! $response->json('id')) {
            throw new RuntimeException('Gagal upload screenshot ke Google Drive: ' . $response->body());
        }

        return [
            'provider' => 'gdrive',
            'file_id' => (string) $response->json('id'),
            'name' => (string) ($response->json('name') ?: basename($fileName)),
            'size' => (int) ($response->json('size') ?: strlen($binaryContent)),
            'mime_type' => (string) ($response->json('mimeType') ?: $mimeType),
            'folder_id' => $dateFolderId,
        ];
    }

    /**
     * Download file contents and MIME type from Google Drive by file ID.
     *
     * @return array{content: string, mime_type: string}
     */
    public function downloadFile(string $fileId): array
    {
        $url = self::FILES_URL . "/{$fileId}";
        $response = Http::withToken($this->getAccessToken())
            ->timeout(30)
            ->get($url, ['alt' => 'media']);

        if ($response->status() === 401) {
            $response = Http::withToken($this->getAccessToken(true))
                ->timeout(30)
                ->get($url, ['alt' => 'media']);
        }

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengambil file Google Drive: HTTP ' . $response->status());
        }

        return [
            'content' => $response->body(),
            'mime_type' => $response->header('Content-Type') ?: 'image/webp',
        ];
    }

    /**
     * Delete a file from Google Drive by file ID.
     */
    public function deleteFile(string $fileId): bool
    {
        $url = self::FILES_URL . "/{$fileId}";
        $response = Http::withToken($this->getAccessToken())
            ->timeout(20)
            ->delete($url);

        if ($response->status() === 401) {
            $response = Http::withToken($this->getAccessToken(true))
                ->timeout(20)
                ->delete($url);
        }

        return $response->successful() || $response->status() === 404;
    }
}
