<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Models\AppDevice;
use App\Services\Storage\GoogleDriveStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ScreenshotApiController extends Controller
{
    public function __construct(
        private readonly GoogleDriveStorageService $driveStorage,
    ) {}

    /**
     * POST /api/v1/agent/screenshots
     * Menerima file screenshot biner + metadata dari LoveYou Device Agent,
     * mengunggah file ke Google Drive (server-side OAuth 2.0), dan mencatat metadata ke Supabase hasil_ss.
     */
    public function store(Request $request): JsonResponse
    {
        /** @var AppDevice $device */
        $device = $request->attributes->get('agent_device');

        $uploadedFile = $request->file('screenshot') ?: $request->file('image');
        if (! $uploadedFile || ! $uploadedFile->isValid()) {
            return response()->json([
                'ok' => false,
                'message' => 'File screenshot wajib dikirim pada field multipart "screenshot".',
            ], 422);
        }

        $validated = $request->validate([
            'screenshot' => ['nullable', 'file', 'max:15360', 'mimes:webp,png,jpg,jpeg,bmp,gif'],
            'image' => ['nullable', 'file', 'max:15360', 'mimes:webp,png,jpg,jpeg,bmp,gif'],
            'filename' => ['nullable', 'string', 'max:255'],
            'user_name' => ['nullable', 'string', 'max:120'],
            'resolution' => ['nullable', 'string', 'max:64'],
            'active_window' => ['nullable', 'string', 'max:500'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'device_id' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:64'],
            'browser' => ['nullable', 'string', 'max:64'],
            'rule_id' => ['nullable', 'string', 'max:64'],
            'origin_domain' => ['nullable', 'string', 'max:255'],
            'captured_at' => ['nullable', 'string', 'max:64'],
            'mime_type' => ['nullable', 'string', 'max:100'],
            'image_checksum' => ['nullable', 'string', 'max:128'],
            'process' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->driveStorage->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Google Drive storage belum dikonfigurasi pada server Xoose.',
            ], 503);
        }

        $binaryContent = @file_get_contents($uploadedFile->getRealPath());
        if ($binaryContent === false || $binaryContent === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Konten file screenshot tidak dapat dibaca.',
            ], 422);
        }

        $rawFilename = trim((string) ($validated['filename'] ?? $uploadedFile->getClientOriginalName()));
        $filename = basename(str_replace('\\', '/', $rawFilename)) ?: ('ss_' . now()->format('Ymd_His') . '.webp');

        $mimeType = trim((string) ($validated['mime_type'] ?? ''));
        if ($mimeType === '') {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $mimeType = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'bmp' => 'image/bmp',
                default => $uploadedFile->getMimeType() ?: 'image/webp',
            };
        }

        $userName = trim((string) ($validated['user_name'] ?? 'anonymous')) ?: 'anonymous';
        $deviceCode = trim((string) ($device->device_code ?: ($validated['device_id'] ?? $device->hostname ?: $userName)));
        $capturedDate = null;
        if (! empty($validated['captured_at']) && preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) $validated['captured_at'], $dm)) {
            $capturedDate = $dm[1];
        }

        try {
            $driveResult = $this->driveStorage->uploadScreenshot(
                binaryContent: $binaryContent,
                fileName: $filename,
                deviceCode: $deviceCode,
                mimeType: $mimeType,
                capturedDate: $capturedDate,
            );
        } catch (Throwable $e) {
            Log::error('ScreenshotApiController Google Drive upload failed', [
                'device_id' => $device->id,
                'device_code' => $device->device_code,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal mengunggah screenshot ke Google Drive: ' . $e->getMessage(),
            ], 502);
        }

        $fileId = $driveResult['file_id'];
        $proxyUrl = '/remote/media/gdrive/' . $fileId;
        $storagePath = 'gdrive://' . $fileId;

        $deviceName = trim((string) ($validated['device_name'] ?? $device->hostname ?: $device->device_code ?: 'Unknown'));
        $resolution = trim((string) ($validated['resolution'] ?? 'Unknown')) ?: 'Unknown';
        $activeWindow = trim((string) ($validated['active_window'] ?? ''));
        $fileSizeKb = round(strlen($binaryContent) / 1024.0, 2);
        $source = trim((string) ($validated['source'] ?? 'desktop_mss')) ?: 'desktop_mss';

        $notesParts = [
            "User: {$userName}",
            "[provider=gdrive | gdrive_file_id={$fileId} | device={$device->device_code} | source={$source}]",
        ];
        if ($activeWindow !== '') {
            $notesParts[] = "Window: {$activeWindow}";
        }
        if (! empty($validated['origin_domain'])) {
            $notesParts[] = "Domain: {$validated['origin_domain']}";
        }
        if (! empty($validated['notes'])) {
            $notesParts[] = trim((string) $validated['notes']);
        }

        $supabaseRecord = [
            'filename' => $filename,
            'image_url' => $proxyUrl,
            'storage_path' => $storagePath,
            'device_name' => $deviceName,
            'resolution' => $resolution,
            'active_window' => $activeWindow,
            'file_size_kb' => $fileSizeKb,
            'status' => 'success',
            'notes' => implode(' | ', $notesParts),
            'user_name' => $userName,
            'created_at' => ! empty($validated['captured_at']) ? $validated['captured_at'] : now()->toIso8601String(),
        ];

        $supabaseSaved = false;
        $supaUrl = rtrim((string) config('services.supabase.url', ''), '/');
        $supaKey = (string) (config('services.supabase.service_key') ?: config('services.supabase.key', ''));

        if ($supaUrl !== '' && $supaKey !== '') {
            try {
                $supaResponse = Http::withHeaders([
                    'apikey' => $supaKey,
                    'Authorization' => 'Bearer ' . $supaKey,
                    'Content-Type' => 'application/json',
                    'Prefer' => 'return=representation',
                ])->timeout(15)->post($supaUrl . '/hasil_ss', $supabaseRecord);

                if ($supaResponse->successful()) {
                    $supabaseSaved = true;
                } else {
                    Log::warning('ScreenshotApiController Supabase hasil_ss insert failed', [
                        'status' => $supaResponse->status(),
                        'body' => mb_substr($supaResponse->body(), 0, 500),
                    ]);
                }
            } catch (Throwable $e) {
                Log::warning('ScreenshotApiController Supabase hasil_ss exception: ' . $e->getMessage());
            }
        }

        if (! $supabaseSaved) {
            // Cleanup uploaded Drive file so failed DB inserts never leave unreachable orphaned files
            try {
                $this->driveStorage->deleteFile($fileId);
            } catch (Throwable) {
                // Best effort cleanup
            }

            return response()->json([
                'ok' => false,
                'message' => 'Gagal mencatat metadata screenshot ke database hasil_ss.',
            ], 502);
        }

        $device->update([
            'status' => AppDevice::STATUS_ONLINE,
            'last_ip' => $request->ip(),
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'storage_provider' => 'gdrive',
            'gdrive_file_id' => $fileId,
            'folder_id' => $driveResult['folder_id'],
            'storage_path' => $storagePath,
            'image_url' => $proxyUrl,
            'filename' => $filename,
            'user_name' => $userName,
        ], 201);
    }
}
