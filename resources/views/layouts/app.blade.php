<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'Company Drive') }}</title>
    @include('partials.pwa_head')

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-hover: #2563eb;
            --sidebar-width: 260px;
            --topbar-height: 64px;
            --bg-canvas: #f8fafc;
            --card-border: #e2e8f0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-canvas);
            color: #1e293b;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            background: #0f172a;
            color: #94a3b8;
            transition: all 0.3s ease;
            overflow-y: auto;
            border-right: 1px solid #1e293b;
        }

        .sidebar-brand {
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #ffffff;
            font-weight: 700;
            font-size: 1.15rem;
            text-decoration: none;
            border-bottom: 1px solid #1e293b;
        }

        .sidebar-brand i {
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .sidebar-menu {
            padding: 1rem 0.75rem;
            list-style: none;
            margin: 0;
        }

        .menu-header {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 0.75rem 0.75rem 0.25rem;
            font-weight: 600;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.85rem;
            color: #94a3b8;
            border-radius: 0.5rem;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.15s ease;
            margin-bottom: 0.2rem;
        }

        .sidebar-link:hover, .sidebar-link.active {
            background-color: #1e293b;
            color: #ffffff;
        }

        .sidebar-link.active {
            background-color: #2563eb;
            color: #ffffff;
        }

        .sidebar-link i {
            font-size: 1.15rem;
            width: 24px;
            text-align: center;
        }

        /* Main Content Layout */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        .topbar {
            height: var(--topbar-height);
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            position: sticky;
            top: 0;
            z-index: 1030;
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .content-area {
            padding: 1.75rem;
            flex: 1;
        }

        /* Card Enhancements */
        .card {
            border: 1px solid var(--card-border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            background: #ffffff;
        }

        .card-header {
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            padding: 1rem 1.25rem;
            font-weight: 600;
        }

        .stat-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .badge-role {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.35em 0.65em;
            border-radius: 9999px;
        }

        /* Responsive Mobile Sidebar */
        @media (max-width: 991.98px) {
            .sidebar {
                left: -100%;
            }
            .sidebar.show {
                left: 0;
            }
            .main-wrapper {
                margin-left: 0;
            }
        }
    </style>
    @yield('styles')
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="{{ Auth::user()->isSuperAdmin() ? route('admin.dashboard') : route('drive.index') }}" class="sidebar-brand">
            <i class="bi bi-hdd-network-fill"></i>
            <span>{{ config('app.name', 'Company Drive') }}</span>
        </a>

        <ul class="sidebar-menu">
            @if(Auth::user()->isSuperAdmin())
            <li class="menu-header">Overview</li>
            <li>
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->is('dashboard') || request()->is('/') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            @endif

            <li class="menu-header">Drive Storage</li>
            <li>
                <a href="{{ route('drive.index') }}" class="sidebar-link {{ request()->is('drive*') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open"></i>
                    <span>Company Drive</span>
                </a>
            </li>
            @if(Auth::user()->isSuperAdmin())
            <li>
                <a href="{{ route('recycle-bin.index') }}" class="sidebar-link {{ request()->is('recycle-bin*') ? 'active' : '' }}">
                    <i class="bi bi-trash3"></i>
                    <span>Recycle Bin</span>
                </a>
            </li>
            @endif
            <li class="pwa-hide-in-standalone">
                <a href="{{ route('mobile.download') }}" class="sidebar-link {{ request()->is('download-app*') ? 'active' : '' }}">
                    <i class="bi bi-phone"></i>
                    <span>Install Mobile App</span>
                </a>
            </li>

            @if(Auth::user()->isSuperAdmin())
            <li class="menu-header">Data Migration</li>
            <li>
                <a href="{{ route('imports.index') }}" class="sidebar-link {{ request()->is('imports*') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-in-down"></i>
                    <span>Google Takeout</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->isSuperAdmin())
            <li class="menu-header">Administration</li>
            @if(Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('users.manage'))
            <li>
                <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->is('users*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i>
                    <span>User Management</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('roles.manage'))
            <li>
                <a href="{{ route('roles.index') }}" class="sidebar-link {{ request()->is('roles*') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i>
                    <span>Roles & Permissions</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('settings.manage'))
            <li>
                <a href="{{ route('departments.index') }}" class="sidebar-link {{ request()->is('departments*') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i>
                    <span>Departments</span>
                </a>
            </li>
            @endif

            @if(Auth::user()->isSuperAdmin() || Auth::user()->hasPermission('audit.view'))
            <li>
                <a href="{{ route('audit.index') }}" class="sidebar-link {{ request()->is('audit-logs') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i>
                    <span>Activity Audit</span>
                </a>
            </li>
            <li>
                <a href="{{ route('audit.logins') }}" class="sidebar-link {{ request()->is('login-events') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i>
                    <span>Security Logins</span>
                </a>
            </li>
            @endif
            @endif
        </ul>

        <div class="p-3 mt-auto text-center border-top border-secondary-subtle" style="font-size: 0.75rem;">
            <div class="text-secondary mb-1">Hostinger Shared Ready</div>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                <i class="bi bi-check-circle me-1"></i> Private Storage
            </span>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Top Navbar -->
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-flex align-items-center text-muted small">
                    <i class="bi bi-shield-lock-fill text-primary me-2"></i>
                    <span>Enterprise Private Storage &bull; End-to-End Authorized</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <!-- Notifications Bell (Web Push & In-App Alerts) -->
                <button type="button" class="btn btn-sm btn-light border position-relative" data-bs-toggle="modal" data-bs-target="#pwaNotificationsModal" onclick="window.ArklePWA && window.ArklePWA.loadNotifications()" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <span id="pwaNotifDot" class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle d-none"></span>
                </button>
                <!-- Install Mobile App shortcut (hidden inside installed PWA) -->
                <a href="{{ route('mobile.download') }}" class="btn btn-sm btn-outline-dark d-none d-md-inline-flex align-items-center gap-1 pwa-hide-in-standalone" title="Install iPhone PWA / Android APK">
                    <i class="bi bi-phone"></i>
                    <span>Get App</span>
                </a>
                <!-- Quick Upload action in topbar -->
                <a href="{{ route('drive.index') }}" class="btn btn-sm btn-primary d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span>Files</span>
                </a>

                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.85rem;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="text-start d-none d-sm-block">
                            <div class="fw-semibold text-dark small" style="line-height: 1.2;">{{ Auth::user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ Auth::user()->roles->first()?->name ?? 'User' }}</div>
                        </div>
                        <i class="bi bi-chevron-down text-muted small ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold">{{ Auth::user()->name }}</div>
                            <div class="text-muted small">{{ Auth::user()->email }}</div>
                            <div class="mt-1">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                    {{ Auth::user()->roles->first()?->name ?? 'User' }}
                                </span>
                            </div>
                        </li>
                        <li><a class="dropdown-item py-2" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>My Profile & Security</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Mobile App Install Prompt Banner (Dismissible, auto-hidden inside installed PWA) -->
        <div id="installAppBanner" class="px-3 px-lg-4 pt-3 d-none pwa-hide-in-standalone">
            <div class="alert alert-primary border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0 py-2 px-3" role="alert">
                <div class="d-flex align-items-center gap-2 small" style="min-width: 0; flex: 1 1 200px;">
                    <i class="bi bi-phone-fill fs-5 text-primary flex-shrink-0"></i>
                    <span><strong>Get the Arkle Homes Drive App</strong> — Faster access with Face ID / Fingerprint &amp; Camera Upload.</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <a href="{{ route('mobile.download') }}" class="btn btn-sm btn-primary fw-semibold px-3">
                        <i class="bi bi-download me-1"></i> Install App
                    </a>
                    <button type="button" class="btn-close btn-sm" id="dismissInstallBanner" aria-label="Dismiss"></button>
                </div>
            </div>
        </div>

        <!-- Flash Messages -->
        <div class="px-3 px-lg-4 pt-3">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Please fix the following errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif
        </div>

        <!-- Content Area -->
        <main class="content-area">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="app-footer mt-auto py-3 px-4 bg-white border-top text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                &copy; {{ date('Y') }} <strong>Company Drive Management System</strong>. All rights reserved.
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3">
                <span>Storage: Private Disk</span>
                <span>PHP {{ PHP_VERSION }}</span>
                <span>Laravel {{ app()->version() }}</span>
            </div>
        </footer>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Mobile Bottom Navigation Bar (iPhone, iPad & Android Web App-Like Experience) -->
    <nav class="pwa-bottom-nav" aria-label="Mobile Navigation" style="grid-template-columns: repeat({{ Auth::user()->isSuperAdmin() ? 5 : 3 }}, 1fr);">
        @if(Auth::user()->isSuperAdmin())
        <a href="{{ route('admin.dashboard') }}" class="pwa-nav-item {{ request()->is('dashboard') || request()->is('/') ? 'active' : '' }}">
            <i class="bi bi-house-door{{ request()->is('dashboard') || request()->is('/') ? '-fill' : '' }}"></i>
            <span>Home</span>
        </a>
        @endif
        <a href="{{ route('drive.index') }}" class="pwa-nav-item {{ request()->is('drive*') ? 'active' : '' }}">
            <i class="bi bi-folder{{ request()->is('drive*') ? '-fill' : '' }}"></i>
            <span>Drive</span>
        </a>
        <button type="button" class="pwa-nav-item" data-bs-toggle="modal" data-bs-target="#pwaNotificationsModal" onclick="window.ArklePWA && window.ArklePWA.loadNotifications()">
            <span id="pwaNavNotifDot" class="pwa-nav-badge d-none"></span>
            <i class="bi bi-bell"></i>
            <span>Alerts</span>
        </button>
        @if(Auth::user()->isSuperAdmin())
        <a href="{{ route('recycle-bin.index') }}" class="pwa-nav-item {{ request()->is('recycle-bin*') ? 'active' : '' }}">
            <i class="bi bi-trash3"></i>
            <span>Bin</span>
        </a>
        @endif
        <a href="{{ route('profile') }}" class="pwa-nav-item {{ request()->is('profile*') ? 'active' : '' }}">
            <i class="bi bi-person{{ request()->is('profile*') ? '-fill' : '' }}"></i>
            <span>Account</span>
        </a>
    </nav>

    <!-- Notifications & Web Push Modal -->
    <div class="modal fade" id="pwaNotificationsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-bell-fill text-primary me-2"></i>Notifications</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-2 rounded-3 bg-light border">
                        <button type="button" class="btn btn-sm btn-primary" id="pwaEnablePushBtn">
                            <i class="bi bi-bell me-1"></i> Enable Push Alerts
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="pwaMarkAllReadBtn">
                            Mark all read
                        </button>
                    </div>
                    <div id="pwaPushFeedback" class="alert alert-info py-2 px-3 small d-none mb-3"></div>

                    <div id="pwaNotifList" class="list-group list-group-flush mb-3">
                        <div class="text-center text-muted small py-3">Loading notifications...</div>
                    </div>

                    @if(Auth::user()->isSuperAdmin())
                    <form action="{{ route('pwa.admin.announce') }}" method="POST" class="border-top pt-3 mt-2">
                        @csrf
                        <div class="fw-semibold small mb-2"><i class="bi bi-megaphone text-warning me-1"></i>Send Admin Announcement</div>
                        <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Announcement title" required maxlength="120">
                        <textarea name="body" class="form-control form-control-sm mb-2" rows="2" placeholder="Message for all employees..." required maxlength="500"></textarea>
                        <button type="submit" class="btn btn-sm btn-dark w-100">Send to All Active Users</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pwa/pwa.js"></script>
    <script src="/pwa/pdf-viewer.js"></script>

    <script>
        // Sidebar Toggle for Mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        function setSidebarOpen(open) {
            if (!sidebar) return;
            sidebar.classList.toggle('show', open);
            sidebarBackdrop?.classList.toggle('show', open);
        }
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                setSidebarOpen(!sidebar.classList.contains('show'));
            });
            sidebarBackdrop?.addEventListener('click', () => setSidebarOpen(false));
            document.addEventListener('click', (e) => {
                if (window.innerWidth < 992 && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    setSidebarOpen(false);
                }
            });
        }

        // Global AJAX CSRF header & Base URL setup (Supports subdirectories like /Company Drive Management System/public)
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const appBaseUrl = "{{ rtrim(url('/'), '/') }}";
        window.appUrl = function(path) {
            if (!path.startsWith('/')) path = '/' + path;
            return appBaseUrl + path;
        };

        // Dismissible Install Mobile App Banner (auto-hidden when already running as installed PWA)
        (function () {
            const banner = document.getElementById('installAppBanner');
            const dismissBtn = document.getElementById('dismissInstallBanner');
            if (!banner) return;
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            if (!isStandalone && !localStorage.getItem('ahd_hide_install_banner')) {
                banner.classList.remove('d-none');
            }
            dismissBtn?.addEventListener('click', () => {
                localStorage.setItem('ahd_hide_install_banner', '1');
                banner.classList.add('d-none');
            });

            document.getElementById('pwaEnablePushBtn')?.addEventListener('click', async () => {
                const fb = document.getElementById('pwaPushFeedback');
                if (!window.ArklePWA) return;
                const res = await window.ArklePWA.subscribeWebPush();
                if (fb) {
                    fb.classList.remove('d-none');
                    fb.textContent = res.message;
                }
            });

            document.getElementById('pwaMarkAllReadBtn')?.addEventListener('click', async () => {
                await fetch(appUrl('/pwa/notifications/read'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                });
                window.ArklePWA?.loadNotifications();
            });
        })();
    </script>

    @yield('scripts')
</body>
</html>
