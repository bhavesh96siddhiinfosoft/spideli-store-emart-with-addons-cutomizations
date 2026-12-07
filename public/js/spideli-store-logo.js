/* F46 (client, 7 Dec 2026): each store can upload its company logo (vendors.logo, a Firebase Storage URL; '' = no logo).
 * Identical copy in the admin and store panels (public/js/spideli-store-logo.js). The form markup is the panel's
 * partial store_logo.blade.php. JPG, PNG or WEBP, at most 2 MB; shown square.
 *
 *   SpideliStoreLogo.set(vendor.logo)                     when the store is loaded
 *   var logo = await SpideliStoreLogo.value(storageRef)   before the store is written: uploads a new logo, gives the URL to save
 *   await SpideliStoreLogo.saved(storage, bucket)         after the store is written: deletes the replaced file
 */
(function () {
    'use strict';
    var MAX_BYTES = 2 * 1024 * 1024;
    var TYPES = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' };
    var S = { current: '', file: null, dataUrl: '', removed: false, pending: null, box: null };

    function check(file) {
        if (!file) { return ''; }
        if (!TYPES[file.type]) { return 'type'; }
        if (file.size > MAX_BYTES) { return 'size'; }
        return '';
    }

    function part(cls) { return S.box ? S.box.querySelector('.' + cls) : null; }

    function message(text) {
        var el = part('store-logo-error');
        if (el) { el.textContent = text || ''; }
    }

    function render() {
        if (!S.box) { return; }
        var preview = part('store-logo-preview');
        var remove = part('store-logo-remove');
        var src = S.dataUrl || (S.removed ? '' : S.current);
        if (preview) {
            preview.textContent = '';
            if (src) {
                var img = document.createElement('img');
                img.src = src;
                img.alt = '';
                img.style.cssText = 'width:100%;height:100%;object-fit:contain;';
                preview.appendChild(img);
            } else {
                var none = document.createElement('span');
                none.className = 'text-muted small';
                none.textContent = S.box.getAttribute('data-none') || '';
                preview.appendChild(none);
            }
        }
        if (remove) { remove.style.display = src ? '' : 'none'; }
    }

    function choose(input) {
        var file = input.files && input.files[0];
        message('');
        if (!file) { return; }
        var problem = check(file);
        if (problem) {
            input.value = '';
            message(S.box.getAttribute(problem === 'type' ? 'data-type-error' : 'data-size-error'));
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            S.file = file;
            S.dataUrl = String(e.target.result || '');
            S.removed = false;
            render();
        };
        reader.readAsDataURL(file);
    }

    function bind(box) {
        S.box = box;
        var input = part('store-logo-input');
        var remove = part('store-logo-remove');
        if (input) { input.addEventListener('change', function () { choose(input); }); }
        if (remove) {
            remove.addEventListener('click', function () {
                S.file = null; S.dataUrl = ''; S.removed = true;
                if (input) { input.value = ''; }
                message('');
                render();
            });
        }
        render();
    }

    window.SpideliStoreLogo = {
        MAX_BYTES: MAX_BYTES,
        TYPES: TYPES,
        check: check,
        set: function (url) {
            S.current = (typeof url === 'string') ? url : '';
            S.file = null; S.dataUrl = ''; S.removed = false; S.pending = null;
            render();
        },
        value: async function (storageRef) {
            if (S.dataUrl && S.file) {
                var name = 'store_logo_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8) + '.' + TYPES[S.file.type];
                var snap = await storageRef.child(name).putString(S.dataUrl, 'data_url');
                var url = await snap.ref.getDownloadURL();
                S.pending = { url: url, old: S.current };
                return url;
            }
            if (S.removed) {
                S.pending = { url: '', old: S.current };
                return '';
            }
            S.pending = null;
            return S.current;
        },
        saved: async function (storage, bucket) {
            var p = S.pending;
            S.pending = null;
            if (!p) { return; }
            S.current = p.url; S.file = null; S.dataUrl = ''; S.removed = false;
            render();
            if (!p.old || p.old === p.url || !storage) { return; }
            try {
                var ref = storage.refFromURL(p.old);
                if (!bucket || ref.bucket === bucket) { await ref.delete(); }
            } catch (e) {
                console.log('Old logo not deleted', e);
            }
        }
    };

    function start() {
        var box = document.querySelector('.spideli-store-logo');
        if (box) { bind(box); }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
