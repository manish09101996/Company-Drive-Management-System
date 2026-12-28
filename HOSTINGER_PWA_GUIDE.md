# Hostinger Deployment Guide — Arkle Homes Drive PWA (iPhone & iPad)

This guide enables the production **Progressive Web App (PWA)** for iPhone & iPad on **`https://powderblue-cat-675708.hostingersite.com/`** with **no Apple Developer account**, **no App Store**, **no IPA signing**, and **no 7-day expiry**.

Your existing **Android APK (`com.arklehomes.drive`)** remains completely unchanged and continues to work side by side.

---

## 1. Deploy Code & Run Migrations on Hostinger
1. Pull the latest `main` branch (or open `https://powderblue-cat-675708.hostingersite.com/git-deploy?key=ArkleDrive2026`).
2. Run migrations (SSH or browser helper):
   ```bash
   php artisan migrate --force
   ```
   Or open: `https://powderblue-cat-675708.hostingersite.com/migrate-db?key=ArkleDrive2026`
3. Verify `public/manifest.webmanifest`, `public/sw.js`, and `public/pwa/` are reachable over HTTPS:
   - `https://powderblue-cat-675708.hostingersite.com/manifest.webmanifest`
   - `https://powderblue-cat-675708.hostingersite.com/sw.js`
   - `https://powderblue-cat-675708.hostingersite.com/offline`

---

## 2. Recommended Hostinger `.env` Settings (Persistent Sessions + Security)
```env
APP_URL=https://powderblue-cat-675708.hostingersite.com

# Keep employees signed in across iOS PWA restarts (30 days = 43200 minutes)
SESSION_LIFETIME=43200
SESSION_EXPIRE_ON_CLOSE=false
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```
*(Deactivated/suspended accounts are immediately logged out by the `EnsureUserIsActive` middleware on their next request.)*

---

## 3. Enable Web Push Notifications (iOS 16.4+, No Paid Apple Account)
Generate your VAPID EC P-256 keypair once using Artisan:
```bash
php artisan pwa:generate-vapid
```
Add the printed lines to Hostinger `.env`:
```env
VAPID_SUBJECT=mailto:admin@arklehomes.com.au
VAPID_PUBLIC_KEY=<generated_public_key>
VAPID_PRIVATE_KEY=<generated_private_key>
```
Then clear config cache:
```bash
php artisan config:clear
```

> **Note:** On iOS, Apple requires **iOS 16.4+** AND opening the app from the **Home Screen icon** (standalone mode) before Push Notification permissions are available.

---

## 4. Employee Installation Instructions (iPhone & iPad)
1. Open **`https://powderblue-cat-675708.hostingersite.com/`** in **Safari** (not Chrome/Instagram in-app browser).
2. Tap **Install on iPhone** on the login page (or open `/download-app`) for the guided visual modal.
3. In Safari, tap **Share** (`□↑`) → **Add to Home Screen** → **Add**.
4. Launch **Arkle Drive** from the Home Screen — opens full-screen without Safari's address bar!
5. Sign in once with work email — session persists across restarts.
6. Tap the **Bell (Alerts)** button → **Enable Push Alerts** to receive notifications on iOS 16.4+.

---

## 5. Security Guarantees
- Service worker (`public/sw.js`) caches **only** safe static shell assets (`/offline`, `/manifest.webmanifest`, `/pwa/*`).
- **Never caches** `/files/*`, `/s/*`, `/api/*`, `/drive*`, `/login`, or any confidential documents/authenticated responses.
- Manual logout clears client-side caches & session storage.
- Automatic versioned updates never interrupt active file uploads (`window.arkleActiveUploads`).
- All permissions & folder isolation remain strictly enforced on the Laravel backend.
