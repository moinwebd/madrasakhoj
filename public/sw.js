/* MadrasaKhoj service worker.
 *
 * Caching strategy:
 * - Install: precache the offline page + manifest + logos/icons (static).
 * - Navigations (pages): network first, then the page cache, then /offline.
 * - Built assets (/build/assets/*, hashed names change on rebuild):
 *   cache-first, populated on first use — no hashed names are hardcoded.
 * - Images (logos, icons, covers): stale-while-revalidate.
 * - Everything else same-origin GET: network first, cache fallback.
 *
 * Bump CACHE_VERSION whenever a precached file changes, otherwise the
 * old cache keeps being served. No push notifications (out of scope).
 */

const CACHE_VERSION = 'madrasakhoj-v1';
const STATIC_CACHE = `madrasakhoj-static-${CACHE_VERSION}`;
const PAGE_CACHE = `madrasakhoj-pages-${CACHE_VERSION}`;

const PRECACHE_URLS = [
  '/offline',
  '/manifest.json',
  '/images/icon-192.png',
  '/images/icon-512.png',
  '/images/icon-512-maskable.png',
  '/images/logo.png',
  '/images/favicon.png',
  '/favicon.ico',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then((cache) => cache.addAll(PRECACHE_URLS))
      .then(() => self.skipWaiting()),
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key.startsWith('madrasakhoj-') && key !== STATIC_CACHE && key !== PAGE_CACHE)
          .map((key) => caches.delete(key)),
      ))
      .then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Only handle same-origin GET requests; everything else passes through.
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Pages: network first, then cached page, then the offline page.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          if (response.ok) {
            const copy = response.clone();
            caches.open(PAGE_CACHE).then((cache) => cache.put(request, copy));
          }
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(request, { ignoreSearch: true });
          return cached || caches.match('/offline');
        }),
    );
    return;
  }

  // Built assets: cache-first, populated on first use.
  if (url.pathname.startsWith('/build/assets/')) {
    event.respondWith(
      caches.match(request).then((cached) => cached || fetch(request).then((response) => {
        if (response.ok) {
          const copy = response.clone();
          caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
        }
        return response;
      })),
    );
    return;
  }

  // Images: stale-while-revalidate (fast, and covers update over time).
  if (request.destination === 'image') {
    event.respondWith(
      caches.match(request).then((cached) => {
        const network = fetch(request).then((response) => {
          if (response.ok) {
            const copy = response.clone();
            caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
          }
          return response;
        }).catch(() => cached);
        return cached || network;
      }),
    );
    return;
  }

  // Everything else: network first, cache fallback.
  event.respondWith(
    fetch(request)
      .then((response) => {
        if (response.ok) {
          const copy = response.clone();
          caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
        }
        return response;
      })
      .catch(() => caches.match(request)),
  );
});
