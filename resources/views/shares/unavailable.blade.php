<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title }} - {{ config('app.name', 'Arkle Homes Drive') }}</title>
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
        .status-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            max-width: 460px;
            width: 100%;
            padding: 40px 28px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
        }
    </style>
</head>
<body>
    <div class="status-card">
        <div class="mb-3">
            @if(($statusCode ?? 404) === 410)
                <i class="bi bi-clock-history text-warning" style="font-size: 3.75rem;"></i>
            @elseif(($statusCode ?? 404) === 403)
                <i class="bi bi-shield-x text-danger" style="font-size: 3.75rem;"></i>
            @else
                <i class="bi bi-link-45deg text-secondary" style="font-size: 4rem;"></i>
            @endif
        </div>
        <h4 class="fw-bold text-white mb-2">{{ $title }}</h4>
        <p class="text-secondary small mb-0">{{ $message }}</p>
        <div class="mt-4 pt-3 border-top text-secondary" style="border-color: #334155 !important; font-size: 0.72rem;">
            <i class="bi bi-hdd-network-fill text-primary me-1"></i>{{ config('app.name', 'Arkle Homes Drive') }}
        </div>
    </div>
</body>
</html>
