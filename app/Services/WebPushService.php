<?php

namespace App\Services;

use App\Models\MobileNotification;
use App\Models\User;
use App\Models\WebPushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebPushService
{
    public function __construct(protected PushNotificationService $mobilePush) {}

    /**
     * Store a unified notification (visible in both Web/iOS PWA and Android APK)
     * and dispatch Web Push + FCM when keys are configured.
     */
    public function notifyUser(
        User $user,
        string $title,
        string $body,
        string $type = 'info',
        array $data = []
    ): MobileNotification {
        $notification = $this->mobilePush->notifyUser($user, $title, $body, $type, $data);

        $subscriptions = WebPushSubscription::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        if ($subscriptions->isEmpty()) {
            return $notification;
        }

        $publicKey = (string) config('services.vapid.public_key', '');
        $privateKey = (string) config('services.vapid.private_key', '');
        $subject = (string) config('services.vapid.subject', 'mailto:admin@arklehomes.com.au');

        if ($publicKey === '' || $privateKey === '') {
            Log::info('Web Push queued in-app only (VAPID keys not configured).', [
                'user_id' => $user->id,
                'title' => $title,
            ]);
            return $notification;
        }

        // Send empty tickle push with VAPID Authorization header (compatible with Apple Web Push iOS 16.4+ & Chrome/Edge/Firefox)
        // Note: Full encrypted JSON payloads require minishlink/web-push; tickle triggers SW cleanly without extra dependencies.
        foreach ($subscriptions as $sub) {
            try {
                $parts = parse_url($sub->endpoint);
                if (empty($parts['scheme']) || empty($parts['host'])) {
                    continue;
                }
                $audience = $parts['scheme'] . '://' . $parts['host'];
                $jwt = $this->buildVapidJwt($audience, $subject, $privateKey);
                if (!$jwt) {
                    continue;
                }

                $res = Http::withHeaders([
                    'TTL' => '86400',
                    'Urgency' => 'high',
                    'Authorization' => "vapid t={$jwt}, k={$publicKey}",
                    'Content-Length' => '0',
                ])->timeout(5)->send('POST', $sub->endpoint);

                if (in_array($res->status(), [404, 410], true)) {
                    $sub->update(['is_active' => false]);
                } else {
                    $sub->update(['last_used_at' => now()]);
                }
            } catch (\Throwable $e) {
                Log::warning('Web Push delivery warning: ' . $e->getMessage(), [
                    'subscription_id' => $sub->id,
                ]);
            }
        }

        return $notification;
    }

    public function notifyAdmins(string $title, string $body, string $type = 'info', array $data = []): void
    {
        $admins = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))
            ->get();

        foreach ($admins as $admin) {
            $this->notifyUser($admin, $title, $body, $type, $data);
        }
    }

    public function notifyAllActive(string $title, string $body, string $type = 'announcement', array $data = []): int
    {
        $users = User::where('status', 'active')->get();
        foreach ($users as $user) {
            $this->notifyUser($user, $title, $body, $type, $data);
        }
        return $users->count();
    }

    protected function buildVapidJwt(string $audience, string $subject, string $privateKeyB64): ?string
    {
        try {
            $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
            $payload = $this->base64UrlEncode(json_encode([
                'aud' => $audience,
                'exp' => time() + 12 * 3600,
                'sub' => $subject,
            ]));
            $signingInput = "{$header}.{$payload}";

            // Wrap raw 32-byte EC P-256 private scalar as SEC1 PEM if not already PEM
            $pem = $privateKeyB64;
            if (!str_contains($pem, 'BEGIN')) {
                $d = $this->base64UrlDecode($privateKeyB64);
                if (strlen($d) !== 32) {
                    return null;
                }
                // Minimal SEC1 ECPrivateKey DER for prime256v1 (without optional public key)
                $der = hex2bin('30310201010420') . $d . hex2bin('a00a06082a8648ce3d030107');
                $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
            }

            $key = openssl_pkey_get_private($pem);
            if (!$key) {
                return null;
            }

            $signatureDer = '';
            if (!openssl_sign($signingInput, $signatureDer, $key, OPENSSL_ALGO_SHA256)) {
                return null;
            }

            $rawSig = $this->derSignatureToRaw($signatureDer);
            if (!$rawSig) {
                return null;
            }

            return $signingInput . '.' . $this->base64UrlEncode($rawSig);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function derSignatureToRaw(string $der): ?string
    {
        $pos = 0;
        if (ord($der[$pos++]) !== 0x30) {
            return null;
        }
        $pos++; // sequence length
        if (ord($der[$pos++]) !== 0x02) {
            return null;
        }
        $rLen = ord($der[$pos++]);
        $r = ltrim(substr($der, $pos, $rLen), "\x00");
        $pos += $rLen;
        if (ord($der[$pos++]) !== 0x02) {
            return null;
        }
        $sLen = ord($der[$pos++]);
        $s = ltrim(substr($der, $pos, $sLen), "\x00");

        return str_pad($r, 32, "\x00", STR_PAD_LEFT) . str_pad($s, 32, "\x00", STR_PAD_LEFT);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
