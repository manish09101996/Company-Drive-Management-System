<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>Protected File - {{ config('app.name', 'Arkle Homes Drive') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: calc(16px + env(safe-area-inset-top, 0px)) 14px calc(16px + env(safe-area-inset-bottom, 0px));
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .gate-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            max-width: 440px;
            width: 100%;
            padding: 36px 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
        }
        .lock-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            margin-bottom: 16px;
        }
        .form-control-dark {
            background: #0f172a;
            border: 1px solid #475569;
            color: #f8fafc;
        }
        .form-control-dark:focus {
            background: #0f172a;
            border-color: #3b82f6;
            color: #fff;
            box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.2);
        }
        .form-control-dark::placeholder {
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="gate-card text-center">
        <div class="lock-circle">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h5 class="fw-bold text-white mb-1">Password Required</h5>
        <p class="text-secondary small mb-3">
            Enter the passcode provided by the owner to view this shared file.
        </p>

        <div class="rounded-3 p-3 mb-4 text-start d-flex align-items-center gap-3" style="background: #0f172a; border: 1px solid #334155;">
            <i class="bi {{ $iconClass }} fs-3 flex-shrink-0"></i>
            <div class="text-truncate">
                <div class="fw-semibold text-white small text-truncate">{{ $fileName }}</div>
                <div class="text-secondary" style="font-size: 0.72rem;">
                    {{ $fileSize }}
                    @if($expiresAtHuman)
                        &bull; Expires {{ $expiresAtHuman }}
                    @endif
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small text-start mb-3">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first('password') }}
            </div>
        @endif

        <form action="{{ route('public.share.unlock', ['token' => $token]) }}" method="POST" class="text-start">
            @csrf
            <div class="mb-3">
                <label for="sharePassword" class="form-label small text-secondary fw-semibold">Share Passcode</label>
                <input type="password"
                       id="sharePassword"
                       name="password"
                       class="form-control form-control-dark"
                       placeholder="Enter passcode"
                       autocomplete="off"
                       required
                       autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-unlock-fill me-1"></i> Unlock File
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-secondary" style="border-color: #334155 !important; font-size: 0.72rem;">
            <i class="bi bi-hdd-network-fill text-primary me-1"></i>{{ config('app.name', 'Arkle Homes Drive') }}
        </div>
    </div>
</body>
</html>
