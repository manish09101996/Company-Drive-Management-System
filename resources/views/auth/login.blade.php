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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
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
            padding: 2.5rem 2rem 2rem;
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

        <div class="p-4 p-sm-5">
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
    <div class="modal fade" id="iphoneInstallModal" tabindex="-1" aria-hidden="true">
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
                            <div class="text-muted" style="font-size: 0.72rem;">No App Store &bull; No Apple Developer Fee &bull; Never Expires</div>
                        </div>
                    </div>
                    <ol class="small text-dark ps-3 mb-3" style="line-height: 1.8;">
                        <li>Open this website in <strong>Safari</strong> on your iPhone or iPad.</li>
                        <li>Tap the <strong>Share</strong> button (<i class="bi bi-box-arrow-up text-primary"></i>) at the bottom of Safari.</li>
                        <li>Scroll down and tap <strong>Add to Home Screen</strong> (<i class="bi bi-plus-square text-primary"></i>).</li>
                        <li>Tap <strong>Add</strong> in the top-right corner.</li>
                        <li>Open <strong>Arkle Drive</strong> from your Home Screen — it runs full-screen like a native app!</li>
                    </ol>
                    <div class="alert alert-info py-2 px-3 small mb-0">
                        <i class="bi bi-bell-fill me-1"></i> After opening from your Home Screen on <strong>iOS 16.4+</strong>, you can also enable Push Notifications inside the app.
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="{{ route('mobile.download') }}" class="btn btn-sm btn-outline-primary">Full Guide</a>
                    <button type="button" class="btn btn-sm btn-primary px-4" data-bs-dismiss="modal">Got it</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pwa/pwa.js"></script>
</body>
</html>
