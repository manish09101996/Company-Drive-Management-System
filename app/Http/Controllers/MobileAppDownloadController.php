<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileAppDownloadController extends Controller
{
    public function index(): Response
    {
        $info = $this->resolvePackageInfo();

        return response()->view('mobile.download', [
            'appName' => config('mobile_app.app_name', 'Arkle Homes Drive'),
            'appId' => config('mobile_app.app_id', 'com.arklehomes.drive'),
            'version' => config('mobile_app.version', '1.0.0'),
            'android' => $info['android'],
            'ios' => $info['ios'],
            'pageUrl' => route('mobile.download'),
        ]);
    }

    public function downloadAndroid(): BinaryFileResponse|RedirectResponse
    {
        $filename = (string) config('mobile_app.android_apk_filename', 'ArkleHomesDrive.apk');
        $path = public_path('mobile-dist/' . $filename);

        if (File::exists($path)) {
            return response()->download($path, 'Arkle-Homes-Drive.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $externalUrl = trim((string) config('mobile_app.android_apk_url', ''));
        if ($externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL)) {
            return redirect()->away($externalUrl);
        }

        return redirect()->route('mobile.download')->with(
            'error',
            'The Android APK file has not been uploaded to the server yet. Please contact your administrator.'
        );
    }

    public function installIos(): RedirectResponse
    {
        $info = $this->resolvePackageInfo();

        if (!$info['ios']['available'] || empty($info['ios']['install_url'])) {
            return redirect()->route('mobile.download')->with(
                'error',
                'The signed iOS Ad Hoc IPA has not been uploaded yet. Please sign and upload ArkleHomesDrive.ipa to public/mobile-dist/.'
            );
        }

        return redirect()->away($info['ios']['install_url']);
    }

    public function iosManifest(): Response
    {
        $info = $this->resolvePackageInfo();
        $ipaUrl = $info['ios']['ipa_url'] ?? '';

        if ($ipaUrl === '') {
            abort(404, 'iOS IPA package not available.');
        }

        $appName = e((string) config('mobile_app.app_name', 'Arkle Homes Drive'));
        $appId = e((string) config('mobile_app.app_id', 'com.arklehomes.drive'));
        $version = e((string) config('mobile_app.version', '1.0.1'));
        $escapedIpaUrl = e($ipaUrl);

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>items</key>
    <array>
        <dict>
            <key>assets</key>
            <array>
                <dict>
                    <key>kind</key>
                    <string>software-package</string>
                    <key>url</key>
                    <string>{$escapedIpaUrl}</string>
                </dict>
            </array>
            <key>metadata</key>
            <dict>
                <key>bundle-identifier</key>
                <string>{$appId}</string>
                <key>bundle-version</key>
                <string>{$version}</string>
                <key>kind</key>
                <string>software</string>
                <key>title</key>
                <string>{$appName}</string>
            </dict>
        </dict>
    </array>
</dict>
</plist>
XML;

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected function resolvePackageInfo(): array
    {
        $androidExternal = trim((string) config('mobile_app.android_apk_url', ''));
        $androidFilename = (string) config('mobile_app.android_apk_filename', 'ArkleHomesDrive.apk');
        $androidPath = public_path('mobile-dist/' . $androidFilename);
        $androidLocalExists = File::exists($androidPath);

        $androidAvailable = ($androidExternal !== '' && filter_var($androidExternal, FILTER_VALIDATE_URL)) || $androidLocalExists;
        $androidSize = $androidLocalExists ? $this->formatBytes((int) File::size($androidPath)) : null;

        $iosManifestExternal = trim((string) config('mobile_app.ios_manifest_url', ''));
        $iosIpaExternal = trim((string) config('mobile_app.ios_ipa_url', ''));
        $iosManifestFilename = (string) config('mobile_app.ios_manifest_filename', 'manifest.plist');
        $iosIpaFilename = (string) config('mobile_app.ios_ipa_filename', 'ArkleHomesDrive.ipa');
        $iosManifestPath = public_path('mobile-dist/' . $iosManifestFilename);
        $iosIpaPath = public_path('mobile-dist/' . $iosIpaFilename);

        $ipaUrl = '';
        if (File::exists($iosIpaPath)) {
            $ipaUrl = asset('mobile-dist/' . $iosIpaFilename);
        } elseif ($iosIpaExternal !== '' && filter_var($iosIpaExternal, FILTER_VALIDATE_URL)) {
            $ipaUrl = $iosIpaExternal;
        }

        $manifestUrl = '';
        if ($iosManifestExternal !== '' && filter_var($iosManifestExternal, FILTER_VALIDATE_URL)) {
            $manifestUrl = $iosManifestExternal;
        } elseif (File::exists($iosManifestPath) && $ipaUrl !== '') {
            $manifestUrl = asset('mobile-dist/' . $iosManifestFilename);
        } elseif ($ipaUrl !== '') {
            // Dynamically served over HTTPS from Laravel when an .ipa URL or file exists
            $manifestUrl = route('mobile.download.ios-manifest');
        }

        $iosAvailable = $manifestUrl !== '';
        $iosSize = File::exists($iosIpaPath) ? $this->formatBytes((int) File::size($iosIpaPath)) : null;

        return [
            'android' => [
                'available' => $androidAvailable,
                'size' => $androidSize,
                'download_url' => route('mobile.download.android'),
                'source' => $androidExternal !== '' ? 'external' : ($androidLocalExists ? 'local' : 'missing'),
            ],
            'ios' => [
                'available' => $iosAvailable,
                'size' => $iosSize,
                'manifest_url' => $manifestUrl,
                'install_url' => $iosAvailable ? 'itms-services://?action=download-manifest&url=' . rawurlencode($manifestUrl) : null,
                'ipa_url' => $ipaUrl !== '' ? $ipaUrl : null,
            ],
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
    }
}
