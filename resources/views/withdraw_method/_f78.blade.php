{{-- F78: Wave (XOF) and Kratos Pay Mobile Money (Orange / MTN, Cameroon, XAF) as withdraw methods, in
     withdraw_method/{id}.wave {name, enable, accountName, mobile (E.164), currency} and .kratos {name, enable, accountName,
     provider (orange_money_cm | mtn_momo_cm), phone (9 digits, no +237), currency}. Offered when the admin switched
     "withdrawals" on in Settings > Payment Methods > Wave / Kratos Pay (isWithdrawEnabled). The admin pays them from the
     payout requests. Its own handlers (f78_setup / f78_edit / f78_delete, method "f78:…"), so the other methods' handlers
     never see these. Included by withdraw_method/create and withdraw_method/index. --}}
<script>
    var f78WmIndexUrl = '{{ route($wmIndex ?? 'withdraw-method') }}';
    var f78WithdrawSettings = Promise.all([
        database.collection('settings').doc('wave_settings').get(),
        database.collection('settings').doc('kratos_settings').get()
    ]).then(function (docs) {
        var on = function (doc) { var d = doc.exists ? doc.data() : null; return d && d.isWithdrawEnabled === true ? d : null; };
        return { wave: on(docs[0]), kratos: on(docs[1]) };
    }).catch(function (e) {
        console.error('F78 withdraw settings could not be read', e);
        return { wave: null, kratos: null };
    });
    var f78Labels = {
        wave: {!! json_encode(trans('lang.wm_wave')) !!},
        kratos: {!! json_encode(trans('lang.wm_kratos')) !!},
        orange_money_cm: {!! json_encode(trans('lang.kratos_orange_money_cm')) !!},
        mtn_momo_cm: {!! json_encode(trans('lang.kratos_mtn_momo_cm')) !!}
    };
    function f78Esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; });
    }
    /* The account the methods belong to: as the page itself finds it (a store employee works for the store's owner). */
    async function f78OwnerId() {
        if (typeof authRole === 'undefined' || authRole === 'vendor' || authRole === 'agency' || typeof empVendorId === 'undefined' || !empVendorId) {
            return vendorUserId;
        }
        try {
            var snap = await database.collection('vendors').doc(empVendorId).get();
            return snap.exists ? (snap.data().author || '') : '';
        } catch (e) {
            console.error('F78: store owner not found', e);
            return '';
        }
    }
    async function f78Doc() {
        var owner = await f78OwnerId();
        if (!owner) {
            return { owner: '', doc: null };
        }
        var snaps = await database.collection('withdraw_method').where('userId', '==', owner).get();
        return { owner: owner, doc: snaps.docs.length ? snaps.docs[0].data() : null };
    }
    /* Wave: the number of the Wave account, in the country of the admin's Wave account (its prefix, e.g. +221). */
    function f78WaveMobile(raw, prefix) {
        var v = String(raw || '').replace(/[\s().-]/g, '');
        if (v.indexOf('00') === 0) { v = '+' + v.slice(2); }
        if (v !== '' && v.charAt(0) !== '+' && prefix) { v = prefix + v; }
        if (!/^\+[0-9]{8,15}$/.test(v) || (prefix && v.indexOf(prefix) !== 0)) { return null; }
        return v;
    }
    /* Kratos Pay Mobile Money: a Cameroon number, 9 digits starting with 6, without +237. */
    function f78KratosPhone(raw) {
        var v = String(raw || '').replace(/\D/g, '');
        if (v.length === 12 && v.indexOf('237') === 0) { v = v.slice(3); }
        return /^6[0-9]{8}$/.test(v) ? v : null;
    }
    function f78Fields(method, s, obj) {
        obj = obj || {};
        var html = '<input type="hidden" value="f78:' + method + '" id="method_name">';
        html += '<div class="form-group row width-100"><label class="col-5 control-label">{{ trans('lang.wm_account_name') }}</label><div class="col-12">';
        html += '<input type="text" class="form-control f78_accountName" maxlength="80" value="' + f78Esc(obj.accountName) + '">';
        html += '<div class="form-text text-muted">{{ trans('lang.wm_account_name_help') }}</div></div></div>';
        if (method === 'wave') {
            var prefix = s && s.phonePrefix ? String(s.phonePrefix) : '';
            html += '<div class="form-group row width-100"><label class="col-5 control-label">{{ trans('lang.wm_wave_mobile') }}</label><div class="col-12">';
            html += '<input type="tel" class="form-control f78_mobile" maxlength="20" placeholder="' + f78Esc(prefix) + '…" value="' + f78Esc(obj.mobile || prefix) + '">';
            html += '<div class="form-text text-muted">' + f78Esc({!! json_encode(trans('lang.wm_wave_mobile_help')) !!}.replace(':prefix', prefix || '+')) + '</div></div></div>';
        } else {
            html += '<div class="form-group row width-100"><label class="col-5 control-label">{{ trans('lang.wm_kratos_operator') }}</label><div class="col-12">';
            html += '<select class="form-control f78_provider">';
            ['orange_money_cm', 'mtn_momo_cm'].forEach(function (p) {
                html += '<option value="' + p + '"' + (obj.provider === p ? ' selected' : '') + '>' + f78Esc(f78Labels[p]) + '</option>';
            });
            html += '</select></div></div>';
            html += '<div class="form-group row width-100"><label class="col-5 control-label">{{ trans('lang.wm_kratos_phone') }}</label><div class="col-12">';
            html += '<input type="tel" class="form-control f78_phone" maxlength="16" placeholder="6XXXXXXXX" value="' + f78Esc(obj.phone) + '">';
            html += '<div class="form-text text-muted">{{ trans('lang.wm_kratos_phone_help') }}</div></div></div>';
        }
        return html;
    }
    async function f78OpenModal(method, obj) {
        var s = (await f78WithdrawSettings)[method];
        $('.error_top').hide().html('');
        $('#addMethodModal').find('#method_title').text(f78Labels[method]);
        $('#append_fields').html(f78Fields(method, s, obj));
        $('#addMethodModal').modal('show');
    }
    function f78Error(msg) {
        $('.error_top').show().html('').append($('<p>').text(msg));
        window.scrollTo(0, 0);
    }
    /* The method as typed, checked; null after showing the error. */
    async function f78Read(method) {
        var s = (await f78WithdrawSettings)[method];
        if (!s) {
            f78Error({!! json_encode(trans('lang.wm_f78_off')) !!});
            return null;
        }
        var name = $.trim($('.f78_accountName').val() || '');
        if (name.length < 2) {
            f78Error({!! json_encode(trans('lang.wm_account_name_error')) !!});
            return null;
        }
        var obj = { name: method === 'wave' ? 'Wave' : 'Kratos Pay', enable: true, accountName: name.slice(0, 80),
            currency: method === 'wave' ? 'XOF' : 'XAF', updatedAt: firebase.firestore.FieldValue.serverTimestamp() };
        if (method === 'wave') {
            var prefix = s.phonePrefix ? String(s.phonePrefix) : '';
            obj.mobile = f78WaveMobile($('.f78_mobile').val(), prefix);
            if (!obj.mobile) {
                f78Error({!! json_encode(trans('lang.wm_wave_mobile_error')) !!}.replace(':prefix', prefix || '+'));
                return null;
            }
        } else {
            obj.provider = $('.f78_provider').val();
            obj.phone = f78KratosPhone($('.f78_phone').val());
            if (['orange_money_cm', 'mtn_momo_cm'].indexOf(obj.provider) < 0 || !obj.phone) {
                f78Error({!! json_encode(trans('lang.wm_kratos_phone_error')) !!});
                return null;
            }
        }
        return obj;
    }
    async function f78Save(method) {
        var obj = await f78Read(method);
        if (!obj) {
            return;
        }
        $('#add-method-btn').prop('disabled', true);
        try {
            var found = await f78Doc();
            if (!found.owner) {
                throw new Error('no owner');
            }
            var field = {};
            field[method] = obj;
            if (found.doc && found.doc.id) {
                await database.collection('withdraw_method').doc(found.doc.id).update(field);
            } else {
                var id = database.collection('tmp').doc().id;
                await database.collection('withdraw_method').doc(id).set(Object.assign({ id: id, userId: found.owner }, field));
            }
            window.location.href = f78WmIndexUrl;
        } catch (e) {
            console.error('F78 withdraw method not saved', e);
            f78Error({!! json_encode(trans('lang.wm_f78_not_saved')) !!});
            $('#add-method-btn').prop('disabled', false);
        }
    }
    $('#add-method-btn').on('click', function () {
        var m = String($('#method_name').val() || '');
        if (m === 'f78:wave' || m === 'f78:kratos') {
            f78Save(m.slice(4));
        }
    });

    /* withdraw_method/create: the two methods among the available ones. */
    if (document.getElementById('available_method')) {
        document.addEventListener('DOMContentLoaded', async function () {
            var s = await f78WithdrawSettings;
            var found = await f78Doc();
            ['wave', 'kratos'].forEach(function (m) {
                if (!s[m]) {
                    return;
                }
                var done = !!(found.doc && found.doc[m]);
                var html = '<div class="d-flex align-items-center mb-3 border-bottom pb-3">';
                html += '<div class="image d-flex align-items-center"><i class="fa ' + (m === 'wave' ? 'fa-mobile' : 'fa-money') + '" style="font-size:40px;width:90px;text-align:center"></i><h4 class="d-block text-center mt-2 text-dark ml-3">' + f78Esc(f78Labels[m]) + '</h4></div>';
                html += '<div class="ml-auto">';
                html += done ? '<span class="badge badge-success p-3"><i class="fa fa-check-circle"></i> {{ trans('lang.setup_done') }}</span>'
                    : '<a href="javascript:void(0)" data-f78="' + m + '" class="btn btn-danger" name="f78_setup">{{ trans('lang.setup') }}</a>';
                html += '</div></div>';
                $('#available_method').append(html);
            });
        });
        $(document).on('click', "a[name='f78_setup']", function () {
            f78OpenModal($(this).attr('data-f78'), {});
        });
    }

    /* withdraw_method/index: the saved ones, with edit and remove (called from getListData). */
    var f78Saved = {};
    async function f78ListHtml(data) {
        var s = await f78WithdrawSettings;
        var html = '';
        ['wave', 'kratos'].forEach(function (m) {
            if (!data[m] || !s[m]) {
                return;
            }
            f78Saved[m] = data[m];
            var detail = m === 'wave' ? data[m].mobile : (f78Labels[data[m].provider] || '') + ' ' + (data[m].phone || '');
            html += '<div class="method d-flex border-bottom pb-3 mb-3 justify-content-between align-items-center">';
            html += '<div class="image d-flex align-items-center col-md-6 pl-0"><i class="fa ' + (m === 'wave' ? 'fa-mobile' : 'fa-money') + '" style="font-size:40px;width:90px;text-align:center"></i>';
            html += '<div class="ml-3"><h4 class="d-block mt-2 mb-0 text-dark">' + f78Esc(f78Labels[m]) + '</h4><small class="text-muted">' + f78Esc(data[m].accountName) + ' · ' + f78Esc(detail) + '</small></div></div>';
            html += '<div class="action d-flex col-md-4 justify-content-end pr-0">';
            html += '<div class="edit pr-3"><a href="javascript:void(0)" data-f78="' + m + '" name="f78_edit" class="action-edit text-green">{{ trans('lang.edit') }}</a></div>';
            html += '<div class="delete"><a href="javascript:void(0)" data-f78="' + m + '" name="f78_delete" class="action-delete">{{ trans('lang.remove') }}</a></div>';
            html += '</div></div>';
        });
        return html;
    }
    $(document).on('click', "a[name='f78_edit']", function () {
        var m = $(this).attr('data-f78');
        f78OpenModal(m, f78Saved[m] || {});
    });
    $(document).on('click', "a[name='f78_delete']", async function () {
        var m = $(this).attr('data-f78');
        if (!confirm({!! json_encode(trans('lang.app_payment_method_delete_alert')) !!})) {
            return;
        }
        var found = await f78Doc();
        if (found.doc && found.doc.id) {
            var field = {};
            field[m] = firebase.firestore.FieldValue.delete();
            await database.collection('withdraw_method').doc(found.doc.id).update(field);
        }
        window.location.href = f78WmIndexUrl;
    });
</script>
