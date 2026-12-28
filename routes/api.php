<?php

use App\Http\Controllers\Api\Mobile\AuthApiController;
use App\Http\Controllers\Api\Mobile\DriveApiController;
use App\Http\Controllers\Api\Mobile\PublicShareApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile/v1')->name('api.mobile.')->group(function () {
    // Public health check
    Route::get('/health', fn () => response()->json([
        'success' => true,
        'app' => config('app.name', 'Arkle Homes Drive'),
        'api_version' => '1.0',
        'timestamp' => now()->toIso8601String(),
    ]))->name('health');

    // Authentication (no Bearer token required)
    Route::post('/auth/login', [AuthApiController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('auth.login');

    // Public shared file preview & download (no login required)
    Route::prefix('public/share')->name('public.')->group(function () {
        Route::get('/{token}', [PublicShareApiController::class, 'show'])->name('show');
        Route::post('/{token}/unlock', [PublicShareApiController::class, 'unlock'])
            ->middleware('throttle:10,1')
            ->name('unlock');
        Route::get('/{token}/stream', [PublicShareApiController::class, 'stream'])->name('stream');
        Route::get('/{token}/download', [PublicShareApiController::class, 'download'])->name('download');
    });

    // Signed URL or Bearer token file streaming (supports native <video>/<img>/PDF viewers)
    Route::get('/files/{file}/preview', [DriveApiController::class, 'previewFile'])->name('files.preview');
    Route::get('/files/{file}/download', [DriveApiController::class, 'downloadFile'])->name('files.download');

    // Authenticated mobile API endpoints
    Route::middleware('auth.mobile')->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [AuthApiController::class, 'logoutAll'])->name('auth.logout-all');
        Route::post('/auth/device-token', [AuthApiController::class, 'registerDeviceToken'])->name('auth.device-token');
        Route::delete('/auth/device-token', [AuthApiController::class, 'unregisterDeviceToken'])->name('auth.device-token.delete');

        Route::get('/dashboard', [DriveApiController::class, 'dashboard'])->name('dashboard');
        Route::get('/drive', [DriveApiController::class, 'browse'])->name('drive');

        Route::post('/folders', [DriveApiController::class, 'createFolder'])->name('folders.create');
        Route::put('/folders/{folder}', [DriveApiController::class, 'renameFolder'])->name('folders.rename');
        Route::delete('/folders/{folder}', [DriveApiController::class, 'deleteFolder'])->name('folders.delete');

        Route::post('/files/upload', [DriveApiController::class, 'uploadFile'])->name('files.upload');
        Route::get('/files/{file}', [DriveApiController::class, 'showFile'])->name('files.show');
        Route::put('/files/{file}', [DriveApiController::class, 'renameFile'])->name('files.rename');
        Route::delete('/files/{file}', [DriveApiController::class, 'deleteFile'])->name('files.delete');

        Route::get('/files/{file}/share-link', [DriveApiController::class, 'getShareLink'])->name('files.share.get');
        Route::post('/files/{file}/share-link', [DriveApiController::class, 'updateShareLink'])->name('files.share.update');
        Route::post('/files/{file}/share-link/regenerate', [DriveApiController::class, 'regenerateShareLink'])->name('files.share.regenerate');
        Route::post('/files/{file}/share-link/disable', [DriveApiController::class, 'disableShareLink'])->name('files.share.disable');

        Route::get('/notifications', [DriveApiController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [DriveApiController::class, 'markNotificationsRead'])->name('notifications.read');

        Route::get('/admin/users', [DriveApiController::class, 'adminUsers'])->name('admin.users');
        Route::get('/admin/audit-logs', [DriveApiController::class, 'adminAuditLogs'])->name('admin.audit-logs');
    });
});
