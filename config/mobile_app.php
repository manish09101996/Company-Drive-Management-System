<?php

return [
    'app_name' => env('MOBILE_APP_NAME', 'Arkle Homes Drive'),
    'app_id' => 'com.arklehomes.drive',
    'version' => env('MOBILE_APP_VERSION', '1.0.1'),

    // Optional external HTTPS URLs (leave empty to serve files uploaded to public/mobile-dist/)
    'android_apk_url' => env(
        'MOBILE_ANDROID_APK_URL',
        'https://github.com/manish09101996/Company-Drive-Management-System/releases/download/latest/ArkleHomesDrive.apk'
    ),
    'ios_ipa_url' => env('MOBILE_IOS_IPA_URL', ''),
    'ios_manifest_url' => env('MOBILE_IOS_MANIFEST_URL', ''),

    // Default local filenames inside public/mobile-dist/
    'android_apk_filename' => 'ArkleHomesDrive.apk',
    'ios_ipa_filename' => 'ArkleHomesDrive.ipa',
    'ios_manifest_filename' => 'manifest.plist',
];
