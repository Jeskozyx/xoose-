<?php

namespace App\Http\Controllers;

use App\Services\SupabaseResourceService;
use Illuminate\Http\Request;

class SupabaseResourceController extends Controller
{
    public function __construct(protected SupabaseResourceService $resourceService) {}

    /**
     * Get real-time Supabase resource usage stats.
     */
    public function stats()
    {
        $stats = $this->resourceService->getStats();

        return response()->json([
            'success' => true,
            'data'    => $stats,
        ]);
    }

    /**
     * Handle cleanup requests for Supabase database rows and storage files.
     */
    public function cleanup(Request $request)
    {
        $request->validate([
            'action'    => 'required|in:screenshots,users,all,user',
            'user_name' => 'nullable|string|max:100',
        ]);

        $action = $request->input('action');
        $userName = $request->input('user_name');

        $message = '';
        $hasDeleted = true;

        switch ($action) {
            case 'screenshots':
                $res = $this->resourceService->deleteScreenshots();
                $drivePart = !empty($res['gdrive_files']) ? " dan {$res['gdrive_files']} file Google Drive" : '';
                $message = "Pembersihan selesai: {$res['db_records']} baris database, {$res['storage_files']} file storage Supabase{$drivePart} berhasil dibersihkan.";
                break;

            case 'users':
                $deleted = $this->resourceService->deleteUsers();
                $message = "Pembersihan selesai: {$deleted} data profil pengguna berhasil dibersihkan.";
                break;

            case 'user':
                if (empty($userName)) {
                    return back()->with('error', 'Nama pengguna yang ingin dihapus wajib dipilih.');
                }
                $ssRes = $this->resourceService->deleteScreenshots($userName);
                $uDeleted = $this->resourceService->deleteUsers($userName);
                $drivePart = !empty($ssRes['gdrive_files']) ? ", {$ssRes['gdrive_files']} file Google Drive" : '';
                $message = "Pembersihan selesai: Data user '{$userName}' berhasil dibersihkan ({$ssRes['db_records']} screenshot, {$ssRes['storage_files']} storage file{$drivePart}, {$uDeleted} user profile).";
                break;

            case 'all':
            default:
                $result = $this->resourceService->cleanAll();
                $message = "Reset Cloud Selesai! Berhasil membersihkan {$result['screenshots']} screenshot, {$result['storage_files']} file storage, dan {$result['users']} pengguna.";
                break;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Delete one specific screenshot record along with its Google Drive or Supabase binary.
     */
    public function destroyScreenshot(Request $request, int $id)
    {
        $result = $this->resourceService->deleteSingleScreenshot($id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $result['deleted'],
                'gdrive_deleted' => $result['gdrive_deleted'],
                'storage_deleted' => $result['storage_deleted'],
                'message' => $result['deleted']
                    ? 'Screenshot berhasil dihapus.'
                    : 'Gagal menghapus screenshot dari cloud.',
            ], $result['deleted'] ? 200 : 502);
        }

        return back()->with($result['deleted'] ? 'success' : 'error', $result['deleted'] ? 'Screenshot berhasil dihapus.' : 'Gagal menghapus screenshot.');
    }
}
