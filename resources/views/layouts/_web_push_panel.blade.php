{{-- F83 (client document point 84): browser notifications of the Store / Provider panels, "received only by the users
     designated to monitor them" (a store's owner, its employees whose role has "Browser Notifications", a provider).
     The user menu's "Browser notifications" opens this box: this browser's state, turn on / off, a test.
     The admin's switch and public key: settings/notification_setting. The browser is kept by the website
     (POST /api/web-push/panel with the user's Firebase ID token); the admin's every-minute job sends the notices.
     Same file in both panels: $spPanel = 'store' | 'provider'. --}}
@php $spPanel = $spPanel ?? 'store'; @endphp
<div class="modal fade" id="spPushModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-bell mr-2"></i>{{ trans('lang.wp_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert d-none" id="spPushMsg"></div>
                <p class="mb-2">{{ trans('lang.wp_this_browser') }}: <span class="badge badge-secondary p-2" id="spPushState">…</span></p>
                <p class="text-muted">{{ trans($spPanel === 'provider' ? 'lang.wp_text_provider' : 'lang.wp_text_store') }}</p>
                <div id="spPushButtons">
                    <button type="button" class="btn btn-primary d-none" id="spPushOn"><i class="fa fa-bell"></i> {{ trans('lang.wp_turn_on') }}</button>
                    <button type="button" class="btn btn-default d-none" id="spPushTest"><i class="fa fa-paper-plane"></i> {{ trans('lang.wp_send_test') }}</button>
                    <button type="button" class="btn btn-outline-danger d-none" id="spPushOff">{{ trans('lang.wp_turn_off') }}</button>
                </div>
                <p class="text-muted small mt-3 mb-0">{{ trans('lang.wp_troubleshoot') }}</p>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/spideli-web-push.js') }}?v={{ @filemtime(public_path('js/spideli-web-push.js')) }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {   // after the layout's scripts (jQuery, Firebase)
        if (typeof $ === 'undefined' || typeof firebase === 'undefined' || typeof SpideliPush === 'undefined') { return; }
        var PANEL = @json($spPanel);
        var API = location.origin + '/api/web-push/panel';   // the website, same domain (spideli.com)
        var PANEL_URL = @json(url('/'));
        var T = {
            on: @json(trans('lang.wp_state_on')), off: @json(trans('lang.wp_state_off')), denied: @json(trans('lang.wp_state_denied')),
            unsupported: @json(trans('lang.wp_state_unsupported')), notSetUp: @json(trans('lang.wp_not_set_up')), checking: @json(trans('lang.wp_state_checking')),
            turnedOn: @json(trans('lang.wp_turned_on')), testTitle: @json(trans('lang.wp_test_title')), testBody: @json(trans('lang.wp_test_body')),
            codes: {
                sent: @json(trans('lang.wp_code_sent')), no_browser: @json(trans('lang.wp_code_no_browser')), sign_in: @json(trans('lang.wp_code_sign_in')),
                off: @json(trans('lang.wp_not_set_up')), not_designated: @json(trans('lang.wp_code_not_designated')), wrong_panel: @json(trans('lang.wp_code_wrong_panel')),
                failed: @json(trans('lang.wp_code_failed'))
            }
        };
        var ready = false;
        function msg(text, ok) {
            $('#spPushMsg').removeClass('d-none alert-success alert-danger').addClass(ok ? 'alert-success' : 'alert-danger').text(text);
        }
        function show(on) {
            var st = ready ? SpideliPush.state() : 'off';
            var label = !ready ? T.notSetUp : (st === 'unsupported' ? T.unsupported : (st === 'denied' ? T.denied : (on ? T.on : T.off)));
            $('#spPushState').text(label).removeClass('badge-secondary badge-success badge-danger')
                .addClass(on ? 'badge-success' : (st === 'denied' || st === 'unsupported' ? 'badge-danger' : 'badge-secondary'));
            $('#spPushOn').toggleClass('d-none', !ready || on || st === 'unsupported' || st === 'denied');
            $('#spPushTest, #spPushOff').toggleClass('d-none', !ready || !on);
        }
        /* The signed-in user's Firebase ID token (the panels sign in with Firebase). */
        function idToken() {
            return new Promise(function (resolve, reject) {
                var done = false;
                var stop = firebase.auth().onAuthStateChanged(function (u) {
                    if (done) { return; }
                    done = true;
                    if (typeof stop === 'function') { stop(); }
                    u ? u.getIdToken().then(resolve, reject) : reject(new Error('sign_in'));
                });
            });
        }
        function call(action, token, extra) {
            return idToken().then(function (id) {
                return fetch(API, {
                    method: 'POST',
                    headers: { 'Authorization': 'Bearer ' + id, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(Object.assign({ action: action, panel: PANEL, token: token || '' }, extra || {}))
                });
            }).then(function (r) { return r.json().catch(function () { return { ok: false, code: 'failed' }; }); })
              .then(function (d) { if (!d || !d.ok) { var e = new Error((d && d.code) || 'failed'); e.code = (d && d.code) || 'failed'; throw e; } return d; });
        }
        function say(e) { var c = (e && (e.code || e.message)) || 'failed'; msg(T.codes[c] || (c === 'denied' ? T.denied : T.codes.failed), false); }
        $(document).on('click', '#spPushMenu', function (ev) { ev.preventDefault(); $('#spPushModal').modal('show'); });
        $('#spPushOn').on('click', function () {
            var b = $(this).prop('disabled', true);
            SpideliPush.enable().then(function () { msg(T.turnedOn, true); show(true); }, function (e) { say(e); show(false); })
                .then(function () { b.prop('disabled', false); });
        });
        $('#spPushOff').on('click', function () { SpideliPush.disable().then(function () { show(false); }, function () { show(false); }); });
        $('#spPushTest').on('click', function () {
            call('test', '', { title: T.testTitle, body: T.testBody, panelUrl: PANEL_URL }).then(function (d) { msg(T.codes[d.code] || T.codes.sent, true); }, say);
        });
        $('#spPushState').text(T.checking);
        firebase.firestore().collection('settings').doc('notification_setting').get().then(function (doc) {
            var d = doc.exists ? doc.data() : {};
            var key = String(d.webPushVapidKey || '');
            if (d.webPushEnabled !== true || !/^B[A-Za-z0-9_-]{80,100}$/.test(key)) { show(false); return; }
            SpideliPush.configure({
                panel: PANEL, vapidKey: key,
                swUrl: @json(asset('spideli-push-sw.js') . '?v=' . @filemtime(public_path('spideli-push-sw.js'))),
                save: function (t) { return call('subscribe', t); },
                remove: function (t) { return call('unsubscribe', t); }
            });
            ready = true;
            // Allowed in the browser and not turned off here: renewed quietly (and refused quietly if not designated).
            SpideliPush.refresh().then(function (t) { show(!!t); }, function () { show(false); });
        }).catch(function (e) { console.warn('Spideli notifications: settings', e); show(false); });
    });
</script>
