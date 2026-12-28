# Arkle Homes Drive — Native Android & iOS Build & Private Distribution Guide

This folder contains the **native Capacitor mobile application** (`com.arklehomes.drive`) for the existing Arkle Homes Drive Laravel + MySQL backend. It is **not a PWA** and does **not** require Google Play Store or Apple App Store publishing.

---

## Project Structure

| Path | Description |
|---|---|
| `mobile/src/` | Native mobile UI, API client, Face ID/fingerprint, camera/gallery/document picker, native share, push notifications |
| `mobile/assets/` | Source 1024×1024 app icon (`icon.png`) and 2732×2732 splash (`splash.png`) |
| `mobile/android/` | Complete Android Studio project (`com.arklehomes.drive`) |
| `mobile/ios/` | Complete Xcode project (`com.arklehomes.drive`) |
| `mobile/ExportOptions-AdHoc.plist` | Xcode export configuration for private Ad Hoc `.ipa` distribution |
| `mobile/ota-manifest-template.plist` | Template for private over-the-air (`itms-services://`) employee iPhone installs |
| `.github/workflows/build-mobile.yml` | Optional GitHub Actions workflow to build Android APK on Linux and iOS archive on macOS |

---

## 1. Configure Your Live HTTPS Domain (Required First)

Edit `mobile/.env`:
```env
VITE_API_BASE_URL=https://powderblue-cat-675708.hostingersite.com
VITE_APP_NAME="Arkle Homes Drive"
```
> All configs are already pointed to `https://powderblue-cat-675708.hostingersite.com`. If you later move to a custom domain, update it in:
> - `mobile/.env`
> - `mobile/android/app/src/main/AndroidManifest.xml` (App Link host)
> - `mobile/android/app/src/main/res/xml/network_security_config.xml` (HTTPS domain)
> - `mobile/ios/App/App/App.entitlements` (Associated Domains `applinks:...`)

Then sync changes into both native projects:
```bash
cd mobile
npm install
npm run cap:sync
```

On the **live Laravel server**, make sure:
1. HTTPS SSL certificate is active (`APP_URL=https://YOUR-LIVE-DOMAIN.com`).
2. Run migrations:
   ```bash
   php artisan migrate --force
   php artisan config:clear
   php artisan route:clear
   ```
3. Verify the API health check responds:
   ```
   https://YOUR-LIVE-DOMAIN.com/api/mobile/v1/health
   ```

---

## 2. Build the Android APK (Private Distribution)

> Note: Building an APK requires **Java JDK 17** and **Android SDK** (included with Android Studio).

### Option A — Android Studio (GUI)
1. Install **Android Studio**.
2. Open the project folder: `mobile/android`.
3. Wait for Gradle Sync to finish.
4. For a quick installable APK: **Build → Build Bundle(s) / APK(s) → Build APK(s)**.
   - Output: `mobile/android/app/build/outputs/apk/debug/app-debug.apk`
5. For a **signed private release APK**:
   - **Build → Generate Signed Bundle / APK... → APK → Next**
   - Create a new keystore (e.g. `arkle-homes-drive-release.jks`), back it up safely!
   - Select **release** build variant → Finish.
   - Output: `mobile/android/app/build/outputs/apk/release/app-release.apk`

### Option B — Command Line (Gradle)
1. Generate a release keystore once:
   ```bash
   keytool -genkey -v -keystore mobile/android/arkle-homes-drive-release.jks -alias arklehomesdrive -keyalg RSA -keysize 2048 -validity 10000
   ```
2. Copy `mobile/android/keystore.properties.example` to `mobile/android/keystore.properties` and fill in your passwords. (**Never commit this file or `.jks` to Git!**)
3. Build:
   ```bash
   cd mobile/android
   ./gradlew assembleRelease
   ```
4. Share `app-release.apk` privately with employees. On Android, employees tap the APK and allow **Install unknown apps** for their browser/Files app.

### Option C — No Local Android SDK? Use GitHub Actions
Push this repository to GitHub → **Actions → Build Mobile Apps → Run workflow** → download `Arkle-Homes-Drive-android-debug-apk`.

---

## 3. Build & Sign the iOS Ad Hoc `.ipa` (macOS + Xcode Required)

Apple's `xcodebuild` and code signing **only run on macOS** (MacBook/Mac mini or cloud macOS CI). The complete Xcode project is already generated in `mobile/ios/`.

