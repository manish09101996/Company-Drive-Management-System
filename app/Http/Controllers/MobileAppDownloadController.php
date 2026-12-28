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
        $externalUrl = trim((string) config('mobile_app.android_apk_url', ''));
        if ($externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL)) {
            return redirect()->away($externalUrl);
        }

        $filename = (string) config('mobile_app.android_apk_filename', 'ArkleHomesDrive.apk');
        $path = public_path('mobile-dist/' . $filename);

        if (!File::exists($path)) {
            return redirect()->route('mobile.download')->with(
                'error',
                'The Android APK file has not been uploaded to the server yet. Please contact your administrator.'
            );
        }

        return response()->download($path, 'Arkle-Homes-Drive.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function installIos(): RedirectResponse
    {
        $info = $this->resolvePackageInfo();

        if (!$info['ios']['available'] || empty($info['ios']['install_url'])) {
            return redirect()->route('mobile.download')->with(
                'error',
                'The iOS Ad Hoc package has not been uploaded to the server yet. Please contact your administrator.'
            );
        }

        return redirect()->away($info['ios']['install_url']);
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
        $iosManifestFilename = (string) config('mobile_app.ios_manifest_filename', 'manifest.plist');
        $iosIpaFilename = (string) config('mobile_app.ios_ipa_filename', 'ArkleHomesDrive.ipa');
        $iosManifestPath = public_path('mobile-dist/' . $iosManifestFilename);
        $iosIpaPath = public_path('mobile-dist/' . $iosIpaFilename);

        $manifestUrl = '';
        if ($iosManifestExternal !== '' && filter_var($iosManifestExternal, FILTER_VALIDATE_URL)) {
            $manifestUrl = $iosManifestExternal;
        } elseif (File::exists($iosManifestPath) && File::exists($iosIpaPath)) {
            $manifestUrl = asset('mobile-dist/' . $iosManifestFilename);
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
                'ipa_url' => File::exists($iosIpaPath) ? asset('mobile-dist/' . $iosIpaFilename) : null,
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
