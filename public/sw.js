// Service worker Tripin: cache aset statis + halaman offline.
// Naikkan angka versi ini setiap kali daftar aset di bawah diubah.
const CACHE_VERSION = 'tripin-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [
    OFFLINE_URL,
    '/images/logo.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION).then((cache) => cache.addAll(PRECACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Hanya tangani GET dari domain yang sama (data cuaca, peta, dan form dibiarkan lewat).
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Halaman: selalu ambil dari jaringan (data akun & token CSRF tetap segar),
    // tampilkan halaman offline kalau koneksi putus.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() =>
                caches.match(OFFLINE_URL).then(
                    (res) => res || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } })
                )
            )
        );
        return;
    }

    // Aset statis: cache dulu, perbarui di belakang layar.
    const isStatic = /^\/(build|images|icons)\//.test(url.pathname);
    if (!isStatic) return;

    event.respondWith(
        caches.open(CACHE_VERSION).then((cache) =>
            cache.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        if (response.ok) cache.put(request, response.clone());
                        return response;
                    })
                    .catch(() => cached || new Response('', { status: 503 }));
                return cached || network;
            })
        )
    );
});
