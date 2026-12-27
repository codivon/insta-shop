/*
|--------------------------------------------------------------------------
| Mallona service worker — Web Push + offline screen
|--------------------------------------------------------------------------
| 1) Lets the admin receive notification pushes even when the panel tab or
|    the whole browser is closed. Payload shape (from App\Support\WebPusher):
|      { "title": "...", "body": "...", "url": "/admin/..." }
| 2) v0.64.0 — OFFLINE SCREEN (owner request: the installed PWA must check
|    the internet like a native app): any failed same-origin NAVIGATION is
|    answered with the self-contained /offline.html (pre-cached), carrying
|    the requested URL inside __OFFLINE_FROM__ so the page can continue
|    exactly where the user was once /offline-ping.txt answers again.
*/

const OFFLINE_CACHE = 'instashop-offline-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(OFFLINE_CACHE)
            .then((cache) => cache.add('/offline.html'))
            .catch(() => null),
    );

    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key.startsWith('instashop-offline-') && key !== OFFLINE_CACHE)
                    .map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('push', (event) => {
    let data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Mallona', body: event.data ? event.data.text() : '' };
    }

    const title = data.title || 'Mallona';
    const options = {
        body: data.body || '',
        icon: data.icon || '/apple-touch-icon.png',
        badge: data.icon || '/apple-touch-icon.png',
        dir: 'rtl',
        lang: 'fa',
        tag: 'instashop-' + Date.now(),
        data: { url: data.url || '/admin' },
        vibrate: [100, 50, 100],
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = (event.notification.data && event.notification.data.url) || '/admin';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // focus an existing panel window when there is one
            for (const client of clientList) {
                if ('focus' in client) {
                    client.navigate(url);
                    return client.focus();
                }
            }

            return self.clients.openWindow(url);
        }),
    );
});

/*
|--------------------------------------------------------------------------
| Static asset cache (PWA installability + faster cold starts)
|--------------------------------------------------------------------------
| A fetch handler is REQUIRED for the browser install prompt to appear.
| Strategy — deliberately conservative so nothing can break the panels:
|   • only same-origin GET                    → Livewire POSTs untouched
|   • never touch /livewire/* nor /ping       → live traffic stays live
|   • only versioned build files, fonts and images → stale-while-revalidate
|   • everything else (pages, admin, …)       → straight to the network
*/
const STATIC_PATTERN = /\.(css|js|mjs|png|jpe?g|webp|avif|gif|svg|ico|woff2?|ttf)$/i;

self.addEventListener('fetch', (event) => {
    const req = event.request;

    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    if (url.origin !== self.location.origin) return;
    if (url.pathname.startsWith('/livewire') || url.pathname === '/ping') return;

    // v0.64.0 — the connectivity probe must NEVER be answered by the SW
    // (offline.html pings it; a cached answer would fake «online»).
    if (url.pathname === '/offline-ping.txt') return;

    // v0.64.0 — offline navigation fallback: a failed page load (installed
    // PWA relaunch, address bar, full reload) gets the offline screen with
    // the requested URL injected. Live/online navigations pass untouched.
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(async () => {
                const cache = await caches.open(OFFLINE_CACHE);
                const cached = await cache.match('/offline.html', { ignoreSearch: true });

                if (! cached) {
                    return new Response('<meta charset="utf-8"><title>آفلاین</title><p style="font-family:sans-serif;direction:rtl">اتصال اینترنت قطع است — دوباره تلاش کنید.</p>', {
                        status: 503,
                        headers: { 'Content-Type': 'text/html; charset=utf-8' },
                    });
                }

                const html = await cached.text();
                const marked = html.replace(
                    '/*FROM*/null',
                    JSON.stringify(String(req.url)),
                );

                return new Response(marked, {
                    status: cached.status,
                    headers: { 'Content-Type': 'text/html; charset=utf-8' },
                });
            }),
        );

        return;
    }

    if (!url.pathname.startsWith('/build/') && !url.pathname.startsWith('/fonts/') && !STATIC_PATTERN.test(url.pathname)) return;

    // range requests (partial media) must go to the network untouched
    if (req.headers.has('range')) return;

    event.respondWith(
        caches.open('instashop-static-v4').then(async (cache) => {
            const cached = await cache.match(req);
            const network = fetch(req)
                .then((res) => {
                    if (res && res.ok) cache.put(req, res.clone());
                    return res;
                })
                .catch(() => cached);

            return cached || network;
        }),
    );
});
