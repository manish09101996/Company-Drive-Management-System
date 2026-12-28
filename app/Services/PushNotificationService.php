<?php

namespace App\Services;

use App\Models\MobileDeviceToken;
use App\Models\MobileNotification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    /**
     * Store an in-app notification and dispatch push notifications to active Android/iOS devices
     * when FCM credentials are configured in .env.
     */
    public function notifyUser(
        User $user,
        string $title,
        string $body,
        string $type = 'info',
        array $data = []
    ): MobileNotification {
        $notification = MobileNotification::create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'data' => $data,
        ]);

        $tokens = MobileDeviceToken::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        if ($tokens->isEmpty()) {
            return $notification;
        }

        $fcmServerKey = config('services.fcm.server_key');
        if (empty($fcmServerKey)) {
            Log::info('Push notification queued in-app only (FCM_SERVER_KEY not configured).', [
                'user_id' => $user->id,
                'title' => $title,
                'device_count' => $tokens->count(),
            ]);
            return $notification;
        }

        foreach ($tokens as $device) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'key=' . $fcmServerKey,
                    'Content-Type' => 'application/json',
                ])->timeout(5)->post('https://fcm.googleapis.com/fcm/send', [
                    'to' => $device->push_token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'sound' => 'default',
                    ],
                    'data' => array_merge($data, [
                        'notification_id' => (string) $notification->id,
                        'type' => $type,
                    ]),
                    'priority' => 'high',
                ]);

                if ($response->failed()) {
                    Log::warning('FCM push delivery failed', [
                        'device_id' => $device->id,
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('FCM push exception: ' . $e->getMessage(), [
                    'device_id' => $device->id,
                ]);
            }
        }

        return $notification;
    }

    /**
     * Notify all active Super Admins.
     */
    public function notifyAdmins(string $title, string $body, string $type = 'info', array $data = []): void
    {
        $admins = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('slug', 'super-admin'))
            ->get();

        foreach ($admins as $admin) {
            $this->notifyUser($admin, $title, $body, $type, $data);
        }
    }
}
