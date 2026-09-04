/* ShiftLink TZ worker PWA service worker.
 *
 * Deliberately conservative. It caches the design system and icons so the app
 * shell loads quickly, and nothing else:
 *
 *   - no authenticated HTML page is ever cached
 *   - no API or form response is ever cached
 *   - a stale cache can therefore never expose one worker's data to another,
 *     and can never leave a signed-out device showing a signed-in screen
 */
const VERSION = 'shiftlink-v1';
const SHELL = [
  '/assets/app.css',
  '/assets/app-runtime.css',
  '/assets/app.js',
  '/assets/fonts.css',
  '/assets/icons/icon-192.png',
  '/assets/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VERSION).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const request = event.request;

  // Only ever serve static assets from the cache.
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  const isStatic = url.pathname.startsWith('/assets/');
  if (!isStatic) return;

  event.respondWith(
    caches.match(request).then((cached) => cached || fetch(request).then((response) => {
      if (response && response.status === 200) {
        const copy = response.clone();
        caches.open(VERSION).then((cache) => cache.put(request, copy));
      }
      return response;
    }))
  );
});
