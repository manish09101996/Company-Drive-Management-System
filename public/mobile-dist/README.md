# Private Mobile App Distribution Folder

Place your compiled native app binaries here so the **"Install App"** buttons on the Login page, Dashboard banner, and `/download-app` page automatically activate:

1. **Android**: Upload `ArkleHomesDrive.apk` here.
   - Or set `MOBILE_ANDROID_APK_URL=https://...` in `.env`.
2. **iOS (Ad Hoc for registered employee iPhones)**:
   - Upload `ArkleHomesDrive.ipa`
   - Upload `manifest.plist` (copy & customize from `mobile/ota-manifest-template.plist`)
   - Upload `icon-57.png` and `icon-512.png`
   - Or set `MOBILE_IOS_MANIFEST_URL=https://.../manifest.plist` in `.env`.

> Do NOT commit large `.apk` or `.ipa` binaries to Git. Upload them directly via Hostinger File Manager or SFTP.
