<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>{{ $fileName }} - Shared File</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/pwa/pwa.css" rel="stylesheet">
    <style>
        :root {
            --header-h: 64px;
            --bg-dark: #0f172a;
            --surface: #1e293b;
            --border: #334155;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: var(--bg-dark);
            color: #f8fafc;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            display: flex;
            flex-direction: column;
        }
        .share-header {
            min-height: var(--header-h);
            background: rgba(15, 23, 42, 0.96);
            border-bottom: 1px solid var(--border);
            padding: calc(10px + env(safe-area-inset-top, 0px)) calc(14px + env(safe-area-inset-right, 0px)) 10px calc(14px + env(safe-area-inset-left, 0px));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: nowrap;
            position: sticky;
            top: 0;
            z-index: 20;
            backdrop-filter: blur(8px);
        }
        .brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex-shrink: 0;
        }
        .file-meta-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .preview-stage {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            width: 100%;
        }
        .preview-stage.flush {
            padding: 0;
        }
        .pdf-frame {
            width: 100%;
            height: calc(100vh - var(--header-h) - 2px);
            min-height: 480px;
            border: 0;
            background: #ffffff;
            display: block;
        }
        .image-preview {
            max-width: 100%;
            max-height: calc(100vh - var(--header-h) - 56px);
            object-fit: contain;
            border-radius: 8px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
            cursor: zoom-in;
            transition: transform 0.2s ease;
        }
        .image-preview.zoomed {
            max-height: none;
            max-width: none;
            cursor: zoom-out;
        }
        .video-preview {
            width: 100%;
            max-width: 1120px;
            max-height: calc(100vh - var(--header-h) - 56px);
            border-radius: 10px;
            background: #000;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.5);
        }
        .info-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            max-width: 560px;
            width: 100%;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.5);
        }
        .text-preview-wrap {
            width: 100%;
            max-width: 1040px;
            background: #111827;
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.5);
        }
        .text-preview-body {
            margin: 0;
            padding: 20px;
            max-height: calc(100vh - var(--header-h) - 110px);
            overflow: auto;
            color: #e2e8f0;
            font-size: 0.85rem;
            line-height: 1.55;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            white-space: pre-wrap;
            word-break: break-word;
            text-align: left;
        }
        .share-footer {
            background: rgba(15, 23, 42, 0.9);
            border-top: 1px solid #1e293b;
            padding: 10px 16px;
            font-size: 0.75rem;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        @media (max-width: 576px) {
            .share-header { padding: calc(8px + env(safe-area-inset-top, 0px)) 10px 8px; flex-wrap: wrap; }
            .file-title { font-size: 0.88rem; }
            .pdf-frame { height: calc(100dvh - 120px); min-height: 360px; }
            .info-card { padding: 24px 18px; }
            .preview-stage { padding: 10px; }
            .share-footer { padding-bottom: calc(10px + env(safe-area-inset-bottom, 0px)); }
        }
    </style>
</head>
<body @if(!$allowDownload) oncontextmenu="return false;" @endif>
    <!-- Standalone Minimal Header -->
    <header class="share-header">
        <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
            <span class="brand-mark" title="{{ config('app.name', 'Arkle Homes Drive') }}">
                <i class="bi bi-hdd-network-fill fs-6"></i>
            </span>
            <div class="text-truncate" style="min-width: 0;">
                <div class="fw-semibold text-white text-truncate file-title" title="{{ $fileName }}">
                    {{ $fileName }}
                </div>
                <div class="file-meta-bar">
                    <span>{{ $fileExtension }}</span>
                    <span>&bull;</span>
                    <span>{{ $fileSize }}</span>
                    @if($isPasswordProtected)
                        <span>&bull;</span>
                        <span class="text-info"><i class="bi bi-lock-fill me-1"></i>Protected</span>
                    @endif
                    @if($expiresAtHuman)
                        <span>&bull;</span>
                        <span class="text-warning"><i class="bi bi-clock me-1"></i>Expires {{ $expiresAtHuman }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            @if($allowDownload && $downloadUrl)
                <a href="{{ $downloadUrl }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-3">
                    <i class="bi bi-download"></i>
                    <span>Download</span>
                </a>
            @else
                <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary px-2 py-2 fw-normal">
                    <i class="bi bi-eye me-1"></i>View Only
                </span>
            @endif
        </div>
    </header>

    <!-- Preview Stage -->
    <main class="preview-stage {{ in_array($previewType, ['pdf', 'html']) ? 'flush' : '' }}">
        @if($previewType === 'image')
            <img src="{{ $streamUrl }}"
                 alt="{{ $fileName }}"
                 class="image-preview"
                 id="sharedImagePreview"
                 onclick="this.classList.toggle('zoomed')"
                 @if(!$allowDownload) draggable="false" @endif>
            <div class="text-secondary small mt-2">
                <i class="bi bi-zoom-in me-1"></i>Tap or click image to toggle full size
            </div>

        @elseif($previewType === 'pdf')
            <div class="w-100" id="publicPdfViewerRoot" style="min-height: calc(100dvh - 120px);"></div>

        @elseif($previewType === 'video')
            <video src="{{ $streamUrl }}"
                   class="video-preview"
                   controls
                   playsinline
                   preload="metadata"
                   @if(!$allowDownload) controlsList="nodownload" disablePictureInPicture @endif>
                Your browser does not support video playback.
            </video>

        @elseif($previewType === 'audio')
            <div class="info-card">
                <div class="mb-3">
                    <i class="bi bi-file-earmark-music text-info" style="font-size: 4rem;"></i>
                </div>
                <h5 class="fw-bold text-white mb-1 text-break">{{ $fileName }}</h5>
                <p class="text-secondary small mb-4">{{ $fileExtension }} &bull; {{ $fileSize }}</p>
                <audio src="{{ $streamUrl }}"
                       controls
                       class="w-100"
                       @if(!$allowDownload) controlsList="nodownload" @endif>
                    Your browser does not support audio playback.
                </audio>
            </div>

        @elseif($previewType === 'text')
            <div class="text-preview-wrap">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom" style="border-color: #334155 !important; background: #1e293b;">
                    <span class="small text-secondary font-monospace text-truncate">{{ $fileName }}</span>
                    <span class="badge bg-dark text-secondary border border-secondary">{{ $fileExtension }}</span>
                </div>
                <pre class="text-preview-body">{{ $textPreview }}</pre>
                @if($textTruncated)
                    <div class="px-3 py-2 small text-warning border-top" style="border-color: #334155 !important; background: #1e293b;">
                        <i class="bi bi-info-circle me-1"></i>Preview truncated to the first 256 KB.
                        @if($allowDownload && $downloadUrl)
                            <a href="{{ $downloadUrl }}" class="text-info text-decoration-underline ms-1">Download full file</a>
                        @endif
                    </div>
                @endif
            </div>

        @elseif($previewType === 'html')
            <iframe src="{{ $streamUrl }}"
                    sandbox=""
                    class="pdf-frame"
                    title="{{ $fileName }}"></iframe>

        @elseif($previewType === 'empty')
            <div class="info-card">
                <div class="mb-3">
                    <i class="bi bi-file-earmark-x text-warning" style="font-size: 4rem;"></i>
                </div>
                <h5 class="fw-bold text-white mb-2 text-break">{{ $fileName }}</h5>
                <p class="text-secondary small mb-0">
                    This shared file is empty (0 Bytes) and cannot be previewed.
                </p>
            </div>

        @else
            <div class="info-card">
                <div class="mb-3">
                    <i class="bi {{ $iconClass }}" style="font-size: 4.25rem;"></i>
                </div>
                <h5 class="fw-bold text-white mb-2 text-break">{{ $fileName }}</h5>
                <p class="text-secondary small mb-4">
                    {{ $fileExtension }} &bull; {{ $fileSize }}<br>
                    In-browser preview is not available for this file format.
                </p>
                @if($allowDownload && $downloadUrl)
                    <a href="{{ $downloadUrl }}" class="btn btn-primary px-4">
                        <i class="bi bi-download me-2"></i>Download File
                    </a>
                @else
                    <div class="badge bg-secondary bg-opacity-25 text-light border border-secondary px-3 py-2 fw-normal">
                        <i class="bi bi-shield-lock me-1"></i>Downloads are disabled by the file owner
                    </div>
                @endif
            </div>
        @endif
    </main>

    <!-- Minimal Privacy Footer -->
    <footer class="share-footer">
        <span><i class="bi bi-shield-check text-success me-1"></i>Shared via {{ config('app.name', 'Arkle Homes Drive') }}</span>
        <span>{{ $allowDownload ? 'Preview & Download Enabled' : 'Preview Only (Download Disabled)' }}</span>
    </footer>
    @if($previewType === 'pdf')
    <script src="/pwa/pdf-viewer.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.getElementById('publicPdfViewerRoot');
            if (root && window.ArklePdfViewer) {
                window.ArklePdfViewer.render(root, @json($streamUrl), {
                    filename: @json($fileName),
                    allowDownload: {{ $allowDownload ? 'true' : 'false' }},
                    maxHeightCss: 'calc(100dvh - 150px)',
                    fallbackHeightCss: 'calc(100dvh - 150px)',
                });
            }
        });
    </script>
    @endif
</body>
</html>
