// Biscuit the Camping Bulldog -- offline support.
// Bump CACHE_VERSION any time the site's core files change materially,
// so visitors' phones pick up the new version instead of a stale cache.
const CACHE_VERSION = 'biscuit-v67';
const CORE_ASSETS = [
  '/',
  '/index.html',
  '/vets',
  '/qr',
  '/images/qr/biscuit-qr-website.png',
  '/images/qr/biscuit-qr-facebook.png',
  '/images/qr/biscuit-qr-pack-group.png',
  '/vet-data.js',
  '/zip3.js',
  '/images/biscuit-logo-2026-450.webp',
  '/manifest.json',
  '/support.js',
  '/home-front.js',
  '/lost-flyer.js',
  '/lib/react-18.3.1.min.js',
  '/lib/react-dom-18.3.1.min.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    // Save each file on its own, so one slow or missing file doesn't stop the rest (2026-12-01).
    caches.open(CACHE_VERSION)
      .then((cache) => Promise.all(CORE_ASSETS.map((u) => cache.add(u).catch(() => {}))))
      .catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(
      keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k))
    ))
  );
  self.clients.claim();
});

// No signal (2026-12-01, "Save the vet finder to your phone"): use the saved copy of this exact
// address; else the same file without its ?v= ending (vet-data.js?v=..., zip3.js?v=...); else, for a
// page, the saved vet finder page. Every page is drawn from the same index.html, so the saved copy
// shows whichever vet page (state or RV area) the address asks for.
function offlineCopy(request) {
  return caches.match(request)
    .then((r) => r || caches.match(request, { ignoreSearch: true }))
    .then((r) => {
      if (r || request.mode !== 'navigate') return r;
      return caches.match('/vets').then((v) => v || caches.match('/'));
    });
}

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  // Only manage our own files -- let cross-origin requests (fonts, analytics,
  // the React library) pass straight through to the network/browser cache.
  if (url.origin !== self.location.origin) return;
  // The route planner's helper always answers fresh (added 2026-12-09).
  if (url.pathname === '/route-api.php') return;

  // Pages, scripts and data: always try the network first so visitors see
  // the newest version; fall back to the saved copy only when offline.
  const isImage = event.request.destination === 'image' || /\.(jpe?g|png|webp|svg|gif)$/i.test(url.pathname);
  if (!isImage) {
    event.respondWith(
      fetch(event.request).then((response) => {
        if (response && response.status === 200) {
          const copy = response.clone();
          caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, copy));
        }
        return response;
      }).catch(() => offlineCopy(event.request))
    );
    return;
  }

  event.respondWith(
    caches.match(event.request).then((cached) => {
      const network = fetch(event.request).then((response) => {
        if (response && response.status === 200) {
          const copy = response.clone();
          caches.open(CACHE_VERSION).then((cache) => cache.put(event.request, copy));
        }
        return response;
      }).catch(() => cached);
      return cached || network;
    })
  );
});
