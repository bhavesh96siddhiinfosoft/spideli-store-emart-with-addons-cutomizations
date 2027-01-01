/* F83: browser notifications (Firebase Cloud Messaging web push) for the admin, Store and Provider panels.
 *   SpideliPush.configure({vapidKey, swUrl, save: function (token) -> Promise, remove: function (token) -> Promise})
 *   SpideliPush.state()   -> 'unsupported' | 'denied' | 'granted' | 'default'
 *   SpideliPush.enable()  -> asks the browser, registers the service worker, gets the token, saves it
 *                            (Promise of {token, isNew})
 *   SpideliPush.disable() -> removes this browser's token and remembers "off" for this browser (Promise)
 *   SpideliPush.refresh() -> when the browser allows notifications and they were not turned off here: gets the token
 *                            quietly (no question) and saves it when new, changed or a day old (Promise of the token
 *                            or null). So notifications allowed in the browser's site settings count as "on" too.
 * Needs firebase (app already initialised by the panel); loads the messaging library of the same Firebase version
 * itself: 9.x compat (admin, Store panel) or 7.x (Provider panel: usePublicVapidKey / useServiceWorker). */
(function (w) {
    var cfg = null;
    /* The browser notes of this panel: the admin keeps the first names; the Store / Provider panels (same domain)
     * add their own suffix (configure({panel: 'store'})), so one panel's "off" is not another's. */
    var KEY = 'spideliPushToken', SEEN = 'spideliPushSavedAt', OFF = 'spideliPushOff';
    function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function set(k, v) { try { if (v === null) { localStorage.removeItem(k); } else { localStorage.setItem(k, v); } } catch (e) {} }
    function supported() {
        return 'serviceWorker' in navigator && 'PushManager' in w && 'Notification' in w && w.isSecureContext !== false;
    }
    function sdk() { return String((w.firebase && firebase.SDK_VERSION) || '9.23.0'); }
    function legacy() { return parseInt(sdk(), 10) < 9; }   // Firebase 7.x / 8.x namespaced API
    var legacyReady = false;
    function loadMessaging() {
        if (w.firebase && firebase.messaging) { return Promise.resolve(); }
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = 'https://www.gstatic.com/firebasejs/' + sdk() + (legacy() ? '/firebase-messaging.js' : '/firebase-messaging-compat.js');
            s.onload = function () { resolve(); };
            s.onerror = function () { reject(new Error('messaging script')); };
            document.head.appendChild(s);
        });
    }
    function token() {
        return loadMessaging().then(function () {
            return navigator.serviceWorker.register(cfg.swUrl);
        }).then(function (reg) {
            return navigator.serviceWorker.ready.then(function () { return reg; });
        }).then(function (reg) {
            var m = firebase.messaging();
            if (legacy()) {   // 7.x: the key and the service worker are given once, then getToken() without options
                if (!legacyReady) { m.usePublicVapidKey(cfg.vapidKey); m.useServiceWorker(reg); legacyReady = true; }
                return m.getToken();
            }
            return m.getToken({ vapidKey: cfg.vapidKey, serviceWorkerRegistration: reg });
        });
    }
    /* Saves the token when new, changed or a day old; removes the old one it replaces. */
    function keep(t, force) {
        if (!t) { throw new Error('no token'); }
        var old = get(KEY), at = parseInt(get(SEEN) || '0', 10);
        if (!force && t === old && Date.now() - at < 86400000) { return Promise.resolve({ token: t, isNew: false }); }
        var drop = old && old !== t ? Promise.resolve(cfg.remove(old)).catch(function () {}) : Promise.resolve();
        return drop.then(function () { return Promise.resolve(cfg.save(t)); }).then(function () {
            set(KEY, t); set(SEEN, String(Date.now()));
            return { token: t, isNew: t !== old };
        });
    }
    w.SpideliPush = {
        configure: function (c) {
            cfg = c;
            var sfx = c.panel && c.panel !== 'admin' ? '_' + c.panel : '';
            KEY = 'spideliPushToken' + sfx; SEEN = 'spideliPushSavedAt' + sfx; OFF = 'spideliPushOff' + sfx;
            return this;
        },
        ready: function () { return !!(cfg && cfg.vapidKey && supported()); },
        state: function () {
            if (!supported()) { return 'unsupported'; }
            return Notification.permission;
        },
        enable: function () {
            if (!this.ready()) { return Promise.reject(new Error('unsupported')); }
            return Notification.requestPermission().then(function (p) {
                if (p !== 'granted') { throw new Error(p); }
                set(OFF, null);
                return token();
            }).then(function (t) { return keep(t, true); });
        },
        disable: function () {
            var t = get(KEY);
            set(OFF, '1');
            var done = function () { set(KEY, null); set(SEEN, null); };
            /* Only this panel's record goes: the browser's Firebase token itself is kept, because the other Spideli panels
             * open in this browser use the same one. */
            var rm = t ? Promise.resolve(cfg.remove(t)).catch(function () {}) : Promise.resolve();
            return rm.then(done);
        },
        /* Shows a notification right now through this browser's service worker, without Firebase: tells a browser /
         * Windows that blocks notifications from a message that does not arrive. Promise: 'shown' | 'no-worker' | error. */
        sample: function (title, body) {
            if (!supported()) { return Promise.reject(new Error('unsupported')); }
            if (Notification.permission !== 'granted') { return Promise.reject(new Error(Notification.permission)); }
            return navigator.serviceWorker.getRegistration(location.href).then(function (reg) {
                if (!reg) { return 'no-worker'; }
                return reg.showNotification(title, { body: body, icon: new URL('images/spideli-circle.png', reg.scope).href, tag: 'spideli-sample', renotify: true, requireInteraction: false })
                    .then(function () { return 'shown'; });
            });
        },
        refresh: function () {
            if (!this.ready() || Notification.permission !== 'granted' || get(OFF) === '1') { return Promise.resolve(null); }
            return token().then(function (t) { return keep(t, false); }).then(function (r) { return r.token; })
                .catch(function (e) { console.warn('Spideli notifications: refresh', e); return null; });
        }
    };
})(window);
