<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install App - {{ $appName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 65%, #1e3a8a 100%);
            min-height: 100vh;
            color: #0f172a;
            padding: 24px 16px 40px;
        }
        .install-wrap {
            max-width: 760px;
            margin: 0 auto;
        }
        .hero-card {
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }
        .hero-head {
            background: #0f172a;
            color: #fff;
            padding: 28px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .app-icon-box {
            width: 62px;
            height: 62px;
            border-radius: 14px;
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            color: #fff;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            flex-shrink: 0;
        }
        .platform-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            height: 100%;
            background: #f8fafc;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .platform-card.recommended {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.12);
        }
    </style>
</head>
<body>
    <div class="install-wrap">
        <div class="hero-card">
            <div class="hero-head">
                <div class="d-flex align-items-center gap-3">
                    <div class="app-icon-box"><i class="bi bi-hdd-network-fill"></i></div>
                    <div>
                        <h4 class="fw-bold mb-1">{{ $appName }}</h4>
                        <div class="small text-secondary">
                            Native Mobile App &bull; v{{ $version }} &bull; <span class="font-monospace">{{ $appId }}</span>
                        </div>
                    </div>
                </div>
                <a href="{{ auth()->check() ? route('drive.index') : route('login') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-arrow-left me-1"></i>{{ auth()->check() ? 'Back to Drive' : 'Back to Login' }}
                </a>
            </div>

            <div class="p-4">
                @if(session('error'))
                    <div class="alert alert-warning small d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                <p class="text-muted small mb-4">
                    Install the official private <strong>{{ $appName }}</strong> app on your phone for Face ID / Fingerprint sign-in, camera & document uploads, native sharing, push alerts, and fast file previews. Not distributed on public app stores.
                </p>

                <div class="row g-3 mb-4">
                    <!-- Android Card -->
                    <div class="col-md-6">
                        <div class="platform-card" id="androidCard">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-android2 fs-3 text-success"></i>
                                    <h6 class="fw-bold mb-0">Android App</h6>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-none" id="androidBadge">Recommended</span>
                            </div>
                            <p class="small text-muted mb-3">
                                Direct private APK installer for Android 8.0+ devices.
                                @if($android['size'])
                                    <span class="d-block mt-1 fw-semibold text-dark">Size: {{ $android['size'] }}</span>
                                @endif
                            </p>

                            @if($android['available'])
                                <a href="{{ $android['download_url'] }}" class="btn btn-success w-100 fw-semibold">
                                    <i class="bi bi-download me-1"></i> Download Android APK
                                </a>
                            @else
                                <button type="button" class="btn btn-secondary w-100" disabled>
                                    <i class="bi bi-clock me-1"></i> APK Pending Upload
                                </button>
                                <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                    Upload <code>ArkleHomesDrive.apk</code> to <code>public/mobile-dist/</code> or set <code>MOBILE_ANDROID_APK_URL</code> in <code>.env</code>.
                                </div>
                            @endif

                            <ol class="small text-muted mt-3 mb-0 ps-3" style="font-size: 0.75rem;">
                                <li>Tap <strong>Download Android APK</strong> above.</li>
                                <li>Open the downloaded <code>Arkle-Homes-Drive.apk</code>.</li>
                                <li>If prompted, allow <strong>Install unknown apps</strong> for your browser.</li>
                                <li>Open the app and sign in with your work email.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- iOS Card -->
                    <div class="col-md-6">
                        <div class="platform-card" id="iosCard">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-apple fs-3 text-dark"></i>
                                    <h6 class="fw-bold mb-0">iPhone / iPad (iOS)</h6>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none" id="iosBadge">Recommended</span>
                            </div>
                            <p class="small text-muted mb-3">
                                Private Ad Hoc install for registered company iPhones (iOS 14+).
                                @if($ios['size'])
                                    <span class="d-block mt-1 fw-semibold text-dark">Size: {{ $ios['size'] }}</span>
                                @endif
                            </p>

                            @if($ios['available'])
                                <a href="{{ $ios['install_url'] }}" class="btn btn-dark w-100 fw-semibold">
                                    <i class="bi bi-phone me-1"></i> Install on iPhone (OTA)
                                </a>
                            @else
                                <button type="button" class="btn btn-secondary w-100" disabled>
                                    <i class="bi bi-clock me-1"></i> iOS IPA Pending Upload
                                </button>
                                <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                    Upload signed <code>ArkleHomesDrive.ipa</code> & <code>manifest.plist</code> to <code>public/mobile-dist/</code>.
                                </div>
                            @endif

                            <ol class="small text-muted mt-3 mb-0 ps-3" style="font-size: 0.75rem;">
                                <li>Ensure your iPhone <strong>UDID</strong> is registered with Admin.</li>
                                <li>Open this page in <strong>Safari</strong> on your iPhone.</li>
                                <li>Tap <strong>Install on iPhone (OTA)</strong> and confirm <strong>Install</strong>.</li>
                                <li>Sign in with your work email and enable <strong>Face ID</strong>.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- Features Summary -->
                <div class="rounded-3 border bg-light p-3">
                    <div class="fw-semibold small mb-2 text-dark"><i class="bi bi-stars text-primary me-1"></i>Included Native Features</div>
                    <div class="row g-2 small text-muted" style="font-size: 0.78rem;">
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Face ID & Fingerprint</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Camera & Gallery Upload</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Document Picker</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Native File Sharing</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Push Notifications</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Public Share Previews</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const ua = navigator.userAgent || '';
            if (/android/i.test(ua)) {
                document.getElementById('androidCard')?.classList.add('recommended');
                document.getElementById('androidBadge')?.classList.remove('d-none');
            } else if (/iphone|ipad|ipod/i.test(ua)) {
                document.getElementById('iosCard')?.classList.add('recommended');
                document.getElementById('iosBadge')?.classList.remove('d-none');
            }
        })();
    </script>
</body>
</html>
