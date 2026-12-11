// Nama cache
const CACHE_NAME = 'aero-cache-v1';

// Saat service worker diinstal
self.addEventListener('install', (event) => {
    self.skipWaiting();
});

// Saat service worker aktif
self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});

// Menangani permintaan jaringan (khusus GET same-origin)
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }

    const requestUrl = new URL(event.request.url);
    if (requestUrl.origin !== self.location.origin) {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() =>
            caches.match(event.request).then((cached) => cached || Response.error())
        )
    );
});