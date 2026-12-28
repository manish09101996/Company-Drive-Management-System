<?php

namespace Tests\Feature;

use App\Models\MobileNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PwaFeatureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_manifest_and_service_worker_and_icons_exist(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('pwa/pwa.css'));
        $this->assertFileExists(public_path('pwa/pwa.js'));
        $this->assertFileExists(public_path('pwa/apple-touch-icon.png'));
        $this->assertFileExists(public_path('pwa/icon-192x192.png'));
        $this->assertFileExists(public_path('pwa/icon-512x512.png'));

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('Arkle Homes Drive', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
    }

    public function test_offline_and_version_endpoints_work(): void
    {
        $this->get('/offline')
            ->assertOk()
            ->assertSee("You're Offline", false);

        $this->getJson('/pwa/version')
            ->assertOk()
            ->assertJsonStructure(['version', 'app_name', 'vapid_public_key', 'timestamp']);
    }

    public function test_login_and_download_pages_expose_iphone_pwa_and_android_apk(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Install on iPhone')
            ->assertSee('Android APK')
            ->assertSee('iosSafariPointer')
            ->assertSee('hasDismissedIosGuide')
            ->assertSee('manifest.webmanifest')
            ->assertSee('apple-touch-icon.png');

        $this->get('/download-app')
            ->assertOk()
            ->assertSee('No App Store')
            ->assertSee('Never Expires')
            ->assertSee('Install on iPhone / iPad')
            ->assertSee('Download Android APK');
    }

    public function test_authenticated_layout_renders_bottom_nav_and_notifications(): void
    {
        $user = User::where('email', 'ishan@arklehomes.com.au')->firstOrFail();

        $this->actingAs($user)->get('/drive')
            ->assertOk()
            ->assertSee('pwa-bottom-nav')
            ->assertSee('pwaNotificationsModal')
            ->assertSee('/pwa/pwa.js')
            ->assertSee('manifest.webmanifest');
    }

    public function test_web_push_subscription_and_notifications_lifecycle(): void
    {
        $user = User::where('email', 'garima@arklehomes.com.au')->firstOrFail();
        $endpoint = 'https://web.push.apple.com/test-' . Str::random(24);

        $this->actingAs($user)->postJson('/pwa/push/subscribe', [
            'subscription' => [
                'endpoint' => $endpoint,
                'keys' => ['p256dh' => 'testkey', 'auth' => 'testauth'],
            ],
            'device_label' => 'iPhone 15 Safari PWA',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('web_push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', $endpoint),
            'is_active' => true,
        ]);

        MobileNotification::create([
            'user_id' => $user->id,
            'title' => 'Test Alert',
            'body' => 'Body message',
            'type' => 'info',
        ]);

        $this->actingAs($user)->getJson('/pwa/notifications')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Test Alert']);

        $this->actingAs($user)->postJson('/pwa/notifications/read')->assertOk();
        $this->actingAs($user)->postJson('/pwa/push/unsubscribe', ['endpoint' => $endpoint])->assertOk();
        $this->assertDatabaseHas('web_push_subscriptions', [
            'endpoint_hash' => hash('sha256', $endpoint),
            'is_active' => false,
        ]);
    }

    public function test_admin_announcement_notifies_active_users_and_blocks_non_admins(): void
    {
        $admin = User::where('email', 'ishan@arklehomes.com.au')->firstOrFail();
        $plain = User::create([
            'name' => 'Plain Emp',
            'email' => 'plain-' . Str::random(6) . '@arklehomes.com.au',
            'password' => bcrypt('Secret123!'),
            'status' => 'active',
        ]);

        $this->actingAs($plain)->postJson('/pwa/admin/announce', [
            'title' => 'Unauthorized',
            'body' => 'Nope',
        ])->assertStatus(403);

        $this->actingAs($admin)->postJson('/pwa/admin/announce', [
            'title' => 'Site Meeting',
            'body' => 'Tomorrow 9am',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('mobile_notifications', [
            'user_id' => $plain->id,
            'title' => 'Site Meeting',
            'type' => 'announcement',
        ]);
    }

    public function test_suspended_user_is_immediately_logged_out_by_active_middleware(): void
    {
        $user = User::create([
            'name' => 'Suspended User',
            'email' => 'susp-' . Str::random(6) . '@arklehomes.com.au',
            'password' => bcrypt('Secret123!'),
            'status' => 'inactive',
        ]);

        $this->actingAs($user)->get('/drive')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_passkey_options_and_registration(): void
    {
        $user = User::where('email', 'garima@arklehomes.com.au')->firstOrFail();

        $this->actingAs($user)->postJson('/pwa/passkey/options')
            ->assertOk()
            ->assertJsonStructure(['challenge', 'rp', 'user', 'pubKeyCredParams']);

        $credId = 'cred_' . Str::random(32);
        $this->actingAs($user)->postJson('/pwa/passkey/register', [
            'credential_id' => $credId,
            'device_name' => 'iPhone 15 Face ID',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('webauthn_credentials', [
            'user_id' => $user->id,
            'credential_id' => $credId,
        ]);
    }
}
