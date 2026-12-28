<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <title>Offline - Arkle Homes Drive</title>
    <link rel="apple-touch-icon" href="/pwa/apple-touch-icon.png">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            background: linear-gradient(150deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: calc(24px + env(safe-area-inset-top, 0px)) 20px calc(24px + env(safe-area-inset-bottom, 0px));
        }
        .offline-card {
            background: rgba(30, 41, 59, 0.92);
            border: 1px solid #334155;
            border-radius: 18px;
            max-width: 420px;
            width: 100%;
            padding: 36px 26px;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.45);
        }
        .icon-wrap {
            width: 68px;
            height: 68px;
            border-radius: 18px;
            background: rgba(59, 130, 246, 0.16);
            color: #60a5fa;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 16px;
        }
        h1 { margin: 0 0 8px; font-size: 21px; }
        p { margin: 0 0 22px; color: #94a3b8; font-size: 14px; line-height: 1.5; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 12px 18px;
            border-radius: 12px;
            border: 0;
            background: #2563eb;
            color: #fff;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
        }
        .status {
            margin-top: 14px;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="offline-card">
        <div class="icon-wrap">📡</div>
        <h1>You're Offline</h1>
        <p>
            No internet connection detected. For your security, private company files are never stored offline in the browser cache.
        </p>
        <button class="btn" onclick="retryNow()">Try Reconnecting</button>
        <div class="status" id="netStatus">Waiting for internet connection...</div>
    </div>

    <script>
        function retryNow() {
            if (navigator.onLine) {
                window.location.href = '/drive';
            } else {
                document.getElementById('netStatus').textContent = 'Still offline. Check Wi-Fi or mobile data and try again.';
            }
        }
        window.addEventListener('online', () => {
            document.getElementById('netStatus').textContent = 'Connection restored! Reconnecting...';
            setTimeout(() => { window.location.href = '/drive'; }, 400);
        });
    </script>
</body>
</html>
