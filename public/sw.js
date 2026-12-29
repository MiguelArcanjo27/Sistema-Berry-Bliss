const CACHE_NAME = 'berry-bliss-static-v1';
const CACHE_PREFIX = 'berry-bliss-static-';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => Promise.all(
                cacheNames
                    .filter((cacheName) => cacheName.startsWith(CACHE_PREFIX) && cacheName !== CACHE_NAME)
                    .map((cacheName) => caches.delete(cacheName)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);
    const isStaticAsset = requestUrl.pathname.startsWith('/build/') ||
        requestUrl.pathname.startsWith('/images/') ||
        requestUrl.pathname === '/favicon.ico';

    if (event.request.method !== 'GET' || requestUrl.origin !== self.location.origin || !isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cachedResponse = await cache.match(event.request);
            if (cachedResponse) {
                return cachedResponse;
            }

            const response = await fetch(event.request);
            if (response.ok && response.type === 'basic') {
                await cache.put(event.request, response.clone());
            }

            return response;
        }),
    );
});
