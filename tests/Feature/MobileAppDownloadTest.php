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
        config(['mobile_app.android_apk_url' => '']);
        $response = $this->get('/download-app/android');
        $response->assertRedirect(route('mobile.download'))
            ->assertSessionHas('error');
    }

    public function test_android_download_redirects_to_configured_release_url(): void
    {
        $url = 'https://github.com/manish09101996/Company-Drive-Management-System/releases/download/latest/ArkleHomesDrive.apk';
        config(['mobile_app.android_apk_url' => $url]);
        $this->get('/download-app/android')->assertRedirect($url);
        $this->get('/download-app')->assertOk()->assertSee('Download Android APK');
    }

    public function test_ios_ota_manifest_renders_when_ipa_url_configured(): void
    {
        $ipaUrl = 'https://powderblue-cat-675708.hostingersite.com/mobile-dist/ArkleHomesDrive.ipa';
        config(['mobile_app.ios_ipa_url' => $ipaUrl]);

        $this->get('/download-app/ios-manifest.plist')
            ->assertOk()
            ->assertSee('com.arklehomes.drive')
            ->assertSee($ipaUrl)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $this->get('/download-app')
            ->assertOk()
            ->assertSee('Install on iPhone (OTA)')
            ->assertSee('itms-services://');
    }
}
