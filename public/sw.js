/* Arkle Homes Drive — Production Service Worker
 * Security rule: NEVER cache confidential documents, authenticated HTML,
 * API responses, or private file previews. Only cache safe static shell assets.
 */
const CACHE_VERSION = 'arkle-drive-pwa-v1.0.3';
const STATIC_CACHE = `${CACHE_VERSION}-static`;

const PRECACHE_ASSETS = [
  '/offline',
  '/manifest.webmanifest',
  '/pwa/pwa.css',
  '/pwa/pwa.js',
  '/pwa/pdf-viewer.js',
  '/pwa/icon-192x192.png',
  '/pwa/icon-512x512.png',
  '/pwa/apple-touch-icon.png',
];

const NEVER_CACHE_PREFIXES = [
  '/api/',
  '/files/',
  '/folders',
  '/s/',
  '/share/',
  '/drive',
  '/dashboard',
  '/login',
  '/logout',
  '/profile',
  '/users',
  '/roles',
  '/departments',
  '/audit-logs',
  '/login-events',
  '/recycle-bin',
  '/imports',
  '/pwa/version',
  '/pwa/push/',
  '/pwa/notifications',
  '/pwa/passkey/',
  '/pwa/admin/',
  '/download-app',
  '/db-status',
  '/migrate-db',
  '/clear-cache',
  '/git-deploy',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      Promise.allSettled(PRECACHE_ASSETS.map((url) => cache.add(url)))
    )
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key.startsWith('arkle-drive-pwa-') && key !== STATIC_CACHE)
          .map((oldKey) => caches.delete(oldKey))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (!event.data || typeof event.data !== 'object') return;
  if (event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
  if (event.data.type === 'CLEAR_ALL_CACHES') {
    event.waitUntil(
      caches.keys().then((keys) =>
        Promise.all(keys.map((key) => caches.delete(key)))
      )
    );
  }
});

function isSafeStaticAsset(url) {
  if (url.origin !== self.location.origin) return false;
  const path = url.pathname;
  if (NEVER_CACHE_PREFIXES.some((prefix) => path.startsWith(prefix))) {
    return false;
  }
  return (
    path === '/manifest.webmanifest' ||
    path === '/offline' ||
    path.startsWith('/pwa/') && /\.(css|js|png|svg|ico|webp|jpg|jpeg|woff2?)$/i.test(path)
  );
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  let url;
  try {
    url = new URL(req.url);
  } catch {
    return;
  }

  // Strictly bypass caching for private files, APIs, auth pages, and external requests
  if (url.origin !== self.location.origin) return;

  // Navigation requests: always network-first; fall back ONLY to /offline when disconnected
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(async () => {
        const offline = await caches.match('/offline');
        return offline || new Response('Offline — please reconnect to continue.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=UTF-8' },
        });
      })
    );
    return;
  }

  // Only cache explicit safe static shell assets
  if (!isSafeStaticAsset(url)) {
    return;
  }

  event.respondWith(
    caches.match(req).then((cached) => {
      const networkFetch = fetch(req)
        .then((res) => {
          const cc = (res.headers.get('Cache-Control') || '').toLowerCase();
          if (
            res.ok &&
            res.status === 200 &&
            !cc.includes('no-store') &&
            !cc.includes('private') &&
            !res.headers.has('Set-Cookie')
          ) {
            const clone = res.clone();
            caches.open(STATIC_CACHE).then((cache) => cache.put(req, clone));
          }
          return res;
        })
        .catch(() => cached);

      return cached || networkFetch;
    })
  );
});

// Web Push Notifications (iOS 16.4+ installed PWA, Android Chrome, Desktop)
self.addEventListener('push', (event) => {
  let payload = {
    title: 'Arkle Homes Drive',
    body: 'You have a new notification.',
    url: '/drive',
    icon: '/pwa/icon-192x192.png',
    badge: '/pwa/icon-96x96.png',
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      payload = Object.assign(payload, parsed);
    } catch {
      payload.body = event.data.text() || payload.body;
    }
  }

  event.waitUntil(
    self.registration.showNotification(payload.title, {
      body: payload.body,
      icon: payload.icon,
      badge: payload.badge,
      data: { url: payload.url || '/drive' },
      tag: payload.tag || 'arkle-drive-alert',
      renotify: true,
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = (event.notification.data && event.notification.data.url) || '/drive';

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      for (const client of clients) {
        if ('focus' in client && client.url.startsWith(self.location.origin)) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
    })
  );
});
