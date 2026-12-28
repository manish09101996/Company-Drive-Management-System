<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MobileAppDownloadTest extends TestCase
{
    public function test_login_page_shows_install_mobile_app_options(): void
    {
        $response = $this->get('/login');
        $response->assertOk()
            ->assertSee('Install Mobile App')
            ->assertSee('Android APK')
            ->assertSee('iPhone (iOS)')
            ->assertSee(route('mobile.download'));
    }

    public function test_download_app_page_renders_publicly(): void
    {
        $response = $this->get('/download-app');
        $response->assertOk()
            ->assertSee('Arkle Homes Drive')
            ->assertSee('Android App')
            ->assertSee('iPhone / iPad (iOS)')
            ->assertSee('com.arklehomes.drive');
    }

    public function test_authenticated_dashboard_shows_install_app_banner_and_link(): void
    {
        $user = User::where('email', 'admin@arklehomes.com.au')->firstOrFail();

        $response = $this->actingAs($user)->get('/drive');
        $response->assertOk()
            ->assertSee('Install Mobile App')
            ->assertSee('Get App')
            ->assertSee('installAppBanner');
    }

    public function test_missing_apk_redirects_gracefully_with_message(): void
    {
        $response = $this->get('/download-app/android');
        $response->assertRedirect(route('mobile.download'))
            ->assertSessionHas('error');
    }
}
