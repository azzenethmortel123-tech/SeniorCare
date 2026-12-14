/*
 * OSCA SeniorCare service worker. Makes the site installable as an app and shows a friendly
 * "no internet" page when a page cannot load. Pages and senior data are NOT stored on the phone
 * (Data Privacy Act): every page still comes from the server.
 */
const CACHE = 'osca-shell-v3';
const OFFLINE = 'offline.html';
const SHELL = [OFFLINE, 'assets/img/pwa/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }
    // The offline page's own picture comes from the phone, so it shows without internet.
    if (request.mode !== 'navigate') {
        if (SHELL.some((file) => request.url === new URL(file, self.registration.scope).href)) {
            event.respondWith(caches.match(request).then((hit) => hit || fetch(request)));
        }
        return; // everything else goes to the network as usual
    }
    event.respondWith(fetch(request).catch(offlinePage));
});

// Push notifications. The push carries no data: the notice is read from the server with this
// device's own signed-in session, so no senior details pass through the push services.
self.addEventListener('push', (event) => {
    event.waitUntil((async () => {
        let notice = { title: 'OSCA SeniorCare', body: 'May bagong abiso. You have a new notification.', url: self.registration.scope, tag: 'osca' };
        try {
            const response = await fetch(new URL('push/latest', self.registration.scope).href, { credentials: 'include', cache: 'no-store' });
            if (response.ok) notice = Object.assign(notice, await response.json());
        } catch (error) { /* no internet: the general notice is shown */ }
        await self.registration.showNotification(notice.title, {
            body: notice.body,
            tag: notice.tag,
            renotify: true,
            icon: new URL('assets/img/pwa/icon-192.png', self.registration.scope).href,
            badge: new URL('assets/img/pwa/icon-192.png', self.registration.scope).href,
            data: { url: notice.url },
        });
    })());
});

// Tapping the notice opens (or brings forward) the app at the page it is about.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = (event.notification.data && event.notification.data.url) || self.registration.scope;
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const open = windows.find((client) => client.url.startsWith(self.registration.scope));
        if (open) {
            await open.focus();
            return open.navigate ? open.navigate(target).catch(() => self.clients.openWindow(target)) : null;
        }
        return self.clients.openWindow(target);
    })());
});

// The offline page is shown at whatever address failed, so its pictures are read from the app's folder.
async function offlinePage() {
    const cached = await caches.open(CACHE).then((cache) => cache.match(OFFLINE));
    if (!cached) {
        return new Response('Walang internet. No internet connection.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
    }
    const html = (await cached.text()).replace('<head>', '<head><base href="' + self.registration.scope + '">');
    return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}
