<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\MobileAccessToken;
use App\Models\MobileDeviceToken;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:120',
            'platform' => 'nullable|in:android,ios,web',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::with(['roles.permissions', 'department'])
            ->where('email', $email)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            AuditLogService::logLogin($email, false, $user, 'Invalid credentials (mobile API)');
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (!$user->isActive()) {
            AuditLogService::logLogin($email, false, $user, 'Account disabled (mobile API)');
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently disabled. Please contact your administrator.',
            ], 403);
        }

        $issued = MobileAccessToken::issue(
            $user,
            $validated['device_name'] ?? $request->header('X-Device-Name', 'Mobile Device'),
            $validated['platform'] ?? $request->header('X-Device-Platform', 'unknown')
        );

        AuditLogService::logLogin($email, true, $user, null);
        AuditLogService::log('mobile.login', 'User', $user->id, [
            'device_name' => $issued['model']->device_name,
            'platform' => $issued['model']->platform,
        ], $user);

        return response()->json([
            'success' => true,
            'token' => $issued['plain_token'],
            'expires_at' => $issued['model']->expires_at?->toIso8601String(),
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing(['roles.permissions', 'department']);

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var MobileAccessToken|null $token */
        $token = $request->attributes->get('mobile_access_token');
        if ($token) {
            AuditLogService::log('mobile.logout', 'User', $request->user()->id, [
                'platform' => $token->platform,
            ], $request->user());
            $token->revoke();
        }

        return response()->json([
            'success' => true,
            'message' => 'Signed out successfully.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        MobileAccessToken::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        AuditLogService::log('mobile.logout_all', 'User', $user->id, [], $user);

        return response()->json([
            'success' => true,
            'message' => 'All mobile sessions revoked.',
        ]);
    }

    public function registerDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'push_token' => 'required|string|max:512',
            'platform' => 'required|in:android,ios',
            'device_name' => 'nullable|string|max:120',
        ]);

        $device = MobileDeviceToken::updateOrCreate(
            ['push_token' => $validated['push_token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'is_active' => true,
                'last_registered_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device registered for push notifications.',
            'device_id' => $device->id,
        ]);
    }

    public function unregisterDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'push_token' => 'required|string|max:512',
        ]);

        MobileDeviceToken::where('push_token', $validated['push_token'])
            ->where('user_id', $request->user()->id)
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Device push token removed.',
        ]);
    }

    protected function formatUser(User $user): array
    {
        $permissions = $user->isSuperAdmin()
            ? ['*']
            : $user->roles->flatMap(fn ($r) => $r->permissions->pluck('slug'))->unique()->values()->all();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status,
            'is_super_admin' => $user->isSuperAdmin(),
            'department' => $user->department?->name,
            'roles' => $user->roles->pluck('name')->values()->all(),
            'role_slugs' => $user->roles->pluck('slug')->values()->all(),
            'permissions' => $permissions,
            'initials' => strtoupper(substr($user->name, 0, 1)),
        ];
    }
}
