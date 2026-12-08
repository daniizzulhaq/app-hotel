const CACHE_PREFIX = 'borneo-hotel-pwa-';
const CACHE_NAME = CACHE_PREFIX + 'v1';
const base = new URL('./', self.location.href);
const offlineUrl = new URL('pwa/offline.html', base).href;
const assets = [
    offlineUrl,
    new URL('pwa/icon-192.png', base).href,
    new URL('pwa/icon-512.png', base).href,
    new URL('pwa/icon-maskable-512.png', base).href,
    new URL('pwa/apple-touch-icon.png', base).href,
];

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(assets)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(
        keys.filter(key => key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME).map(key => caches.delete(key)),
    )).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== base.origin) return;
    if (request.mode === 'navigate') {
        // Authenticated pages, invoices, and transactions always use the network.
        // Failed mutations are never queued or retried by this worker.
        event.respondWith(fetch(request).catch(() => caches.open(CACHE_NAME).then(cache => cache.match(offlineUrl))));
    } else if (assets.includes(url.href)) {
        event.respondWith(caches.open(CACHE_NAME).then(cache => cache.match(request)).then(cached => cached || fetch(request)));
    }
});
