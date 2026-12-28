<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\FileShareLink;
use App\Services\AuditLogService;
use App\Services\PrivateStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicShareApiController extends Controller
{
    public function __construct(protected PrivateStorageService $storageService) {}

    public function show(Request $request, string $token): JsonResponse
    {
        $link = $this->resolveValidLink($token);
        if ($link instanceof JsonResponse) {
            return $link;
        }

        $file = $link->file;
        $needsPassword = $link->hasPassword() && !$this->hasValidUnlockHeader($request, $link);

        $ext = strtolower($file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION));
        $previewType = $this->resolvePreviewType($file);

        $payload = [
            'success' => true,
            'file_name' => $file->name,
            'extension' => strtoupper($ext ?: 'FILE'),
            'mime_type' => $file->effective_mime_type,
            'formatted_size' => $file->formatted_size,
            'size_bytes' => (int) $file->size_bytes,
            'password_required' => $needsPassword,
            'allow_download' => (bool) $link->allow_download,
            'expires_at' => $link->expires_at?->toIso8601String(),
            'expires_at_human' => $link->expires_at?->format('M d, Y H:i'),
            'preview_type' => $previewType,
        ];

        if (!$needsPassword) {
            $link->forceFill([
                'view_count' => $link->view_count + 1,
                'last_accessed_at' => now(),
            ])->save();

            AuditLogService::log('file.public_share_viewed', 'File', $file->id, [
                'share_link_id' => $link->id,
                'source' => 'mobile',
            ]);

            $params = ['token' => $link->token];
            if ($link->hasPassword()) {
                $params['proof'] = $this->makeUnlockProof($link);
            }

            $payload['stream_url'] = URL::temporarySignedRoute('api.mobile.public.stream', now()->addMinutes(20), $params);
            $payload['download_url'] = $link->allow_download
                ? URL::temporarySignedRoute('api.mobile.public.download', now()->addMinutes(20), $params)
                : null;
        }

        return response()->json($payload);
    }

    public function unlock(Request $request, string $token): JsonResponse
    {
        $link = $this->resolveValidLink($token);
        if ($link instanceof JsonResponse) {
            return $link;
        }

        $validated = $request->validate([
            'password' => 'required|string|max:100',
        ]);

        if (!$link->verifyPassword($validated['password'])) {
            AuditLogService::log('file.public_share_unlock_failed', 'File', $link->file_id, ['source' => 'mobile']);
            return response()->json([
                'success' => false,
                'message' => 'Incorrect passcode. Please try again.',
            ], 403);
        }

        $proof = $this->makeUnlockProof($link);
        $params = ['token' => $link->token, 'proof' => $proof];

        return response()->json([
            'success' => true,
            'unlock_proof' => $proof,
            'stream_url' => URL::temporarySignedRoute('api.mobile.public.stream', now()->addMinutes(20), $params),
            'download_url' => $link->allow_download
                ? URL::temporarySignedRoute('api.mobile.public.download', now()->addMinutes(20), $params)
                : null,
        ]);
    }

    public function stream(Request $request, string $token): StreamedResponse|JsonResponse
    {
        $link = $this->resolveValidLink($token);
        if ($link instanceof JsonResponse) {
            return $link;
        }

        if ($link->hasPassword() && !$this->hasValidUnlockHeader($request, $link) && !$request->hasValidSignature()) {
            return response()->json(['success' => false, 'message' => 'Password required.'], 403);
        }

        $response = $this->storageService->streamFile($link->file, true);
        $ext = strtolower($link->file->extension ?: pathinfo($link->file->name, PATHINFO_EXTENSION));
        if (in_array($ext, ['svg', 'html', 'htm', 'xhtml', 'xml'], true)) {
            $response->headers->set('Content-Security-Policy', "sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'");
        }
        return $response;
    }

    public function download(Request $request, string $token): StreamedResponse|JsonResponse
    {
        $link = $this->resolveValidLink($token);
        if ($link instanceof JsonResponse) {
            return $link;
        }

        if ($link->hasPassword() && !$this->hasValidUnlockHeader($request, $link) && !$request->hasValidSignature()) {
            return response()->json(['success' => false, 'message' => 'Password required.'], 403);
        }

        if (!$link->allow_download) {
            return response()->json(['success' => false, 'message' => 'Downloads are disabled for this link.'], 403);
        }

        $link->forceFill([
            'download_count' => $link->download_count + 1,
            'last_accessed_at' => now(),
        ])->save();

        AuditLogService::log('file.public_share_downloaded', 'File', $link->file_id, ['source' => 'mobile']);

        return $this->storageService->streamFile($link->file, false);
    }

    protected function resolveValidLink(string $token): FileShareLink|JsonResponse
    {
        if (!preg_match('/^[a-zA-Z0-9]{32,64}$/', $token)) {
            return response()->json(['success' => false, 'message' => 'Invalid share link.'], 404);
        }

        $link = FileShareLink::with('file')->where('token', $token)->first();
        if (!$link || !$link->file || $link->file->trashed()) {
            return response()->json(['success' => false, 'message' => 'This shared link is unavailable or was removed.'], 404);
        }
        if ($link->access_type !== FileShareLink::ACCESS_PUBLIC || !$link->is_enabled) {
            return response()->json(['success' => false, 'message' => 'Public sharing has been disabled for this file.'], 403);
        }
        if ($link->isExpired()) {
            return response()->json(['success' => false, 'message' => 'This shared link has expired.'], 410);
        }

        return $link;
    }

    protected function makeUnlockProof(FileShareLink $link): string
    {
        return hash_hmac('sha256', $link->token . '|' . ($link->password_hash ?? ''), (string) config('app.key'));
    }

    protected function hasValidUnlockHeader(Request $request, FileShareLink $link): bool
    {
        $proof = (string) ($request->header('X-Share-Unlock') ?: $request->query('proof', ''));
        return $proof !== '' && hash_equals($this->makeUnlockProof($link), $proof);
    }

    protected function resolvePreviewType(File $file): string
    {
        $disk = Storage::disk($file->storage_disk ?: 'private');
        $fullPath = $disk->path($file->storage_path);
        clearstatcache(true, $fullPath);
        if ($file->size_bytes === 0 && (!file_exists($fullPath) || filesize($fullPath) === 0)) {
            return 'empty';
        }

        $ext = strtolower($file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION));
        $mime = strtolower($file->effective_mime_type);
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp']) || str_starts_with($mime, 'image/')) {
            return 'image';
        }
        if ($ext === 'pdf' || $mime === 'application/pdf') {
            return 'pdf';
        }
        if (in_array($ext, ['mp4', 'webm', 'mov', 'ogg']) || str_starts_with($mime, 'video/')) {
            return 'video';
        }
        if (in_array($ext, ['mp3', 'wav', 'm4a', 'flac', 'aac']) || str_starts_with($mime, 'audio/')) {
            return 'audio';
        }
        if (in_array($ext, ['txt', 'md', 'json', 'log', 'csv', 'xml'])) {
            return 'text';
        }
        return 'unsupported';
    }
}
