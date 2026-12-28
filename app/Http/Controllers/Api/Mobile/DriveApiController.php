<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeletedItem;
use App\Models\File;
use App\Models\FileShareLink;
use App\Models\FileVersion;
use App\Models\Folder;
use App\Models\MobileNotification;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PermissionService;
use App\Services\PrivateStorageService;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriveApiController extends Controller
{
    public function __construct(
        protected PrivateStorageService $storageService,
        protected PermissionService $permissionService,
        protected PushNotificationService $pushService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            $totalFiles = File::count();
            $totalFolders = Folder::count();
            $totalUsers = User::where('status', 'active')->count();
            $recentFiles = File::with(['uploader', 'folder', 'shareLink'])
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        } else {
            $allowedFolderIds = $this->getAccessibleFolderIds($user);
            $totalFolders = count($allowedFolderIds);
            $totalFiles = File::whereIn('folder_id', $allowedFolderIds)->count();
            $totalUsers = null;
            $recentFiles = File::with(['uploader', 'folder', 'shareLink'])
                ->whereIn('folder_id', $allowedFolderIds)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        $unreadCount = MobileNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $storage = $this->storageService->getStorageStats();

        return response()->json([
            'success' => true,
            'stats' => [
                'total_files' => $totalFiles,
                'total_folders' => $totalFolders,
                'total_users' => $totalUsers,
                'unread_notifications' => $unreadCount,
                'storage' => [
                    'used_formatted' => $storage['used_formatted'],
                    'quota_formatted' => $storage['quota_formatted'],
                    'used_percentage' => $storage['used_percentage'],
                ],
            ],
            'recent_files' => $recentFiles->map(fn (File $f) => $this->formatFile($f, $user))->values(),
        ]);
    }

    public function browse(Request $request): JsonResponse
    {
        $user = $request->user();
        $uuid = $request->query('folder_uuid');
        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');
        $sort = in_array($request->query('sort'), ['name', 'created_at', 'size_bytes'], true)
            ? $request->query('sort')
            : 'name';
        $order = strtolower((string) $request->query('order', 'asc')) === 'desc' ? 'desc' : 'asc';

        $currentFolder = null;
        $breadcrumbs = [];

        if ($uuid) {
            $currentFolder = Folder::where('uuid', $uuid)->firstOrFail();
            if (!$this->permissionService->canAccessFolder($user, $currentFolder, 'view')) {
                return response()->json(['success' => false, 'message' => 'Unauthorized to access this folder.'], 403);
            }
            $breadcrumbs = $currentFolder->getBreadcrumbs();
        } elseif (!$user->isSuperAdmin() && !$user->hasPermission('files.view')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to view files.'], 403);
        }

        if ($search !== '') {
            if ($currentFolder) {
                $allowedIds = array_merge([$currentFolder->id], $currentFolder->getAllDescendantIds());
                $foldersQuery = Folder::whereIn('parent_id', $allowedIds)->where('name', 'like', "%{$search}%");
                $filesQuery = File::whereIn('folder_id', $allowedIds)->where('name', 'like', "%{$search}%");
            } elseif ($user->isSuperAdmin()) {
                $foldersQuery = Folder::where('name', 'like', "%{$search}%");
                $filesQuery = File::where('name', 'like', "%{$search}%");
            } else {
                $allowedIds = $this->getAccessibleFolderIds($user);
                $sharedIds = \App\Models\FileUserPermission::where('user_id', $user->id)
                    ->where('can_view', true)
                    ->pluck('file_id')
                    ->all();
                $foldersQuery = Folder::whereIn('id', $allowedIds)->where('name', 'like', "%{$search}%");
                $filesQuery = File::where(function ($q) use ($allowedIds, $sharedIds) {
                    $q->whereIn('folder_id', $allowedIds);
                    if (!empty($sharedIds)) {
                        $q->orWhereIn('id', $sharedIds);
                    }
                })->where('name', 'like', "%{$search}%");
            }
        } elseif ($currentFolder) {
            $foldersQuery = Folder::where('parent_id', $currentFolder->id);
            $filesQuery = File::where('folder_id', $currentFolder->id);
        } elseif ($user->isSuperAdmin()) {
            $foldersQuery = Folder::whereNull('parent_id');
            $filesQuery = File::whereNull('folder_id');
        } else {
            $foldersQuery = Folder::whereNull('parent_id')->where('assigned_user_id', $user->id);
            $sharedIds = \App\Models\FileUserPermission::where('user_id', $user->id)
                ->where('can_view', true)
                ->pluck('file_id')
                ->all();
            $filesQuery = empty($sharedIds) ? File::whereRaw('1 = 0') : File::whereIn('id', $sharedIds);
        }

        if ($type !== '') {
            $extMap = [
                'images' => ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'],
                'documents' => ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'],
                'archives' => ['zip', 'rar', 'tar', 'gz', '7z'],
                'media' => ['mp4', 'mov', 'mp3', 'wav', 'avi', 'webm'],
            ];
            if (isset($extMap[$type])) {
                $filesQuery->whereIn('extension', $extMap[$type]);
            }
        }

        if ($sort === 'size_bytes') {
            $foldersQuery->orderBy('name', 'asc');
            $filesQuery->orderBy('size_bytes', $order);
        } else {
            $foldersQuery->orderBy($sort, $order);
            $filesQuery->orderBy($sort, $order);
        }

        $folders = $foldersQuery->withCount(['children', 'files'])->with('assignedUser:id,name,email')->get()
            ->filter(fn (Folder $f) => $this->permissionService->canAccessFolder($user, $f, 'view'))
            ->values();

        $files = $filesQuery->with(['uploader:id,name', 'folder:id,uuid,name', 'shareLink'])->get()
            ->filter(fn (File $f) => $this->permissionService->canAccessFile($user, $f, 'view'))
            ->values();

        return response()->json([
            'success' => true,
            'current_folder' => $currentFolder ? $this->formatFolder($currentFolder, $user) : null,
            'can_upload' => $this->permissionService->canAccessFolder($user, $currentFolder, 'upload'),
            'can_create_folder' => $this->permissionService->canAccessFolder($user, $currentFolder, 'upload'),
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders->map(fn (Folder $f) => $this->formatFolder($f, $user))->values(),
            'files' => $files->map(fn (File $f) => $this->formatFile($f, $user))->values(),
        ]);
    }

    public function createFolder(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_uuid' => 'nullable|string',
            'color' => 'nullable|string|max:20',
        ]);

        $parentFolder = null;
        if (!empty($validated['parent_uuid'])) {
            $parentFolder = Folder::where('uuid', $validated['parent_uuid'])->firstOrFail();
        }

        if (!$this->permissionService->canAccessFolder($user, $parentFolder, 'upload')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to create a folder here.'], 403);
        }

        $folder = Folder::create([
            'uuid' => (string) Str::uuid(),
            'name' => trim($validated['name']),
            'parent_id' => $parentFolder?->id,
            'department_id' => $parentFolder?->department_id,
            'created_by' => $user->id,
            'assigned_user_id' => $parentFolder?->getEffectiveAssignedUserId(),
            'color' => $validated['color'] ?? '#2563eb',
        ]);

        AuditLogService::log('folder.created', 'Folder', $folder->id, [
            'name' => $folder->name,
            'source' => 'mobile',
        ], $user);

        return response()->json([
            'success' => true,
            'folder' => $this->formatFolder($folder, $user),
        ], 201);
    }

    public function renameFolder(Request $request, Folder $folder): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFolder($user, $folder, 'edit') || ($folder->parent_id === null && !$user->isSuperAdmin())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to rename this folder.'], 403);
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $folder->update(['name' => trim($validated['name'])]);

        AuditLogService::log('folder.renamed', 'Folder', $folder->id, ['name' => $folder->name, 'source' => 'mobile'], $user);

        return response()->json(['success' => true, 'folder' => $this->formatFolder($folder, $user)]);
    }

    public function deleteFolder(Request $request, Folder $folder): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFolder($user, $folder, 'delete') || ($folder->parent_id === null && !$user->isSuperAdmin())) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete this folder.'], 403);
        }

        DeletedItem::create([
            'item_type' => 'folder',
            'item_id' => $folder->id,
            'original_parent_id' => $folder->parent_id,
            'original_name' => $folder->name,
            'size_bytes' => $folder->calculateTotalSize(),
            'deleted_by' => $user->id,
            'deleted_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $descIds = $folder->getAllDescendantIds();
        $allIds = array_merge([$folder->id], $descIds);
        File::whereIn('folder_id', $allIds)->delete();
        Folder::whereIn('id', $descIds)->delete();
        $folder->delete();

        AuditLogService::log('folder.deleted_to_recycle_bin', 'Folder', $folder->id, ['name' => $folder->name, 'source' => 'mobile'], $user);

        return response()->json(['success' => true, 'message' => 'Folder moved to Recycle Bin.']);
    }

    public function uploadFile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'file' => 'required|file|max:524288',
            'folder_uuid' => 'nullable|string',
        ]);

        $folder = null;
        if (!empty($validated['folder_uuid'])) {
            $folder = Folder::where('uuid', $validated['folder_uuid'])->firstOrFail();
        }

        if (!$this->permissionService->canAccessFolder($user, $folder, 'upload')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to upload to this folder.'], 403);
        }

        $stored = $this->storageService->storeUploadedFile($request->file('file'), 'files');

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'name' => $stored['name'],
            'folder_id' => $folder?->id,
            'department_id' => $folder?->department_id,
            'storage_disk' => $stored['storage_disk'],
            'storage_path' => $stored['storage_path'],
            'mime_type' => $stored['mime_type'],
            'extension' => $stored['extension'],
            'size_bytes' => $stored['size_bytes'],
            'checksum_sha256' => $stored['checksum_sha256'],
            'uploaded_by' => $user->id,
        ]);

        FileVersion::create([
            'file_id' => $file->id,
            'version_number' => 1,
            'storage_disk' => $stored['storage_disk'],
            'storage_path' => $stored['storage_path'],
            'size_bytes' => $stored['size_bytes'],
            'checksum_sha256' => $stored['checksum_sha256'],
            'uploaded_by' => $user->id,
            'change_summary' => 'Uploaded from mobile app',
        ]);

        AuditLogService::log('file.uploaded', 'File', $file->id, [
            'name' => $file->name,
            'size_bytes' => $file->size_bytes,
            'source' => 'mobile',
        ], $user);

        if (!$user->isSuperAdmin()) {
            $this->pushService->notifyAdmins(
                'New File Uploaded',
                "{$user->name} uploaded {$file->name}" . ($folder ? " to {$folder->name}" : ''),
                'file_uploaded',
                ['file_id' => (string) $file->id, 'folder_uuid' => $folder?->uuid]
            );
        }

        return response()->json([
            'success' => true,
            'file' => $this->formatFile($file->load(['uploader', 'folder', 'shareLink']), $user),
        ], 201);
    }

    public function showFile(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'view')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to access this file.'], 403);
        }

        $file->loadMissing(['uploader', 'folder', 'shareLink']);

        return response()->json([
            'success' => true,
            'file' => $this->formatFile($file, $user, true),
        ]);
    }

    public function previewFile(Request $request, File $file): StreamedResponse
    {
        $this->authorizeSignedOrBearer($request, $file, 'view');
        return $this->storageService->streamFile($file, true);
    }

    public function downloadFile(Request $request, File $file): StreamedResponse
    {
        $this->authorizeSignedOrBearer($request, $file, 'download');
        return $this->storageService->streamFile($file, false);
    }

    public function renameFile(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'edit')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to rename this file.'], 403);
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $newName = trim($validated['name']);
        if (!pathinfo($newName, PATHINFO_EXTENSION) && $file->extension) {
            $newName .= '.' . $file->extension;
        }
        $file->update([
            'name' => $newName,
            'extension' => strtolower(pathinfo($newName, PATHINFO_EXTENSION)),
        ]);

        AuditLogService::log('file.renamed', 'File', $file->id, ['new_name' => $newName, 'source' => 'mobile'], $user);

        return response()->json(['success' => true, 'file' => $this->formatFile($file, $user)]);
    }

    public function deleteFile(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'delete')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete this file.'], 403);
        }

        DeletedItem::create([
            'item_type' => 'file',
            'item_id' => $file->id,
            'original_parent_id' => $file->folder_id,
            'original_name' => $file->name,
            'size_bytes' => $file->size_bytes,
            'deleted_by' => $user->id,
            'deleted_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $file->delete();
        AuditLogService::log('file.deleted_to_recycle_bin', 'File', $file->id, ['name' => $file->name, 'source' => 'mobile'], $user);

        return response()->json(['success' => true, 'message' => 'File moved to Recycle Bin.']);
    }

    public function getShareLink(Request $request, File $file): JsonResponse
    {
        if (!$this->permissionService->canAccessFile($request->user(), $file, 'share')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to manage sharing.'], 403);
        }

        $link = $file->shareLink;
        return response()->json([
            'success' => true,
            'share_link' => $link ? $link->toSafeArray() : [
                'access_type' => FileShareLink::ACCESS_RESTRICTED,
                'is_enabled' => false,
                'is_publicly_active' => false,
                'is_expired' => false,
                'allow_download' => true,
                'has_password' => false,
                'expires_at' => null,
                'expires_at_input' => null,
                'public_url' => null,
                'token' => null,
                'view_count' => 0,
                'download_count' => 0,
            ],
        ]);
    }

    public function updateShareLink(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'share')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to manage sharing.'], 403);
        }

        $validated = $request->validate([
            'access_type' => 'required|in:restricted,public',
            'allow_download' => 'nullable|boolean',
            'expires_at' => 'nullable|date',
            'password' => 'nullable|string|min:4|max:100',
            'remove_password' => 'nullable|boolean',
        ]);

        $isPublic = $validated['access_type'] === FileShareLink::ACCESS_PUBLIC;
        $expiresAt = null;
        if ($request->filled('expires_at')) {
            $parsed = \Illuminate\Support\Carbon::parse($validated['expires_at']);
            if ($isPublic && $parsed->isPast()) {
                return response()->json(['success' => false, 'message' => 'Expiry date must be in the future.'], 422);
            }
            $expiresAt = $parsed;
        }

        $link = $file->shareLink ?: new FileShareLink([
            'file_id' => $file->id,
            'token' => FileShareLink::generateUniqueToken(),
            'created_by' => $user->id,
        ]);

        $link->access_type = $validated['access_type'];
        $link->is_enabled = $isPublic;
        $link->allow_download = $request->has('allow_download') ? $request->boolean('allow_download') : ($link->allow_download ?? true);
        $link->expires_at = $expiresAt;
        $link->updated_by = $user->id;

        if ($request->boolean('remove_password')) {
            $link->password_hash = null;
        } elseif ($request->filled('password')) {
            $link->password_hash = Hash::make($validated['password']);
        }
        $link->save();

        AuditLogService::log($isPublic ? 'file.public_share_updated' : 'file.public_share_disabled', 'File', $file->id, [
            'access_type' => $link->access_type,
            'allow_download' => $link->allow_download,
            'has_password' => $link->hasPassword(),
            'source' => 'mobile',
        ], $user);

        return response()->json([
            'success' => true,
            'share_link' => $link->toSafeArray(),
        ]);
    }

    public function regenerateShareLink(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'share')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $link = $file->shareLink;
        if (!$link) {
            return response()->json(['success' => false, 'message' => 'No sharing link exists yet.'], 404);
        }

        $link->token = FileShareLink::generateUniqueToken();
        $link->updated_by = $user->id;
        $link->save();

        AuditLogService::log('file.public_share_regenerated', 'File', $file->id, ['source' => 'mobile'], $user);

        return response()->json(['success' => true, 'share_link' => $link->toSafeArray()]);
    }

    public function disableShareLink(Request $request, File $file): JsonResponse
    {
        $user = $request->user();
        if (!$this->permissionService->canAccessFile($user, $file, 'share')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $link = $file->shareLink;
        if ($link) {
            $link->update([
                'access_type' => FileShareLink::ACCESS_RESTRICTED,
                'is_enabled' => false,
                'updated_by' => $user->id,
            ]);
            AuditLogService::log('file.public_share_disabled', 'File', $file->id, ['source' => 'mobile'], $user);
        }

        return response()->json([
            'success' => true,
            'share_link' => $link ? $link->toSafeArray() : ['access_type' => 'restricted', 'is_enabled' => false, 'is_publicly_active' => false],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = MobileNotification::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'notifications' => $items->map(fn (MobileNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'type' => $n->type,
                'data' => $n->data,
                'is_read' => $n->read_at !== null,
                'created_at' => $n->created_at?->diffForHumans(),
            ]),
        ]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        MobileNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function adminUsers(Request $request): JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Forbidden. Super Admin access required.'], 403);
        }

        $users = User::with(['roles:id,name,slug', 'department:id,name'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'status', 'department_id', 'created_at']);

        return response()->json([
            'success' => true,
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'status' => $u->status,
                'department' => $u->department?->name,
                'roles' => $u->roles->pluck('name')->values()->all(),
            ]),
        ]);
    }

    public function adminAuditLogs(Request $request): JsonResponse
    {
        if (!$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Forbidden. Super Admin access required.'], 403);
        }

        $logs = AuditLog::with('user:id,name,email')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'logs' => $logs->map(fn (AuditLog $l) => [
                'id' => $l->id,
                'action' => $l->action,
                'resource_type' => $l->resource_type,
                'resource_id' => $l->resource_id,
                'user_name' => $l->user?->name ?? 'Guest / Public',
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at?->format('M d, Y H:i'),
            ]),
        ]);
    }

    protected function authorizeSignedOrBearer(Request $request, File $file, string $action): void
    {
        if ($request->hasValidSignature()) {
            return;
        }

        $plainToken = $request->bearerToken();
        if ($plainToken) {
            $tokenRecord = \App\Models\MobileAccessToken::findActive($plainToken);
            if ($tokenRecord && $this->permissionService->canAccessFile($tokenRecord->user, $file, $action)) {
                return;
            }
        }

        abort(403, 'Unauthorized file access.');
    }

    protected function getAccessibleFolderIds(User $user): array
    {
        $assignedIds = Folder::where('assigned_user_id', $user->id)->pluck('id')->all();
        $all = [];
        foreach ($assignedIds as $id) {
            $f = Folder::find($id);
            if ($f) {
                $all = array_merge($all, [$id], $f->getAllDescendantIds());
            }
        }
        return array_values(array_unique($all));
    }

    protected function formatFolder(Folder $folder, User $user): array
    {
        return [
            'id' => $folder->id,
            'uuid' => $folder->uuid,
            'name' => $folder->name,
            'color' => $folder->color,
            'children_count' => $folder->children_count ?? null,
            'files_count' => $folder->files_count ?? null,
            'assigned_user' => $folder->assignedUser?->name,
            'assigned_user_email' => $folder->assignedUser?->email,
            'can_edit' => $this->permissionService->canAccessFolder($user, $folder, 'edit') && ($folder->parent_id !== null || $user->isSuperAdmin()),
            'can_delete' => $this->permissionService->canAccessFolder($user, $folder, 'delete') && ($folder->parent_id !== null || $user->isSuperAdmin()),
            'updated_at' => $folder->updated_at?->format('M d, Y H:i'),
        ];
    }

    protected function formatFile(File $file, User $user, bool $withSignedUrls = false): array
    {
        $shareLink = $file->shareLink;
        $isPublic = $shareLink !== null && $shareLink->isPubliclyActive();

        $data = [
            'id' => $file->id,
            'uuid' => $file->uuid,
            'name' => $file->name,
            'extension' => strtoupper($file->extension ?: pathinfo($file->name, PATHINFO_EXTENSION) ?: 'FILE'),
            'mime_type' => $file->effective_mime_type,
            'size_bytes' => (int) $file->size_bytes,
            'formatted_size' => $file->formatted_size,
            'is_previewable' => $file->isPreviewable(),
            'uploader_name' => $file->uploader?->name ?? 'System',
            'folder_uuid' => $file->folder?->uuid,
            'folder_name' => $file->folder?->name,
            'created_at' => $file->created_at?->format('M d, Y H:i'),
            'can_download' => $this->permissionService->canAccessFile($user, $file, 'download'),
            'can_edit' => $this->permissionService->canAccessFile($user, $file, 'edit'),
            'can_delete' => $this->permissionService->canAccessFile($user, $file, 'delete'),
            'can_share' => $this->permissionService->canAccessFile($user, $file, 'share'),
            'is_public_shared' => $isPublic,
            'public_share_url' => $isPublic ? $shareLink->public_url : null,
            'has_share_password' => $isPublic && $shareLink->hasPassword(),
        ];

        if ($withSignedUrls) {
            $data['preview_url'] = URL::temporarySignedRoute('api.mobile.files.preview', now()->addMinutes(15), ['file' => $file->id]);
            $data['download_url'] = URL::temporarySignedRoute('api.mobile.files.download', now()->addMinutes(15), ['file' => $file->id]);
        }

        return $data;
    }
}
