<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Sign In - {{ config('app.name', 'Company Drive') }}</title>
    @include('partials.pwa_head')
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: calc(1rem + env(safe-area-inset-top, 0px)) 0.875rem calc(1rem + env(safe-area-inset-bottom, 0px));
        }

        .auth-card {
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .brand-header {
            background: #0f172a;
            color: #ffffff;
            padding: 1.75rem 1.25rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid #334155;
        }

        .brand-icon {
            width: 56px;
            height: 56px;
            background: #2563eb;
            color: #ffffff;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="brand-header">
            <div class="brand-icon">
                <i class="bi bi-hdd-network-fill"></i>
            </div>
            <h4 class="fw-bold mb-1">Arkle Homes Drive</h4>
            <p class="text-secondary small mb-0">Document Management & Google Takeout Import Center</p>
        </div>

        <div class="p-3 p-sm-5">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <div class="fw-bold mb-1">Authentication Error</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold text-secondary">Work Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="name@arklehomes.com.au">
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" required placeholder="••••••••">
                    </div>
                </div>

                <div class="mb-4 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" checked>
                    <label class="form-check-label small text-secondary" for="remember">Keep me signed in on this device</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Drive
                </button>
            </form>

            <!-- Mobile App Install Options (Hidden automatically inside installed PWA) -->
            <div class="mt-4 p-3 rounded-3 border bg-light text-center pwa-hide-in-standalone">
                <div class="fw-semibold small text-dark mb-1">
                    <i class="bi bi-phone-fill text-primary me-1"></i> Install Mobile App
                </div>
                <div class="text-muted mb-2" style="font-size: 0.72rem;">
                    Android APK &amp; iPhone / iPad App — no App Store required
                </div>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="{{ route('mobile.download.android') }}" class="btn btn-sm btn-outline-success fw-semibold px-3" id="loginAndroidBtn">
                        <i class="bi bi-android2 me-1"></i> Android APK
                    </a>
                    <button type="button" class="btn btn-sm btn-dark fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#iphoneInstallModal" id="loginIphoneBtn">
                        <i class="bi bi-apple me-1"></i> Install on iPhone
                    </button>
                    <button type="button" class="btn btn-sm btn-primary fw-semibold px-3 d-none" id="loginNativeInstallBtn">
                        <i class="bi bi-download me-1"></i> Quick Install App
                    </button>
                </div>
                <div class="mt-2">
                    <a href="{{ route('mobile.download') }}" class="small text-primary text-decoration-none fw-semibold" style="font-size: 0.74rem;">
                        View full install guide &rarr;
                    </a>
                </div>
            </div>

            <div class="mt-3 pt-3 border-top text-center text-muted small" style="font-size: 0.75rem;">
                <i class="bi bi-shield-lock-fill text-success me-1"></i> End-to-end authorized enterprise storage
            </div>
        </div>
    </div>

    <!-- iPhone / iPad PWA Installation Instructions Modal -->
    <div class="modal fade pwa-hide-in-standalone" id="iphoneInstallModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-dark text-white rounded-top-4">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-apple me-2"></i>Install on iPhone &amp; iPad</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3 p-2 rounded-3 bg-light border">
                        <img src="/pwa/apple-touch-icon.png" alt="Arkle Homes Drive" width="48" height="48" class="rounded-3 shadow-sm">
                        <div>
                            <div class="fw-bold small text-dark">Arkle Homes Drive</div>
                            <div class="text-muted" style="font-size: 0.72rem;">No App Store &bull; No Apple Fee &bull; Never Expires</div>
                        </div>
                    </div>

                    <div id="iosNonSafariAlert" class="alert alert-warning py-2 px-3 small d-none mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-compass me-1"></i>Open in Safari to install</div>
                        <div class="mb-2">You appear to be using an in-app or non-Safari browser. Copy this link and open it in <strong>Safari</strong>.</div>
                        <button type="button" class="btn btn-sm btn-warning fw-semibold" id="copyUrlForSafariBtn">
                            <i class="bi bi-clipboard me-1"></i> Copy Website Link
                        </button>
                    </div>

                    <div class="d-flex flex-column gap-2 mb-3">
                        <div class="pwa-step-card">
                            <span class="pwa-step-icon share-pulse"><i class="bi bi-box-arrow-up"></i></span>
                            <div class="small">
                                <div class="fw-bold text-dark">1. Tap the Safari Share Icon</div>
                                <div class="text-muted" id="iosShareLocationText" style="font-size: 0.75rem;">Located at the bottom toolbar of Safari.</div>
                            </div>
                        </div>
                        <div class="pwa-step-card">
                            <span class="pwa-step-icon bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-plus-square"></i></span>
                            <div class="small">
                                <div class="fw-bold text-dark">2. Tap "Add to Home Screen"</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Scroll down inside the Share menu and choose it.</div>
                            </div>
                        </div>
                        <div class="pwa-step-card">
                            <span class="pwa-step-icon bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2-circle"></i></span>
                            <div class="small">
                                <div class="fw-bold text-dark">3. Tap "Add" &amp; Launch</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Open <strong>Arkle Drive</strong> full-screen from your Home Screen.</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 small mb-0">
                        <i class="bi bi-bell-fill me-1"></i> On <strong>iOS 16.4+</strong>, you can enable Push Notifications after launching from your Home Screen.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-between">
                    <button type="button" class="btn btn-sm btn-link text-muted text-decoration-none px-0" id="iosDismissForeverBtn" data-bs-dismiss="modal">Don't show automatically</button>
                    <div class="d-flex gap-2">
                        <a href="{{ route('mobile.download') }}" class="btn btn-sm btn-outline-primary">Full Guide</a>
                        <button type="button" class="btn btn-sm btn-primary px-4" data-bs-dismiss="modal">Got it</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Subtle Safari Share Icon Pointer (shown only with the guide modal on iPhone/iPad) -->
    <div id="iosSafariPointer" class="pwa-safari-pointer pwa-hide-in-standalone" aria-hidden="true">
        <i class="bi bi-box-arrow-up text-info"></i>
        <span id="iosSafariPointerText">Tap Share below</span>
        <i class="bi bi-arrow-down text-info" id="iosSafariPointerArrow"></i>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pwa/pwa.js"></script>
    <script>
        (function () {
            const pwa = window.ArklePWA;
            if (!pwa || pwa.isStandalone) return;

            const modalEl = document.getElementById('iphoneInstallModal');
            const pointerEl = document.getElementById('iosSafariPointer');
            const shareLocEl = document.getElementById('iosShareLocationText');
            const nonSafariAlert = document.getElementById('iosNonSafariAlert');
            const nativeBtn = document.getElementById('loginNativeInstallBtn');

            // Update instructions specifically for iPad vs iPhone
            if (pwa.isIPad && shareLocEl) {
                shareLocEl.textContent = 'Located in the top-right toolbar of Safari on iPad.';
            }
            if (pwa.isIOS && !pwa.isIOSSafari && nonSafariAlert) {
                nonSafariAlert.classList.remove('d-none');
            }

            // Copy URL helper for non-Safari iOS users
            document.getElementById('copyUrlForSafariBtn')?.addEventListener('click', function () {
                const url = window.location.origin + '/login';
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(url).then(() => { this.textContent = 'Copied! Open in Safari'; });
                } else {
                    prompt('Copy and open in Safari:', url);
                }
            });

            // Show pointer toward Safari Share button while the modal is open
            if (modalEl && pointerEl) {
                modalEl.addEventListener('shown.bs.modal', () => {
                    if (pwa.isIPad) {
                        pointerEl.className = 'pwa-safari-pointer pwa-hide-in-standalone show-ipad';
                        document.getElementById('iosSafariPointerText').textContent = 'Tap Share at top-right';
                        document.getElementById('iosSafariPointerArrow').className = 'bi bi-arrow-up text-info';
                    } else if (pwa.isIOS) {
                        pointerEl.className = 'pwa-safari-pointer pwa-hide-in-standalone show-iphone';
                        document.getElementById('iosSafariPointerText').textContent = 'Tap Share below';
                        document.getElementById('iosSafariPointerArrow').className = 'bi bi-arrow-down text-info';
                    }
                });
                modalEl.addEventListener('hidden.bs.modal', () => {
                    pointerEl.className = 'pwa-safari-pointer pwa-hide-in-standalone';
                    // Remember dismissal so we don't repeatedly disturb the user on future visits
                    pwa.dismissIosGuide();
                });
            }

            document.getElementById('iosDismissForeverBtn')?.addEventListener('click', () => pwa.dismissIosGuide());

            // Auto-open the Add to Home Screen guide on FIRST visit for iPhone/iPad users only
            if (pwa.isIOS && !pwa.hasDismissedIosGuide() && modalEl) {
                setTimeout(() => {
                    if (!pwa.isStandalone) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                }, 700);
            }

            // Show native browser install prompt button when supported (Android Chrome / Desktop Chrome / Edge)
            function showNativeInstallIfReady() {
                if (pwa.deferredInstallPrompt && !pwa.isStandalone && nativeBtn) {
                    nativeBtn.classList.remove('d-none');
                }
            }
            window.addEventListener('arkle-pwa-install-available', showNativeInstallIfReady);
            showNativeInstallIfReady();

            nativeBtn?.addEventListener('click', async () => {
                const res = await pwa.promptNativeInstall();
                if (res.outcome === 'accepted') {
                    nativeBtn.classList.add('d-none');
                }
            });
        })();
    </script>
</body>
</html>