### Step 3.1 — Apple Developer Account & App ID
1. Sign in to [Apple Developer Portal](https://developer.apple.com/account/) (Organization or Individual membership, \$99/year — required for Ad Hoc distribution).
2. Go to **Certificates, Identifiers & Profiles → Identifiers → + → App IDs**.
3. Bundle ID (Explicit): `com.arklehomes.drive`
4. Enable Capabilities:
   - **Push Notifications**
   - **Associated Domains** (for `/s/{token}` Universal Links)
5. Click **Register**.

### Step 3.2 — Collect & Register Employee iPhone UDIDs
Employees can find their iPhone UDID in either way:
- **Mac Finder / Windows Apple Devices**: Connect iPhone via USB → click device summary → click Serial Number repeatedly until **UDID** appears → Copy.
- **On iPhone (no computer)**: Visit a UDID lookup profile or connect once to an IT Mac/PC.

Register each employee iPhone in Apple Developer Portal:
1. **Certificates, Identifiers & Profiles → Devices → +**
2. Select **iOS, tvOS, watchOS**
3. Enter Employee Name (e.g., `Garima iPhone 15`) and the exact **UDID**.
4. Repeat for every employee iPhone (up to 100 iPhones per year).

### Step 3.3 — Distribution Certificate & Ad Hoc Provisioning Profile
1. **Certificates → + → Apple Distribution** → upload CSR from Keychain Access → download `.cer` → double-click to install in macOS Keychain.
2. **Profiles → + → Distribution → Ad Hoc** → select App ID `com.arklehomes.drive`.
3. Select your **Apple Distribution** certificate.
4. Check **all registered employee iPhone UDIDs**.
5. Name it: `Arkle Homes Drive Ad Hoc`
6. Download and double-click the `.mobileprovision` file to install it in Xcode.

### Step 3.4 — Open in Xcode, Set Capabilities & Export Ad Hoc `.ipa`
On macOS:
```bash
cd mobile
npm install
npm run cap:sync
cd ios/App
pod install --repo-update
open App.xcworkspace
```
Inside Xcode:
1. Select the **App** target → **Signing & Capabilities**:
   - Uncheck **Automatically manage signing** (or use Automatic for dev testing).
   - Select your **Team**.
   - Select Provisioning Profile: `Arkle Homes Drive Ad Hoc`.
   - Confirm **Push Notifications** and **Associated Domains** capabilities are enabled.
2. Update `aps-environment` in `App/App.entitlements` from `development` to `production` for Release Ad Hoc builds.
3. Select **Any iOS Device (arm64)** as the build destination.
4. **Product → Archive**.
5. When Organizer opens: click **Distribute App → Custom → Release Testing (Ad Hoc) → Next**.
6. Select your Distribution certificate and `Arkle Homes Drive Ad Hoc` profile → **Export** → produces `ArkleHomesDrive.ipa`.

Or via CLI (after updating `YOUR_APPLE_TEAM_ID` in `mobile/ExportOptions-AdHoc.plist`):
```bash
cd mobile/ios/App
xcodebuild -workspace App.xcworkspace -scheme App -configuration Release -archivePath build/ArkleHomesDrive.xcarchive archive
xcodebuild -exportArchive -archivePath build/ArkleHomesDrive.xcarchive -exportOptionsPlist ../../ExportOptions-AdHoc.plist -exportPath build/ipa
```

### Step 3.5 — Private Installation on Registered Employee iPhones
**Method A — Private Over-the-Air (OTA) HTTPS Link (Best for Remote Staff)**
1. Upload `ArkleHomesDrive.ipa`, `icon-57.png`, and `icon-512.png` to a private HTTPS folder (e.g. `https://YOUR-DOMAIN/mobile-dist/`).
2. Edit `mobile/ota-manifest-template.plist` with your real HTTPS URLs and upload it as `manifest.plist`.
3. Send employees this install link (open in **Safari** on iPhone):
   ```
   itms-services://?action=download-manifest&url=https://YOUR-DOMAIN/mobile-dist/manifest.plist
   ```
4. iOS prompts **Install Arkle Homes Drive** → app installs directly on their home screen!

**Method B — USB Install (Mac Finder / Apple Configurator / Windows Apple Devices)**
- Drag and drop `ArkleHomesDrive.ipa` directly onto the connected registered iPhone in Apple Configurator (Mac) or Apple Devices/iTunes.

> **Adding a new employee iPhone later?** Register the new UDID in Apple Developer Portal → regenerate/re-download the `Arkle Homes Drive Ad Hoc` profile → re-export the `.ipa` (no code changes needed!).

---

## 4. Push Notifications Setup (FCM / APNs)

### Android (Firebase Cloud Messaging)
1. Create a project in [Firebase Console](https://console.firebase.google.com/).
2. Add an Android app with package name `com.arklehomes.drive`.
3. Download `google-services.json` and place it at:
   `mobile/android/app/google-services.json`
4. Rebuild the APK (`build.gradle` automatically applies the `google-services` plugin when the file is present!).

### iOS (APNs + Firebase)
1. Create an **APNs Auth Key (.p8)** in Apple Developer Portal → **Keys**.
2. Upload the `.p8` key (with Key ID and Team ID) to Firebase Console → **Project Settings → Cloud Messaging → Apple app config**.
3. Add the iOS app in Firebase with bundle ID `com.arklehomes.drive` and place `GoogleService-Info.plist` inside `mobile/ios/App/App/`.

### Laravel Backend `.env`
```env
FCM_SERVER_KEY=your_firebase_server_key
FIREBASE_PROJECT_ID=your_firebase_project_id
```
(Without `FCM_SERVER_KEY`, notifications still save to the database and appear inside the mobile **Alerts** tab without failing uploads.)

---

## 5. Verification Checklist
- App Name: `Arkle Homes Drive`
- Android Package: `com.arklehomes.drive`
- iOS Bundle ID: `com.arklehomes.drive`
- Persistent login via OS Keychain (iOS) / Keystore (Android)
- Face ID / Touch ID / Fingerprint unlock supported on physical devices
- Camera, Gallery, and Document Picker integrated with live upload progress
- Native Download with live progress + OS Share Sheet
- Public shared file preview works **without login** (via **Shared** tab or deep link `/s/{token}`)
- Existing Laravel web app, folder isolation, RBAC, and public file sharing stay synchronized with the same MySQL database.
