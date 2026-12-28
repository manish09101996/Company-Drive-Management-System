<?php

namespace App\Http\Controllers;

use App\Models\MobileNotification;
use App\Models\WebAuthnCredential;
use App\Models\WebPushSubscription;
use App\Services\AuditLogService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PwaController extends Controller
{
    public function offline(): Response
    {
        return response()->view('pwa.offline');
    }

    public function version(): JsonResponse
    {
        return response()->json([
            'version' => config('mobile_app.version', '1.0.1'),
            'app_name' => config('app.name', 'Arkle Homes Drive'),
            'vapid_public_key' => config('services.vapid.public_key') ?: null,
            'timestamp' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function subscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subscription.endpoint' => 'required|url|max:1500',
            'subscription.keys.p256dh' => 'nullable|string|max:500',
            'subscription.keys.auth' => 'nullable|string|max:255',
            'device_label' => 'nullable|string|max:150',
        ]);

        $endpoint = $validated['subscription']['endpoint'];
        $endpointHash = hash('sha256', $endpoint);

        $sub = WebPushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => Auth::id(),
                'endpoint' => $endpoint,
                'public_key' => $validated['subscription']['keys']['p256dh'] ?? null,
                'auth_token' => $validated['subscription']['keys']['auth'] ?? null,
                'device_label' => $validated['device_label'] ?? substr((string) $request->userAgent(), 0, 150),
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Push notifications enabled.',
            'subscription_id' => $sub->id,
        ]);
    }

    public function unsubscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:1500',
        ]);

        WebPushSubscription::where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->where('user_id', Auth::id())
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Push notifications disabled for this device.',
        ]);
    }

    public function notifications(): JsonResponse
    {
        $items = MobileNotification::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        return response()->json([
            'success' => true,
            'notifications' => $items->map(function (MobileNotification $n) {
                $url = '/drive';
                if (!empty($n->data['folder_uuid'])) {
                    $url = '/drive/' . $n->data['folder_uuid'];
                } elseif (!empty($n->data['url'])) {
                    $url = $n->data['url'];
                }
                return [
                    'id' => $n->id,
                    'title' => $n->title,
                    'body' => $n->body,
                    'type' => $n->type,
                    'url' => $url,
                    'is_read' => $n->read_at !== null,
                    'created_at' => $n->created_at?->diffForHumans(),
                ];
            }),
        ]);
    }

    public function markNotificationsRead(): JsonResponse
    {
        MobileNotification::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function announce(Request $request, WebPushService $webPush): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin()) {
            abort(403, 'Only Super Admin can send company announcements.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:500',
        ]);

        $count = $webPush->notifyAllActive(
            trim($validated['title']),
            trim($validated['body']),
            'announcement',
            ['url' => '/drive']
        );

        AuditLogService::log('admin.announcement_sent', 'Announcement', null, [
            'title' => $validated['title'],
            'recipient_count' => $count,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Announcement sent to {$count} active user(s)."]);
        }

        return back()->with('success', "Announcement sent to {$count} active employee(s).");
    }

    public function passkeyOptions(Request $request): JsonResponse
    {
        $user = Auth::user();
        $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $request->session()->put('webauthn_register_challenge', $challenge);

        $rpId = parse_url(config('app.url'), PHP_URL_HOST) ?: $request->getHost();

        return response()->json([
            'challenge' => $challenge,
            'rp' => [
                'name' => config('app.name', 'Arkle Homes Drive'),
                'id' => $rpId,
            ],
            'user' => [
                'id' => rtrim(strtr(base64_encode((string) $user->id), '+/', '-_'), '='),
                'name' => $user->email,
                'displayName' => $user->name,
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],   // ES256 (Face ID / Touch ID)
                ['type' => 'public-key', 'alg' => -257], // RS256
            ],
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'preferred',
                'residentKey' => 'preferred',
            ],
            'timeout' => 60000,
            'attestation' => 'none',
        ]);
    }

    public function registerPasskey(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'credential_id' => 'required|string|max:512',
            'device_name' => 'nullable|string|max:120',
            'transports' => 'nullable|array',
        ]);

        $cred = WebAuthnCredential::updateOrCreate(
            ['credential_id' => $validated['credential_id']],
            [
                'user_id' => Auth::id(),
                'device_name' => $validated['device_name'] ?? 'iPhone / iPad Passkey',
                'transports' => $validated['transports'] ?? ['internal'],
                'last_used_at' => now(),
            ]
        );

        AuditLogService::log('user.passkey_registered', 'User', Auth::id(), [
            'device_name' => $cred->device_name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Biometric passkey registered securely.',
            'passkey_id' => $cred->id,
        ]);
    }

    public function deletePasskey(WebAuthnCredential $credential): JsonResponse
    {
        if ($credential->user_id !== Auth::id() && !Auth::user()->isSuperAdmin()) {
            abort(403);
        }
        $credential->delete();
        return response()->json(['success' => true, 'message' => 'Passkey removed.']);
    }
}
