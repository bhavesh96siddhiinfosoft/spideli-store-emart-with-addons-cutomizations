/* F83: Spideli browser notifications (Firebase Cloud Messaging web push, data-only messages sent by the admin's
 * job: {title, body, url, tag}). Shows them, and opens (or focuses) the page of the url on click. Same file in the
 * admin, Store and Provider panels. */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (event) { event.waitUntil(self.clients.claim()); });

self.addEventListener('push', function (event) {
    var payload = {};
    try { payload = event.data ? event.data.json() : {}; } catch (e) { payload = {}; }
    console.log('Spideli push received', payload);   // visible in DevTools > Application > Service workers
    var d = payload.data || payload || {};
    if (payload.notification) {
        d.title = d.title || payload.notification.title;
        d.body = d.body || payload.notification.body;
    }
    var title = String(d.title || 'Spideli');
    var options = {
        body: String(d.body || ''),
        tag: d.tag ? String(d.tag) : undefined,
        renotify: !!d.tag,
        icon: 'images/spideli-circle.png',   // the Spideli "S" (the admin's own tab icon)
        data: { url: String(d.url || '') }
    };
    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var url = (event.notification.data && event.notification.data.url) || self.registration.scope;
    try {
        var u = new URL(url, self.registration.scope);
        if (u.origin !== self.location.origin) { url = self.registration.scope; } else { url = u.href; }
    } catch (e) { url = self.registration.scope; }
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
        for (var i = 0; i < list.length; i++) {
            if (list[i].url === url && 'focus' in list[i]) { return list[i].focus(); }
        }
        return self.clients.openWindow ? self.clients.openWindow(url) : null;
    }));
});
