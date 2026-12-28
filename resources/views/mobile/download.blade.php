<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Install App - {{ $appName }}</title>
    @include('partials.pwa_head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 65%, #1e3a8a 100%);
            min-height: 100dvh;
            color: #0f172a;
            padding: calc(16px + env(safe-area-inset-top, 0px)) 12px calc(28px + env(safe-area-inset-bottom, 0px));
        }
        .install-wrap { max-width: 780px; margin: 0 auto; }
        .hero-card {
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }
        .hero-head {
            background: #0f172a;
            color: #fff;
            padding: 26px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .app-logo-img {
            width: 62px;
            height: 62px;
            border-radius: 14px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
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
        .step-num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #0f172a;
            color: #fff;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>
</head>
<body>
    <div class="install-wrap">
        <div class="hero-card">
            <div class="hero-head">
                <div class="d-flex align-items-center gap-3">
                    <img src="/pwa/apple-touch-icon.png" alt="{{ $appName }}" class="app-logo-img">
                    <div>
                        <h4 class="fw-bold mb-1">{{ $appName }}</h4>
                        <div class="small text-secondary">
                            v{{ $version }} &bull; iPhone PWA &amp; Android APK
                        </div>
                    </div>
                </div>
                <a href="{{ auth()->check() ? route('drive.index') : route('login') }}" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-arrow-left me-1"></i>{{ auth()->check() ? 'Back to Drive' : 'Back to Login' }}
                </a>
            </div>

            <div class="p-3 p-sm-4">
                @if(session('error'))
                    <div class="alert alert-warning small d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                <div id="installedNotice" class="alert alert-success d-none mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="small">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            <strong>Arkle Homes Drive is installed on this device!</strong> You're running in standalone full-screen mode.
                        </div>
                        @auth
                            <button type="button" class="btn btn-sm btn-success fw-semibold" id="enablePushHereBtn">
                                <i class="bi bi-bell-fill me-1"></i> Enable Push Alerts
                            </button>
                        @endauth
                    </div>
                    <div id="pushStatusMsg" class="small mt-2 d-none"></div>
                </div>

                <p class="text-muted small mb-4">
                    Choose your device below to install <strong>{{ $appName }}</strong>. Neither option requires the public App Store or Play Store.
                </p>

                <div class="row g-3 mb-4">
                    <!-- iPhone / iPad PWA Card -->
                    <div class="col-md-6">
                        <div class="platform-card" id="iosCard">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-apple fs-3 text-dark"></i>
                                    <h6 class="fw-bold mb-0">iPhone / iPad</h6>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none" id="iosBadge">Recommended</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">No App Store</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">No Apple Fee</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">Never Expires</span>
                            </div>
                            <p class="small text-muted mb-3">
                                Install as a full-screen Progressive Web App (PWA) straight from Safari — auto-updates forever with no 7-day expiry.
                            </p>

                            <button type="button" class="btn btn-dark w-100 fw-semibold mb-3" data-bs-toggle="modal" data-bs-target="#iosStepsModal">
                                <i class="bi bi-phone me-1"></i> Install on iPhone / iPad
                            </button>

                            <div class="d-flex flex-column gap-2 small text-muted" style="font-size: 0.78rem;">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num">1</span>
                                    <span>Open this page in <strong>Safari</strong> on iPhone or iPad.</span>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num">2</span>
                                    <span>Tap <strong>Share</strong> (<i class="bi bi-box-arrow-up text-primary"></i>) → <strong>Add to Home Screen</strong>.</span>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num">3</span>
                                    <span>Tap <strong>Add</strong> and launch <strong>Arkle Drive</strong> from your Home Screen.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Android APK Card (Unchanged!) -->
                    <div class="col-md-6">
                        <div class="platform-card" id="androidCard">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-android2 fs-3 text-success"></i>
                                    <h6 class="fw-bold mb-0">Android App</h6>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-none" id="androidBadge">Recommended</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">Native APK</span>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">Android 8.0+</span>
                            </div>
                            <p class="small text-muted mb-3">
                                Direct private APK installer for Android phones &amp; tablets.
                                @if($android['size'])
                                    <span class="d-block mt-1 fw-semibold text-dark">Size: {{ $android['size'] }}</span>
                                @endif
                            </p>

                            @if($android['available'])
                                <a href="{{ $android['download_url'] }}" class="btn btn-success w-100 fw-semibold mb-3">
                                    <i class="bi bi-download me-1"></i> Download Android APK
                                </a>
                            @else
                                <button type="button" class="btn btn-secondary w-100 mb-3" disabled>
                                    <i class="bi bi-clock me-1"></i> APK Pending Upload
                                </button>
                            @endif

                            <div class="d-flex flex-column gap-2 small text-muted" style="font-size: 0.78rem;">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num bg-success">1</span>
                                    <span>Tap <strong>Download Android APK</strong> above.</span>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num bg-success">2</span>
                                    <span>Open <code>ArkleHomesDrive.apk</code> &amp; allow <strong>Install unknown apps</strong>.</span>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <span class="step-num bg-success">3</span>
                                    <span>Sign in once and enable <strong>Fingerprint / Face Unlock</strong>.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Features Summary -->
                <div class="rounded-3 border bg-light p-3">
                    <div class="fw-semibold small mb-2 text-dark"><i class="bi bi-stars text-primary me-1"></i>Key Features</div>
                    <div class="row g-2 small text-muted" style="font-size: 0.78rem;">
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Full-Screen App Mode</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Camera &amp; Photo Upload</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Persistent Login</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Public File Sharing</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Web Push (iOS 16.4+)</div>
                        <div class="col-6 col-md-4"><i class="bi bi-check-circle-fill text-success me-1"></i>Auto Updates Forever</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Step-by-Step iPhone/iPad Installation Modal -->
    <div class="modal fade" id="iosStepsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-dark text-white rounded-top-4">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-apple me-2"></i>Add Arkle Homes Drive to Home Screen</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <ol class="small text-dark ps-3 mb-3" style="line-height: 1.85;">
                        <li>Make sure you opened <strong>{{ url('/') }}</strong> in <strong>Safari</strong> (not Chrome/Instagram in-app browser).</li>
                        <li>Tap the <strong>Share</strong> icon (<i class="bi bi-box-arrow-up text-primary"></i>) at the bottom toolbar (top toolbar on iPad).</li>
                        <li>Scroll down and tap <strong>Add to Home Screen</strong> (<i class="bi bi-plus-square text-primary"></i>).</li>
                        <li>Confirm the name <strong>Arkle Drive</strong> and tap <strong>Add</strong>.</li>
                        <li>Close Safari and tap the <strong>Arkle Drive</strong> icon on your Home Screen.</li>
                        <li>Sign in once — you'll stay signed in across app restarts!</li>
                    </ol>
                    <div class="alert alert-info py-2 px-3 small mb-0">
                        <i class="bi bi-shield-check me-1"></i> Works permanently with <strong>no 7-day expiry</strong>, no certificates, and automatic updates whenever the website updates.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-primary w-100 fw-semibold" data-bs-dismiss="modal">Done</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pwa/pwa.js"></script>
    <script>
        (function () {
            const pwa = window.ArklePWA;
            const isStandalone = pwa ? pwa.isStandalone : (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true);

            if (isStandalone) {
                document.getElementById('installedNotice')?.classList.remove('d-none');
                document.querySelectorAll('.platform-card button, .platform-card a').forEach((el) => {
                    el.classList.add('pwa-hide-in-standalone');
                });
            }

            if (pwa?.isAndroid || /android/i.test(navigator.userAgent || '')) {
                document.getElementById('androidCard')?.classList.add('recommended');
                document.getElementById('androidBadge')?.classList.remove('d-none');
            } else if (pwa?.isIOS || /iphone|ipad|ipod/i.test(navigator.userAgent || '')) {
                document.getElementById('iosCard')?.classList.add('recommended');
                document.getElementById('iosBadge')?.classList.remove('d-none');
            }

            document.getElementById('enablePushHereBtn')?.addEventListener('click', async () => {
                const msgEl = document.getElementById('pushStatusMsg');
                const res = await window.ArklePWA.subscribeWebPush();
                if (msgEl) {
                    msgEl.classList.remove('d-none');
                    msgEl.textContent = res.message;
                }
            });
        })();
    </script>
</body>
</html>
