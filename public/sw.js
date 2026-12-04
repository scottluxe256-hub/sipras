const CACHE_NAME = 'sipras-v1';
const PRECACHE_URLS = ['/icons/icon-192.png', '/icons/icon-512.png', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    if (PRECACHE_URLS.includes(new URL(request.url).pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request)),
        );

        return;
    }

    if (request.mode !== 'navigate') {
        return;
    }

    event.respondWith(fetch(request).catch(() => new Response(
        '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>SIPRAS offline</title><body><main><h1>SIPRAS sedang offline</h1><p>Hubungkan kembali ke internet untuk membuka data pengaduan dengan aman.</p></main></body></html>',
        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } },
    )));
});

self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});
