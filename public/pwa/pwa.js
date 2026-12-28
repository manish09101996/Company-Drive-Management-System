/* Arkle Homes Drive — Production PWA Runtime
 * Handles: standalone detection, service worker updates (upload-safe),
 * offline/online detection, pull-to-refresh, logout cleanup, and Web Push.
 */
(function () {
  'use strict';

  const ua = navigator.userAgent || '';
  const isIPad = /ipad/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isIPhone = /iphone|ipod/i.test(ua);
  const isIOS = isIPhone || isIPad;
  const isAndroid = /android/i.test(ua);
  const isIOSSafari = isIOS && /safari/i.test(ua) && !/crios|fxios|edgios|opios|fban|fbav|instagram|whatsapp/i.test(ua);

  const isStandalone =
    window.matchMedia('(display-mode: standalone)').matches ||
    window.navigator.standalone === true;

  if (isStandalone) {
    document.documentElement.classList.add('is-pwa-standalone');
  }

  // Listen if app transitions to standalone display mode
  try {
    window.matchMedia('(display-mode: standalone)').addEventListener('change', (e) => {
      if (e.matches) {
        window.ArklePWA.isStandalone = true;
        document.documentElement.classList.add('is-pwa-standalone');
      }
    });
  } catch {}

  const DISMISS_KEYS = {
    IOS_MODAL: 'ahd_ios_install_dismissed',
    BANNER: 'ahd_hide_install_banner',
  };

  // Expose helper for templates & install buttons
  window.ArklePWA = {
    isStandalone: isStandalone,
    isIOS: isIOS,
    isIPhone: isIPhone,
    isIPad: isIPad,
    isIOSSafari: isIOSSafari,
    isAndroid: isAndroid,
    deferredInstallPrompt: null,
    waitingWorker: null,
    vapidPublicKey: null,
    hasDismissedIosGuide: function () {
      try {
        return localStorage.getItem(DISMISS_KEYS.IOS_MODAL) === '1';
      } catch {
        return false;
      }
    },
    dismissIosGuide: function () {
      try {
        localStorage.setItem(DISMISS_KEYS.IOS_MODAL, '1');
      } catch {}
    },
    promptNativeInstall: async function () {
      const promptEvt = window.ArklePWA.deferredInstallPrompt;
      if (!promptEvt) return { outcome: 'unavailable' };
      try {
        promptEvt.prompt();
        const choice = await promptEvt.userChoice;
        window.ArklePWA.deferredInstallPrompt = null;
        if (choice && choice.outcome === 'accepted') {
          document.documentElement.classList.add('is-pwa-standalone');
          window.ArklePWA.dismissIosGuide();
        }
        return choice || { outcome: 'dismissed' };
      } catch {
        return { outcome: 'error' };
      }
    },
  };

  window.arkleActiveUploads = window.arkleActiveUploads || 0;

  // Capture native browser install prompt (Chrome, Edge, Android Chrome)
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    if (window.ArklePWA.isStandalone) return;
    window.ArklePWA.deferredInstallPrompt = e;
    window.dispatchEvent(new CustomEvent('arkle-pwa-install-available'));
  });

  // Hide all install prompts immediately after successful installation
  window.addEventListener('appinstalled', () => {
    window.ArklePWA.isStandalone = true;
    window.ArklePWA.deferredInstallPrompt = null;
    document.documentElement.classList.add('is-pwa-standalone');
    try {
      localStorage.setItem(DISMISS_KEYS.BANNER, '1');
      localStorage.setItem(DISMISS_KEYS.IOS_MODAL, '1');
    } catch {}
  });

  // Connectivity indicator (Offline / Back Online auto-reconnect)
  function showNetworkBanner(text, bgClass) {
    let el = document.getElementById('pwaNetworkBanner');
    if (!el) {
      el = document.createElement('div');
      el.id = 'pwaNetworkBanner';
      document.body.appendChild(el);
    }
    el.className = `text-white ${bgClass}`;
    el.innerHTML = text;
    el.style.display = 'flex';
  }

  function hideNetworkBanner() {
    const el = document.getElementById('pwaNetworkBanner');
    if (el) el.style.display = 'none';
  }

  window.addEventListener('offline', () => {
    showNetworkBanner('<i class="bi bi-wifi-off"></i> You are offline — reconnect to continue', 'bg-danger');
  });

  window.addEventListener('online', () => {
    showNetworkBanner('<i class="bi bi-wifi"></i> Back online — synced', 'bg-success');
    setTimeout(hideNetworkBanner, 2600);
    if (window.location.pathname === '/offline') {
      window.location.href = '/drive';
    }
  });

  // Show Update Available banner (NEVER interrupts active file uploads)
  function showUpdateBanner(worker) {
    window.ArklePWA.waitingWorker = worker;
    if (document.getElementById('pwaUpdateBanner')) return;

    const banner = document.createElement('div');
    banner.id = 'pwaUpdateBanner';
    banner.innerHTML = `
      <i class="bi bi-arrow-repeat text-info fs-5"></i>
      <span>Update available</span>
      <button type="button" class="btn btn-sm btn-primary py-0 px-2 fw-semibold" id="pwaApplyUpdateBtn">Update</button>
      <button type="button" class="btn-close btn-close-white btn-sm" id="pwaDismissUpdateBtn" aria-label="Close"></button>
    `;
    document.body.appendChild(banner);

    document.getElementById('pwaApplyUpdateBtn')?.addEventListener('click', () => {
      if ((window.arkleActiveUploads || 0) > 0) {
        alert('A file upload is currently in progress. The update will apply right after it finishes.');
        return;
      }
      if (window.ArklePWA.waitingWorker) {
        window.ArklePWA.waitingWorker.postMessage({ type: 'SKIP_WAITING' });
      }
    });

    document.getElementById('pwaDismissUpdateBtn')?.addEventListener('click', () => {
      banner.remove();
    });
  }

  // Register Service Worker (HTTPS or localhost only; never inside Capacitor native WebView)
  const isCapacitorNative =
    window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform();

  if ('serviceWorker' in navigator && !isCapacitorNative) {
    window.addEventListener('load', () => {
      navigator.serviceWorker
        .register('/sw.js', { scope: '/' })
        .then((registration) => {
          if (registration.waiting) {
            showUpdateBanner(registration.waiting);
          }

          registration.addEventListener('updatefound', () => {
            const installing = registration.installing;
            if (!installing) return;
            installing.addEventListener('statechange', () => {
              if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                showUpdateBanner(installing);
              }
            });
          });

          // Periodically check for updates (every 5 minutes & on tab focus)
          setInterval(() => {
            registration.update().catch(() => {});
          }, 5 * 60 * 1000);

          document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
              registration.update().catch(() => {});
            }
          });
        })
        .catch(() => {});

      let refreshing = false;
      navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (refreshing || (window.arkleActiveUploads || 0) > 0) return;
        refreshing = true;
        window.location.reload();
      });
    });
  }

  // Clear caches & sensitive client-side state on manual logout
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form && form.action && form.action.includes('/logout')) {
      try {
        localStorage.removeItem('ahd_notifications_cache');
        sessionStorage.clear();
        if (navigator.serviceWorker && navigator.serviceWorker.controller) {
          navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_ALL_CACHES' });
        }
      } catch {}
    }
  });

  // Gentle Pull-to-Refresh for mobile standalone PWA
  if (isStandalone || window.innerWidth < 992) {
    let ptrStartY = 0;
    let ptrDistance = 0;
    let ptrEl = null;

    function getPtrEl() {
      if (!ptrEl) {
        ptrEl = document.createElement('div');
        ptrEl.id = 'pwaPullIndicator';
        ptrEl.innerHTML = '<i class="bi bi-arrow-down-circle me-1"></i>Release to refresh';
        document.body.appendChild(ptrEl);
      }
      return ptrEl;
    }

    document.addEventListener('touchstart', (e) => {
      if (window.scrollY > 0 || document.querySelector('.modal.show')) {
        ptrStartY = 0;
        return;
      }
      ptrStartY = e.touches[0].clientY;
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
      if (!ptrStartY) return;
      ptrDistance = e.touches[0].clientY - ptrStartY;
      if (ptrDistance > 65 && (window.arkleActiveUploads || 0) === 0) {
        getPtrEl().classList.add('visible');
      }
    }, { passive: true });

    document.addEventListener('touchend', () => {
      if (ptrStartY && ptrDistance > 110 && window.scrollY === 0 && (window.arkleActiveUploads || 0) === 0) {
        const el = getPtrEl();
        el.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Refreshing...';
        window.location.reload();
      } else if (ptrEl) {
        ptrEl.classList.remove('visible');
      }
      ptrStartY = 0;
      ptrDistance = 0;
    }, { passive: true });
  }

  // Web Push subscription helper (iOS 16.4+ installed PWA, Android Chrome, Desktop)
  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const out = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) out[i] = rawData.charCodeAt(i);
    return out;
  }

  window.ArklePWA.subscribeWebPush = async function () {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
      return { ok: false, message: 'Web Push requires iOS 16.4+ installed to Home Screen or a supported browser.' };
    }

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
      return { ok: false, message: 'Notification permission was denied.' };
    }

    const versionRes = await fetch('/pwa/version', { headers: { Accept: 'application/json' } });
    const versionData = await versionRes.json();
    if (!versionData.vapid_public_key) {
      return { ok: false, message: 'In-app alerts enabled. Configure VAPID keys on the server for background push.' };
    }

    const reg = await navigator.serviceWorker.ready;
    const sub = await reg.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(versionData.vapid_public_key),
    });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const saveRes = await fetch('/pwa/push/subscribe', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify({
        subscription: sub.toJSON(),
        device_label: navigator.userAgent.slice(0, 120),
      }),
    });

    if (!saveRes.ok) {
      return { ok: false, message: 'Failed to save push subscription on server.' };
    }
    return { ok: true, message: 'Push notifications enabled for this device!' };
  };

  window.ArklePWA.loadNotifications = async function () {
    const listEl = document.getElementById('pwaNotifList');
    const dotEl = document.getElementById('pwaNotifDot');
    const navDotEl = document.getElementById('pwaNavNotifDot');
    if (!listEl) return;

    try {
      const res = await fetch('/pwa/notifications', { headers: { Accept: 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      const items = data.notifications || [];
      const unread = items.filter((n) => !n.is_read).length;

      if (dotEl) dotEl.classList.toggle('d-none', unread === 0);
      if (navDotEl) navDotEl.classList.toggle('d-none', unread === 0);

      if (items.length === 0) {
        listEl.innerHTML = '<div class="text-center text-muted small py-4">You are all caught up.</div>';
        return;
      }

      const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      listEl.innerHTML = items.map((n) => `
        <a href="${esc(n.url || '/drive')}" class="list-group-item list-group-item-action ${n.is_read ? '' : 'bg-primary-subtle'}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="fw-semibold small text-dark">${esc(n.title)}</div>
            <span class="text-muted flex-shrink-0" style="font-size: 0.7rem;">${esc(n.created_at || '')}</span>
          </div>
          <div class="text-muted small mt-1">${esc(n.body)}</div>
        </a>
      `).join('');
    } catch {}
  };
})();
