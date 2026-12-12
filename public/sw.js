/*
 * Service worker PhoneBox: site-ul merge și fără internet pentru paginile deja vizitate.
 *
 * - fișierele din /build (au hash în nume) și pozele din /storage: întâi din cache
 * - paginile publice: întâi din rețea, iar fără internet din ultima versiune salvată
 *   (atât încărcarea completă — HTML —, cât și navigarea Inertia — JSON)
 * - orice altă pagină, fără internet: pagina /offline.html
 */
const VERSION = 'v3';
const STATIC_CACHE = `phonebox-static-${VERSION}`;
const PAGES_CACHE = `phonebox-pages-${VERSION}`;
const IMAGES_CACHE = `phonebox-images-${VERSION}`;
const MAX_IMAGES = 150;

// paginile care pot fi păstrate offline (fără date personale sau de admin)
const CACHEABLE_PAGES = [
    /^\/$/,
    /^\/produse(\/.*)?$/,
    /^\/cos$/,
    /^\/favorite$/,
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) =>
                cache.addAll(['/offline.html', '/icon.svg', '/favicon.ico']),
            )
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    // ștergem cache-urile de la versiunile vechi ale service worker-ului
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith('phonebox-') &&
                                !key.endsWith(VERSION),
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return; // formularele (POST) și alte site-uri merg direct la rețea
    }

    // navigare Inertia (JSON): paginile publice se păstrează și pentru offline;
    // reîncărcările parțiale (X-Inertia-Partial-*) merg direct la rețea
    if (request.headers.get('X-Inertia')) {
        const partial = request.headers.get('X-Inertia-Partial-Data');

        if (!partial && isCacheablePage(url)) {
            event.respondWith(networkFirstInertia(request, url));
        }

        return;
    }

    if (url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request, STATIC_CACHE));
    } else if (url.pathname.startsWith('/storage/')) {
        event.respondWith(cacheFirst(request, IMAGES_CACHE, MAX_IMAGES));
    } else if (request.mode === 'navigate') {
        event.respondWith(networkFirstPage(request, url));
    }
});

function isCacheablePage(url) {
    return CACHEABLE_PAGES.some((pattern) => pattern.test(url.pathname));
}

/**
 * Răspunsurile JSON se salvează sub o cheie separată de cea a paginii HTML
 * (aceeași adresă + „__inertia”), ca să nu se suprascrie una pe alta.
 */
function inertiaKey(url) {
    const key = new URL(url);
    key.searchParams.set('__inertia', '1');

    return key.href;
}

/** Navigare Inertia: întâi din rețea; fără internet, ultimul răspuns salvat. */
async function networkFirstInertia(request, url) {
    try {
        const response = await fetch(request);

        if (response.ok) {
            const cache = await caches.open(PAGES_CACHE);
            await cache.put(inertiaKey(url), response.clone());
        }

        return response;
    } catch (error) {
        const cached = await caches.match(inertiaKey(url), {
            ignoreVary: true,
        });

        if (cached) {
            return cached;
        }

        // nu avem pagina salvată: aplicația primește eroarea și arată pagina offline
        throw error;
    }
}

/** Întâi din cache; dacă lipsește, din rețea (și îl salvăm pentru data viitoare). */
async function cacheFirst(request, cacheName, maxEntries) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request, { ignoreVary: true });

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        await cache.put(request, response.clone());

        if (maxEntries) {
            const keys = await cache.keys();
            await Promise.all(
                keys
                    .slice(0, Math.max(0, keys.length - maxEntries))
                    .map((key) => cache.delete(key)),
            );
        }
    }

    return response;
}

/** Întâi din rețea; fără internet, ultima versiune salvată sau pagina offline. */
async function networkFirstPage(request, url) {
    const cacheable = CACHEABLE_PAGES.some((pattern) =>
        pattern.test(url.pathname),
    );

    try {
        const response = await fetch(request);

        if (cacheable && response.ok) {
            const cache = await caches.open(PAGES_CACHE);
            await cache.put(request, response.clone());
        }

        return response;
    } catch {
        const cached = cacheable
            ? await caches.match(request, { ignoreVary: true })
            : undefined;

        return (
            cached ??
            (await caches.match('/offline.html', { ignoreVary: true }))
        );
    }
}
