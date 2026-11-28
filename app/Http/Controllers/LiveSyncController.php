<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\LiveSyncRevisionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LiveSyncController extends Controller
{
    private const CACHE_CONTROL = 'no-store, no-cache, must-revalidate';

    public function __construct(
        private readonly LiveSyncRevisionService $revisionService,
    ) {}

    /**
     * GET /api/live-sync/revision
     * Fast non-blocking revision endpoint for Dashboard and App Builder pages.
     */
    public function revision(Request $request): JsonResponse
    {
        return $this->handleRevisionRequest(
            $request,
            fn (string $channel, array $params): array => $this->revisionService->computePublic(
                channel: $channel,
                params: $params,
                user: $request->user(),
            ),
        );
    }

    /**
     * GET /remote/live-sync/revision
     * Fast non-blocking revision endpoint for authenticated Remote Service Manager pages.
     */
    public function remoteRevision(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->handleRevisionRequest(
            $request,
            fn (string $channel, array $params): array => $this->revisionService->computeRemote(
                channel: $channel,
                user: $user,
                params: $params,
            ),
        );
    }

    /**
     * @param  callable(string, array<string, mixed>): array{channel: string, revision: string, meta: array<string, mixed>}  $resolver
     */
    private function handleRevisionRequest(Request $request, callable $resolver): JsonResponse
    {
        $rawChannel = $request->query('channel');
        if (! is_string($rawChannel) || trim($rawChannel) === '') {
            return $this->jsonResponse([
                'message' => 'Parameter channel wajib diisi.',
                'errors' => [
                    'channel' => ['Parameter channel wajib diisi.'],
                ],
            ], 422);
        }

        $channel = trim($rawChannel);
        $params = $request->query();
        $since = $request->query('since');

        try {
            $result = $resolver($channel, $params);
        } catch (ValidationException $e) {
            return $this->jsonResponse([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (AuthorizationException $e) {
            return $this->jsonResponse([
                'message' => $e->getMessage() ?: 'Anda tidak memiliki izin mengakses channel ini.',
            ], 403);
        } catch (ModelNotFoundException) {
            return $this->jsonResponse([
                'message' => 'Data sumber untuk channel live sync tidak ditemukan.',
            ], 404);
        }

        $revision = $result['revision'];
        $changed = ! (is_string($since) && $since !== '' && hash_equals($revision, $since));
        $meta = $result['meta'];

        return $this->jsonResponse([
            'channel' => $result['channel'],
            'revision' => $revision,
            'changed' => $changed,
            'server_time' => now()->toIso8601String(),
            'meta' => $meta === [] ? (object) [] : $meta,
        ], 200);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function jsonResponse(array $payload, int $status): JsonResponse
    {
        return response()
            ->json($payload, $status)
            ->header('Cache-Control', self::CACHE_CONTROL);
    }
}
