@include('auth.default')
{{-- Real Estate agency sign-up (client, 8 Dec: agencies sign up, sign in and work in the Store panel). The browser makes
     the Firebase sign-in (login e-mail + password); the server checks its token and creates the agency (re_agencies,
     waiting for the admin's check) and its owner account (users role "agency") together. --}}
<div class="container">
    <div class="row page-titles">
        <div class="col-md-12 align-self-center text-center">
            <h3 class="text-themecolor">{{ trans('lang.re_signup_title') }}</h3>
            <p class="text-muted">{{ trans('lang.re_signup_help') }}</p>
        </div>
        <div class="card-body">
            <div id="data-table_processing" class="page-overlay" style="display:none;"><div class="overlay-text"><img src="{{ asset('images/spinner.gif') }}"></div></div>
            <div class="error_top alert alert-danger" style="display:{{ $error ? 'block' : 'none' }}">{{ $error }}</div>
            <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                <fieldset>
                    <legend>{{ trans('lang.re_agency_details') }}</legend>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_name">{{ trans('lang.re_agency_name') }} *</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_name" maxlength="120"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_legal">{{ trans('lang.re_legal_name') }}</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_legal" maxlength="160"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_reg">{{ trans('lang.re_registration_number') }}</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_reg" maxlength="80"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_lic">{{ trans('lang.re_licence_number') }}</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_lic" maxlength="80"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_section">{{ trans('lang.re_section') }} *</label>
                        <div class="col-7"><select class="form-control" id="ra_section">
                            <option value="">{{ trans('lang.re_choose') }}</option>
                            @foreach ($sections as $sid => $sec)<option value="{{ $sid }}" data-regions="{{ json_encode($sec['regionIds']) }}">{{ $sec['name'] }}</option>@endforeach
                        </select></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_region">{{ trans('lang.re_region') }} *</label>
                        <div class="col-7"><select class="form-control" id="ra_region">
                            <option value="">{{ trans('lang.re_choose') }}</option>
                            @foreach ($regions as $rid => $rname)<option value="{{ $rid }}">{{ $rname }}</option>@endforeach
                        </select></div></div>
                </fieldset>
                <fieldset>
                    <legend>{{ trans('lang.re_contact') }}</legend>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_email">{{ trans('lang.email') }} *</label>
                        <div class="col-7"><input type="email" class="form-control" id="ra_email" maxlength="160"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_phone">{{ trans('lang.phone') }} *</label>
                        <div class="col-7 d-flex"><input type="text" class="form-control mr-2" style="max-width:90px" id="ra_cc" maxlength="6" placeholder="+237">
                            <input type="text" class="form-control" id="ra_phone" maxlength="20"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_address">{{ trans('lang.address') }} *</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_address" maxlength="300"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_city">{{ trans('lang.re_city') }}</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_city" maxlength="80"></div></div>
                </fieldset>
                <fieldset>
                    <legend>{{ trans('lang.re_login') }}</legend>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_first">{{ trans('lang.first_name') }} *</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_first" maxlength="60"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_last">{{ trans('lang.last_name') }}</label>
                        <div class="col-7"><input type="text" class="form-control" id="ra_last" maxlength="60"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_login">{{ trans('lang.re_login_email') }} *</label>
                        <div class="col-7"><input type="email" class="form-control" id="ra_login" maxlength="160" autocomplete="username"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_pass">{{ trans('lang.password') }} *</label>
                        <div class="col-7"><input type="password" class="form-control" id="ra_pass" maxlength="64" autocomplete="new-password"></div></div>
                    <div class="form-group row width-50"><label class="col-3 control-label" for="ra_pass2">{{ trans('lang.re_password_again') }} *</label>
                        <div class="col-7"><input type="password" class="form-control" id="ra_pass2" maxlength="64" autocomplete="new-password"></div></div>
                </fieldset>
            </div></div>
        </div>
        <div class="form-group col-12 text-center">
            @include('auth.accept_terms', ['for' => 'store'])
            <button type="button" class="btn btn-primary" id="ra_submit"><i class="fa fa-save"></i> {{ trans('lang.re_signup_button') }}</button>
            <a href="{{ route('login') }}"><p class="text-center m-0 mt-3">{{ trans('lang.already_an_account') }} {{ trans('lang.sign_in') }}</p></a>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="{{ asset('js/crypto-js.js') }}"></script>
<script src="{{ asset('js/jquery.cookie.js') }}"></script>
<script src="{{ asset('js/jquery.validate.js') }}"></script>
<script>
    var RA_TEXT = {!! json_encode([
        'required' => trans('lang.re_signup_required'),
        'passwords' => trans('lang.re_signup_passwords'),
        'terms' => trans('lang.accept_terms_required'),
        'failed' => trans('lang.re_save_failed'),
        'inUse' => trans('lang.re_email_in_use'),
    ]) !!};
    /* Only the regions a section serves (all when it has none listed). */
    $('#ra_section').on('change', function () {
        var regions = $(this).find('option:selected').data('regions') || [];
        $('#ra_region option').each(function () {
            var ok = !this.value || !regions.length || regions.indexOf(this.value) !== -1;
            $(this).prop('hidden', !ok);
            if (!ok && this.selected) { $('#ra_region').val(''); }
        });
    });
    function raShow(msg) { $('.error_top').text(msg).show(); window.scrollTo(0, 0); }
    $('#ra_submit').on('click', async function () {
        var f = {
            name: $('#ra_name').val().trim(), legalName: $('#ra_legal').val().trim(), registrationNumber: $('#ra_reg').val().trim(),
            licenceNumber: $('#ra_lic').val().trim(), sectionId: $('#ra_section').val(), regionId: $('#ra_region').val(),
            email: $('#ra_email').val().trim(), countryCode: $('#ra_cc').val().trim(), phoneNumber: $('#ra_phone').val().trim(),
            address: $('#ra_address').val().trim(), city: $('#ra_city').val().trim(), firstName: $('#ra_first').val().trim(),
            lastName: $('#ra_last').val().trim(), loginEmail: $('#ra_login').val().trim().toLowerCase()
        };
        var pass = $('#ra_pass').val(), pass2 = $('#ra_pass2').val();
        if (!f.name || !f.sectionId || !f.regionId || !f.email || !f.countryCode || !f.phoneNumber || !f.address || !f.firstName || !f.loginEmail || !pass) { raShow(RA_TEXT.required); return; }
        if (pass.length < 8 || pass !== pass2) { raShow(RA_TEXT.passwords); return; }
        if (!$('#accept_terms').is(':checked')) { $('.accept-terms-error').show(); return; }
        $('.error_top').hide(); $('#data-table_processing').show(); $('#ra_submit').prop('disabled', true);
        var created = null;
        try {
            created = await firebase.auth().createUserWithEmailAndPassword(f.loginEmail, pass);
        } catch (e) {
            $('#data-table_processing').hide(); $('#ra_submit').prop('disabled', false);
            raShow(e && e.code === 'auth/email-already-in-use' ? RA_TEXT.inUse : (e && e.message ? e.message : RA_TEXT.failed));
            return;
        }
        var data = Object.assign({}, f, { idToken: await created.user.getIdToken(), acceptTerms: '1' });
        $.ajax({ type: 'POST', url: "{{ route('register.agency.store') }}", data: data, headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
            .done(async function (r) {
                await firebase.auth().signOut().catch(function () {});
                window.location = r.redirect;
            })
            .fail(async function (x) {
                var r = x.responseJSON || {};
                if (!r.keep) { await created.user.delete().catch(function () {}); }   // no sign-in without its agency
                await firebase.auth().signOut().catch(function () {});
                $('#data-table_processing').hide(); $('#ra_submit').prop('disabled', false);
                raShow(r.message || RA_TEXT.failed);
            });
    });
</script>
