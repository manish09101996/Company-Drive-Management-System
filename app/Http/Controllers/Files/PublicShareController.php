<?php

namespace App\Http\Controllers\Files;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\FileShareLink;
use App\Services\AuditLogService;
use App\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicShareController extends Controller
{
    protected PrivateStorageService $storageService;

    public function __construct(PrivateStorageService $storageService)
    {
        $this->storageService = $storageService;
    }

    /**
     * Render the standalone, mobile-friendly public preview page for a valid share token.
     */
    public function show(Request $request): Response
    {
        /** @var FileShareLink $shareLink */
        $shareLink = $request->attributes->get('public_share_link');
        $file = $shareLink->file;

        // If password protection is enabled and the visitor hasn't unlocked this link yet
        if ($shareLink->hasPassword() && !$this->isUnlocked($request, $shareLink)) {
            return response()->view('shares.password', [
                'token' => $shareLink->token,
                'fileName' => $file->name,
                'fileSize' => $file->formatted_size,
                'iconClass' => $file->icon_class,
                'expiresAtHuman' => $shareLink->expires_at?->format('M d, Y H:i'),
            ]);
        }

        $shareLink->forceFill([
            'view_count' => $shareLink->view_count + 1,
            'last_accessed_at' => now(),
        ])->save();

        AuditLogService::log('file.public_share_viewed', 'File', $file->id, [
            'share_link_id' => $shareLink->id,
        ]);

        $previewType = $this->resolvePreviewType($file);
        $textPreview = null;
        $textTruncated = false;

        if ($previewType === 'text') {
            [$textPreview, $textTruncated] = $this->readSafeTextPreview($file);
        }

        $extension = strtolower($file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION));

        return response()->view('shares.public', [
            'token' => $shareLink->token,
            'fileName' => $file->name,
            'fileSize' => $file->formatted_size,
            'fileSizeBytes' => (int) $file->size_bytes,
            'fileExtension' => strtoupper($extension ?: 'FILE'),
            'fileMime' => $file->effective_mime_type,
            'iconClass' => $file->icon_class,
            'previewType' => $previewType,
            'textPreview' => $textPreview,
            'textTruncated' => $textTruncated,
            'allowDownload' => (bool) $shareLink->allow_download,
            'isPasswordProtected' => $shareLink->hasPassword(),
            'expiresAtHuman' => $shareLink->expires_at?->format('M d, Y H:i'),
            'streamUrl' => route('public.share.stream', ['token' => $shareLink->token]),
            'downloadUrl' => $shareLink->allow_download
                ? route('public.share.download', ['token' => $shareLink->token])
                : null,
        ]);
    }

    /**
     * Unlock a password-protected share link for the current session.
     */
    public function unlock(Request $request): RedirectResponse
    {
        /** @var FileShareLink $shareLink */
        $shareLink = $request->attributes->get('public_share_link');

        if (!$shareLink->hasPassword()) {
            return redirect()->route('public.share.show', ['token' => $shareLink->token]);
        }

        $validated = $request->validate([
            'password' => 'required|string|max:100',
        ]);

        if (!$shareLink->verifyPassword($validated['password'])) {
            AuditLogService::log('file.public_share_unlock_failed', 'File', $shareLink->file_id, [
                'share_link_id' => $shareLink->id,
            ]);

            return back()->withErrors([
                'password' => 'Incorrect passcode. Please try again.',
            ]);
        }

        $request->session()->put(
            $shareLink->getUnlockSessionKey(),
            $shareLink->getUnlockFingerprint()
        );

        return redirect()->route('public.share.show', ['token' => $shareLink->token]);
    }

    /**
     * Stream the shared file inline for browser previews (images, PDF, video, audio, etc.).
     */
    public function stream(Request $request): StreamedResponse|Response
    {
        /** @var FileShareLink $shareLink */
        $shareLink = $request->attributes->get('public_share_link');
        $file = $shareLink->file;

        if ($shareLink->hasPassword() && !$this->isUnlocked($request, $shareLink)) {
            abort(403, 'Password verification is required to preview this file.');
        }

        if ($file->size_bytes === 0) {
            $disk = Storage::disk($file->storage_disk ?: 'private');
            $fullPath = $disk->path($file->storage_path);
            clearstatcache(true, $fullPath);
            if (!file_exists($fullPath) || filesize($fullPath) === 0) {
                abort(404, 'This file is empty and cannot be previewed.');
            }
        }

        $response = $this->storageService->streamFile($file, true);

        // Sandbox active document formats (SVG/HTML) to prevent stored XSS on the application origin
        $ext = strtolower($file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION));
        $mime = strtolower($file->effective_mime_type);
        if (in_array($ext, ['svg', 'html', 'htm', 'xhtml', 'xml']) || str_contains($mime, 'svg') || $mime === 'text/html') {
            $response->headers->set('Content-Security-Policy', 'sandbox; default-src \'none\'; img-src data:; style-src \'unsafe-inline\'');
        }

        return $response;
    }

    /**
     * Download the shared file if download permission is enabled on the link.
     */
    public function download(Request $request): StreamedResponse
    {
        /** @var FileShareLink $shareLink */
        $shareLink = $request->attributes->get('public_share_link');
        $file = $shareLink->file;

        if ($shareLink->hasPassword() && !$this->isUnlocked($request, $shareLink)) {
            abort(403, 'Password verification is required to download this file.');
        }

        if (!$shareLink->allow_download) {
            abort(403, 'Downloads have been disabled for this shared file.');
        }

        $shareLink->forceFill([
            'download_count' => $shareLink->download_count + 1,
            'last_accessed_at' => now(),
        ])->save();

        AuditLogService::log('file.public_share_downloaded', 'File', $file->id, [
            'share_link_id' => $shareLink->id,
            'name' => $file->name,
        ]);

        return $this->storageService->streamFile($file, false);
    }

    /**
     * Check whether the current visitor session has unlocked a password-protected link.
     */
    protected function isUnlocked(Request $request, FileShareLink $shareLink): bool
    {
        $storedFingerprint = $request->session()->get($shareLink->getUnlockSessionKey());
        if (!is_string($storedFingerprint) || $storedFingerprint === '') {
            return false;
        }

        return hash_equals($shareLink->getUnlockFingerprint(), $storedFingerprint);
    }

    /**
     * Determine the safest and best preview mode for a shared file.
     */
    protected function resolvePreviewType(File $file): string
    {
        $disk = Storage::disk($file->storage_disk ?: 'private');
        $fullPath = $disk->path($file->storage_path);
        clearstatcache(true, $fullPath);
        $diskSize = file_exists($fullPath) ? filesize($fullPath) : 0;

        if ($file->size_bytes === 0 && $diskSize === 0) {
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

        if (in_array($ext, ['html', 'htm'])) {
            return 'html';
        }

        if (in_array($ext, ['txt', 'md', 'json', 'log', 'csv', 'xml', 'css', 'js', 'php', 'sql', 'py', 'yml', 'yaml', 'ini', 'env'])) {
            return 'text';
        }

        return 'unsupported';
    }

    /**
     * Read up to 256 KB of a text-based file for safe escaped inline rendering.
     *
     * @return array{0: string, 1: bool}
     */
    protected function readSafeTextPreview(File $file): array
    {
        $disk = Storage::disk($file->storage_disk ?: 'private');
        $path = $file->storage_path;

        if (!$disk->exists($path)) {
            return ['File content could not be found in storage.', false];
        }

        $fullPath = $disk->path($path);
        $maxBytes = 256 * 1024;
        $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;
        $truncated = $fileSize > $maxBytes;

        $handle = fopen($fullPath, 'rb');
        if (!$handle) {
            return ['Unable to read file content.', false];
        }

        $content = fread($handle, $maxBytes);
        fclose($handle);

        $content = mb_convert_encoding($content ?: '', 'UTF-8', 'UTF-8');

        return [$content, $truncated];
    }
}
