const STATIC_CACHE = 'erpumbulan-static-v1';

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/images/iconfav.png',
    '/images/icons/icon-192x192.png',
    '/images/icons/icon-512x512.png',
    '/images/icons/icon-maskable-512x512.png',
    '/images/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== STATIC_CACHE)
                        .map((oldKey) => caches.delete(oldKey))
                )
            )
            .then(() => self.clients.claim())
    );
});

function isCacheableStaticAsset(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    return (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/images/') ||
        url.pathname === '/manifest.webmanifest' ||
        url.pathname === '/offline.html' ||
        url.pathname === '/favicon.ico'
    );
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Jangan pernah cache mutasi data (POST/PUT/PATCH/DELETE) demi keamanan CSRF & sesi Laravel
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Halaman HTML terautentikasi / login tidak di-cache agar CSRF, saldo & hak akses selalu real-time;
    // hanya tampilkan /offline.html jika koneksi benar-benar terputus.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(STATIC_CACHE);
                const cachedOffline = await cache.match('/offline.html');
                return cachedOffline || Response.error();
            })
        );
        return;
    }

    if (!isCacheableStaticAsset(url)) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            if (cachedResponse) {
                return cachedResponse;
            }

            return fetch(request).then((networkResponse) => {
                if (
                    networkResponse &&
                    networkResponse.status === 200 &&
                    networkResponse.type === 'basic'
                ) {
                    const copy = networkResponse.clone();
                    caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                }

                return networkResponse;
            });
        })
    );
});
