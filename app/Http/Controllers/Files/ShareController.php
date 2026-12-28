<?php

namespace App\Http\Controllers\Files;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\FileShareLink;
use App\Models\FileUserPermission;
use App\Models\Folder;
use App\Models\FolderUserPermission;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ShareController extends Controller
{
    /**
     * Get permission assignments for a file or folder.
     */
    public function getPermissions(Request $request): JsonResponse
    {
        $type = $request->query('type'); // 'file' or 'folder'
        $id = (int) $request->query('id');

        if ($type === 'folder') {
            $folder = Folder::findOrFail($id);
            $this->authorize('share', $folder);

            $permissions = FolderUserPermission::with('user:id,name,email')
                ->where('folder_id', $id)
                ->get();
        } else {
            $file = File::findOrFail($id);
            $this->authorize('share', $file);

            $permissions = FileUserPermission::with('user:id,name,email')
                ->where('file_id', $id)
                ->get();
        }

        return response()->json([
            'success' => true,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Grant or update user permissions.
     */
    public function updatePermission(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:file,folder',
            'id' => 'required|integer',
            'user_id' => 'required|exists:users,id',
            'can_view' => 'boolean',
            'can_upload' => 'boolean',
            'can_download' => 'boolean',
            'can_edit' => 'boolean',
            'can_delete' => 'boolean',
            'can_share' => 'boolean',
        ]);

        $type = $request->type;
        $id = (int) $request->id;
        $targetUserId = (int) $request->user_id;

        if ($type === 'folder') {
            $folder = Folder::findOrFail($id);
            $this->authorize('share', $folder);

            $perm = FolderUserPermission::updateOrCreate(
                ['folder_id' => $id, 'user_id' => $targetUserId],
                [
                    'can_view' => $request->boolean('can_view', true),
                    'can_upload' => $request->boolean('can_upload', false),
                    'can_download' => $request->boolean('can_download', true),
                    'can_edit' => $request->boolean('can_edit', false),
                    'can_delete' => $request->boolean('can_delete', false),
                    'can_share' => $request->boolean('can_share', false),
                ]
            );

            AuditLogService::log('folder.permission_updated', 'Folder', $id, [
                'target_user_id' => $targetUserId,
                'permissions' => $perm->toArray(),
            ]);
        } else {
            $file = File::findOrFail($id);
            $this->authorize('share', $file);

            $perm = FileUserPermission::updateOrCreate(
                ['file_id' => $id, 'user_id' => $targetUserId],
                [
                    'can_view' => $request->boolean('can_view', true),
                    'can_download' => $request->boolean('can_download', true),
                    'can_edit' => $request->boolean('can_edit', false),
                    'can_delete' => $request->boolean('can_delete', false),
                    'can_share' => $request->boolean('can_share', false),
                ]
            );

            AuditLogService::log('file.permission_updated', 'File', $id, [
                'target_user_id' => $targetUserId,
                'permissions' => $perm->toArray(),
            ]);

            try {
                $targetUser = User::find($targetUserId);
                if ($targetUser && $targetUser->id !== Auth::id()) {
                    app(\App\Services\WebPushService::class)->notifyUser(
                        $targetUser,
                        'File Shared With You',
                        Auth::user()->name . " shared \"{$file->name}\" with you.",
                        'file_shared',
                        ['file_id' => (string) $file->id, 'folder_uuid' => $file->folder?->uuid]
                    );
                }
            } catch (\Throwable) {}
        }

        return response()->json([
            'success' => true,
            'message' => 'Permissions updated successfully.',
            'permission' => $perm->load('user:id,name,email'),
        ]);
    }

    /**
     * Revoke user permission.
     */
    public function revokePermission(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:file,folder',
            'id' => 'required|integer',
            'user_id' => 'required|exists:users,id',
        ]);

        $type = $request->type;
        $id = (int) $request->id;
        $targetUserId = (int) $request->user_id;

        if ($type === 'folder') {
            $folder = Folder::findOrFail($id);
            $this->authorize('share', $folder);

            FolderUserPermission::where('folder_id', $id)->where('user_id', $targetUserId)->delete();
            AuditLogService::log('folder.permission_revoked', 'Folder', $id, ['target_user_id' => $targetUserId]);
        } else {
            $file = File::findOrFail($id);
            $this->authorize('share', $file);

            FileUserPermission::where('file_id', $id)->where('user_id', $targetUserId)->delete();
            AuditLogService::log('file.permission_revoked', 'File', $id, ['target_user_id' => $targetUserId]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Permission revoked successfully.',
        ]);
    }

    /**
     * Get the public share link configuration for a file.
     * Files are private (restricted) by default.
     */
    public function getShareLink(File $file): JsonResponse
    {
        $this->authorize('share', $file);

        $shareLink = $file->shareLink;

        if (!$shareLink) {
            return response()->json([
                'success' => true,
                'share_link' => [
                    'access_type' => FileShareLink::ACCESS_RESTRICTED,
                    'is_enabled' => false,
                    'is_publicly_active' => false,
                    'is_expired' => false,
                    'allow_download' => true,
                    'has_password' => false,
                    'expires_at' => null,
                    'expires_at_input' => null,
                    'expires_at_human' => null,
                    'public_url' => null,
                    'token' => null,
                    'view_count' => 0,
                    'download_count' => 0,
                    'last_accessed_at' => null,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'share_link' => $shareLink->toSafeArray(),
        ]);
    }

    /**
     * Create or update a file's public sharing settings.
     */
    public function updateShareLink(Request $request, File $file): JsonResponse
    {
        $this->authorize('share', $file);

        $validated = $request->validate([
            'access_type' => 'required|in:restricted,public',
            'allow_download' => 'nullable|boolean',
            'expires_at' => 'nullable|date',
            'password' => 'nullable|string|min:4|max:100',
            'remove_password' => 'nullable|boolean',
        ]);

        $accessType = $validated['access_type'];
        $isPublic = $accessType === FileShareLink::ACCESS_PUBLIC;
        $allowDownload = $request->has('allow_download')
            ? $request->boolean('allow_download')
            : ($file->shareLink?->allow_download ?? true);

        $expiresAt = null;
        if ($request->filled('expires_at')) {
            $parsedExpiry = \Illuminate\Support\Carbon::parse($validated['expires_at']);
            $existingExpiry = $file->shareLink?->expires_at;

            // Reject newly selected past expiry times when enabling public access
            if ($isPublic && $parsedExpiry->isPast() && (!$existingExpiry || !$existingExpiry->equalTo($parsedExpiry))) {
                return response()->json([
                    'success' => false,
                    'message' => 'Expiry date must be in the future.',
                    'errors' => ['expires_at' => ['Expiry date must be in the future.']],
                ], 422);
            }
            $expiresAt = $parsedExpiry;
        }

        $userId = Auth::id();
        $shareLink = $file->shareLink;

        if (!$shareLink) {
            $shareLink = new FileShareLink([
                'file_id' => $file->id,
                'token' => FileShareLink::generateUniqueToken(),
                'created_by' => $userId,
            ]);
        }

        $shareLink->access_type = $accessType;
        $shareLink->is_enabled = $isPublic;
        $shareLink->allow_download = $allowDownload;
        $shareLink->expires_at = $expiresAt;
        $shareLink->updated_by = $userId;

        if ($request->boolean('remove_password')) {
            $shareLink->password_hash = null;
        } elseif ($request->filled('password')) {
            $shareLink->password_hash = Hash::make($validated['password']);
        }

        $shareLink->save();

        AuditLogService::log(
            $isPublic ? 'file.public_share_updated' : 'file.public_share_disabled',
            'File',
            $file->id,
            [
                'access_type' => $shareLink->access_type,
                'is_enabled' => $shareLink->is_enabled,
                'allow_download' => $shareLink->allow_download,
                'has_password' => $shareLink->hasPassword(),
                'expires_at' => $shareLink->expires_at?->toIso8601String(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => $isPublic
                ? 'Public sharing link updated. Anyone with the link can access this file.'
                : 'Access set to Restricted. Public link sharing is disabled.',
            'share_link' => $shareLink->toSafeArray(),
        ]);
    }

    /**
     * Regenerate the unique sharing token (immediately invalidates the previous link).
     */
    public function regenerateShareLink(File $file): JsonResponse
    {
        $this->authorize('share', $file);

        $shareLink = $file->shareLink;
        if (!$shareLink) {
            return response()->json([
                'success' => false,
                'message' => 'No sharing link exists for this file yet.',
            ], 404);
        }

        $shareLink->token = FileShareLink::generateUniqueToken();
        $shareLink->updated_by = Auth::id();
        $shareLink->save();

        AuditLogService::log('file.public_share_regenerated', 'File', $file->id, [
            'share_link_id' => $shareLink->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'New link generated. The previous link no longer works.',
            'share_link' => $shareLink->toSafeArray(),
        ]);
    }

    /**
     * Disable public sharing immediately for a file.
     */
    public function disableShareLink(File $file): JsonResponse
    {
        $this->authorize('share', $file);

        $shareLink = $file->shareLink;
        if ($shareLink) {
            $shareLink->access_type = FileShareLink::ACCESS_RESTRICTED;
            $shareLink->is_enabled = false;
            $shareLink->updated_by = Auth::id();
            $shareLink->save();

            AuditLogService::log('file.public_share_disabled', 'File', $file->id, [
                'share_link_id' => $shareLink->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Public sharing has been disabled. This file is now Restricted.',
            'share_link' => $shareLink ? $shareLink->toSafeArray() : [
                'access_type' => FileShareLink::ACCESS_RESTRICTED,
                'is_enabled' => false,
                'is_publicly_active' => false,
                'allow_download' => true,
                'has_password' => false,
                'expires_at' => null,
                'public_url' => null,
            ],
        ]);
    }
}
