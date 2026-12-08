@include('auth.default')
{{-- Real Estate agency sign-up (client, 8 Dec: agencies sign up, sign in and work in the Store panel), laid out exactly like
     the store's sign-up page (auth/register: one box, a help line under each field, the phone with its country selector,
     the lists styled the same). The browser makes the Firebase sign-in (login e-mail + password); the server checks its
     token and creates the agency (re_agencies, waiting for the admin's check) and its owner account (users role "agency"). --}}
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') }}" rel="stylesheet">
<?php
    $countries = file_get_contents(public_path('countriesdata.json'));
    $countries = json_decode($countries);
    $countries = (array) $countries;
    $newcountries = [];
    $newcountriesjs = [];
    foreach ($countries as $keycountry => $valuecountry) {
        $newcountries[$valuecountry->phoneCode] = $valuecountry;
        $newcountriesjs[$valuecountry->phoneCode] = $valuecountry->code;
    }
?>
<div class="container">
    <div class="row page-titles ">

        <div class="col-md-12 align-self-center text-center">
            <h3 class="text-themecolor  ">{{ trans('lang.re_signup_title') }}</h3>
        </div>

        <div class="card-body">
        <div id="data-table_processing" class="page-overlay" style="display:none;">
            <div class="overlay-text">
                <img src="{{asset('images/spinner.gif')}}">
            </div>
        </div>
            <div class="error_top" style="{{ $error ? '' : 'display:none' }}">@if ($error)<p>{{ $error }}</p>@endif</div>
            <div class="alert alert-success" style="display:none;"></div>
            <div class="row restaurant_payout_create">
                <div class="restaurant_payout_create-inner">
                    <fieldset>
                        <legend>{{ trans('lang.re_agency_details') }}</legend>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_agency_name') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_name" maxlength="120">
                                <div class="form-text text-muted">{{ trans('lang.re_agency_name_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_legal_name') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_legal" maxlength="160">
                                <div class="form-text text-muted">{{ trans('lang.re_legal_name_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_registration_number') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_reg" maxlength="80">
                                <div class="form-text text-muted">{{ trans('lang.re_registration_number_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_licence_number') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_lic" maxlength="80">
                                <div class="form-text text-muted">{{ trans('lang.re_licence_number_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_section') }}<span class="required-field"></span></label>
                            <div class="col-7 custom-dropdown">
                                <select id="ra_section" class="form-control">
                                    <option value="">{{ trans('lang.re_choose') }}</option>
                                    @foreach ($sections as $sid => $sec)<option value="{{ $sid }}" data-regions="{{ json_encode($sec['regionIds']) }}">{{ $sec['name'] }}</option>@endforeach
                                </select>
                                <div class="form-text text-muted">{{ trans('lang.re_section_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.region') }}<span class="required-field"></span></label>
                            <div class="col-7 custom-dropdown">
                                <select id="ra_region" class="form-control">
                                    <option value="">{{ trans('lang.select_region') }}</option>
                                    @foreach ($regions as $rid => $rname)<option value="{{ $rid }}">{{ $rname }}</option>@endforeach
                                </select>
                                <div class="form-text text-muted">{{ trans('lang.re_region_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.email') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="email" class="form-control" id="ra_email" maxlength="160">
                                <div class="form-text text-muted">{{ trans('lang.re_agency_email_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50" id="phone-box">
                            <label class="col-3 control-label">{{ trans('lang.user_phone') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <select name="country" id="country_selector">
                                    <?php foreach ($newcountries as $keycy => $valuecy) { ?>
                                    <option code="<?php echo $valuecy->code; ?>" value="<?php echo $keycy; ?>">
                                        +<?php echo $valuecy->phoneCode; ?> {{ $valuecy->countryName }}</option>
                                    <?php } ?>
                                </select>
                                <input type="text" class="form-control user_phone" id="ra_phone" maxlength="20"
                                    onkeypress="return chkAlphabets2(event,'error2')">
                                <div id="error2" class="err"></div>
                                <div class="form-text text-muted w-50">{{ trans('lang.user_phone_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.address') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_address" maxlength="300" autocomplete="off" placeholder="{{ trans('lang.re_address_placeholder') }}">
                                <input type="hidden" id="ra_lat"><input type="hidden" id="ra_lng">
                                <div class="form-text text-muted">{{ trans('lang.re_address_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_city') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_city" maxlength="80">
                                <div class="form-text text-muted">{{ trans('lang.re_city_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_zip_code') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_zip" maxlength="20">
                                <div class="form-text text-muted">{{ trans('lang.re_zip_code_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.first_name') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_first" maxlength="60" onkeypress="return chkAlphabets(event,'error')">
                                <div id="error" class="err"></div>
                                <div class="form-text text-muted">{{ trans('lang.user_first_name_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.last_name') }}</label>
                            <div class="col-7">
                                <input type="text" class="form-control" id="ra_last" maxlength="60" onkeypress="return chkAlphabets(event,'error1')">
                                <div id="error1" class="err"></div>
                                <div class="form-text text-muted">{{ trans('lang.user_last_name_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_login_email') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="email" class="form-control" id="ra_login" maxlength="160" autocomplete="username">
                                <div class="form-text text-muted">{{ trans('lang.re_login_email_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.password') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="ra_pass" maxlength="64" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.user_password_help') }}</div>
                            </div>
                        </div>

                        <div class="form-group row width-50">
                            <label class="col-3 control-label">{{ trans('lang.re_password_again') }}<span class="required-field"></span></label>
                            <div class="col-7">
                                <input type="password" class="form-control" id="ra_pass2" maxlength="64" autocomplete="new-password">
                                <div class="form-text text-muted">{{ trans('lang.re_password_again_help') }}</div>
                            </div>
                        </div>

                    </fieldset>

                </div>
            </div>
        </div>

        <div class="form-group col-12 text-center">
            @include('auth.accept_terms', ['for' => 'store'])
            <button type="button" class="btn btn-primary" id="ra_submit"><i class="fa fa-save"></i>
                {{ trans('lang.re_signup_button') }}
            </button>

            <div class="or-line mb-4 ">
                <span>{{ trans('lang.or') }}</span>
            </div>

            <a href="{{ route('login') }}">

                <p class="text-center m-0"> {{ trans('lang.already_an_account') }} {{ trans('lang.sign_in') }}</p>

            </a>
        </div>


    </div>
</div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
<script src="{{ asset('js/crypto-js.js') }}"></script>
<script src="{{ asset('js/jquery.cookie.js') }}"></script>
<script src="{{ asset('js/jquery.validate.js') }}"></script>
@include('realestate._address_autocomplete')
<script>
    var RA_TEXT = {!! json_encode([
        'pickAddress' => trans('lang.re_signup_pick_address'),
        'required' => trans('lang.re_signup_required'),
        'passwords' => trans('lang.re_signup_passwords'),
        'failed' => trans('lang.re_save_failed'),
        'inUse' => trans('lang.re_email_in_use'),
        'region' => trans('lang.select_region'),
        'section' => trans('lang.re_choose'),
    ]) !!};
    var RA_REGIONS = {!! json_encode($regions) !!};
    var RA_REGION_COUNTRY = {!! json_encode($regionCountries) !!};   // region id => ISO country code (regions.countryCode)
    var RA_ADDRESS = { input: '#ra_address', lat: '#ra_lat', lng: '#ra_lng', city: '#ra_city', zip: '#ra_zip',
        country: function () { return RA_REGION_COUNTRY[$('#ra_region').val()] || ''; } };
    var database = firebase.firestore();

    $(document).ready(function () {
        jQuery("#country_selector").select2({
            templateResult: formatState,
            templateSelection: formatState2,
            placeholder: "Select Country",
            allowClear: true
        });
        jQuery("#ra_section").select2({ placeholder: RA_TEXT.section });
        jQuery("#ra_region").select2({ placeholder: RA_TEXT.region });
        // the default country code of the panel (as the store's sign-up page)
        database.collection('settings').doc('globalSettings').get().then(function (snapshot) {
            var g = snapshot.data();
            if (g && g.defaultCountryCode) {
                var code = g.defaultCountryCode.replace('+', '').trim();
                if ($("#country_selector option").filter(function () { return $(this).val() === code; }).length) {
                    $("#country_selector").val(code).trigger('change');
                }
            }
        }).catch(function () {});
        reAddressAutocomplete(RA_ADDRESS);
    });

    /* The region chosen sets the phone's country code and the country of the address suggestions (user, 8 Dec). */
    $('#ra_region').on('change', function () {
        var iso = RA_REGION_COUNTRY[$(this).val()] || '';
        if (iso) {
            var $opt = $('#country_selector option').filter(function () { return ($(this).attr('code') || '').toUpperCase() === iso.toUpperCase(); }).first();
            if ($opt.length && $('#country_selector').val() !== $opt.val()) { $('#country_selector').val($opt.val()).trigger('change'); }
        }
        if (RA_ADDRESS.restrict) { RA_ADDRESS.restrict(); }
    });

    /* Only the regions a section serves (all when it lists none). */
    $('#ra_section').on('change', function () {
        var regions = $(this).find('option:selected').data('regions') || [];
        var current = $('#ra_region').val();
        var $r = $('#ra_region').empty().append($('<option>').val('').text(RA_TEXT.region));
        Object.keys(RA_REGIONS).forEach(function (id) {
            if (!regions.length || regions.indexOf(id) !== -1) { $r.append($('<option>').val(id).text(RA_REGIONS[id])); }
        });
        $r.val(regions.length && regions.indexOf(current) === -1 ? '' : current).trigger('change');
    });

    function raShow(msg) { $('.error_top').html('<p></p>').find('p').text(msg); $('.error_top').show(); window.scrollTo(0, 0); }

    $('#ra_submit').on('click', async function () {
        var f = {
            name: $('#ra_name').val().trim(), legalName: $('#ra_legal').val().trim(), registrationNumber: $('#ra_reg').val().trim(),
            licenceNumber: $('#ra_lic').val().trim(), sectionId: $('#ra_section').val() || '', regionId: $('#ra_region').val() || '',
            email: $('#ra_email').val().trim(), countryCode: '+' + ($('#country_selector').val() || ''), phoneNumber: $('#ra_phone').val().trim(),
            address: $('#ra_address').val().trim(), city: $('#ra_city').val().trim(), zipCode: $('#ra_zip').val().trim(),
            latitude: $('#ra_lat').val(), longitude: $('#ra_lng').val(), firstName: $('#ra_first').val().trim(),
            lastName: $('#ra_last').val().trim(), loginEmail: $('#ra_login').val().trim().toLowerCase()
        };
        var pass = $('#ra_pass').val(), pass2 = $('#ra_pass2').val();
        if (!f.name || !f.sectionId || !f.regionId || !f.email || f.countryCode === '+' || !f.phoneNumber || !f.address || !f.firstName || !f.loginEmail || !pass) { raShow(RA_TEXT.required); return; }
        if (reMapsReady && (!f.latitude || !f.longitude)) { raShow(RA_TEXT.pickAddress); return; }   // a suggestion must be chosen when Maps works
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

    function chkAlphabets(event, msg) {
        if (!(event.which >= 97 && event.which <= 122) && !(event.which >= 65 && event.which <= 90)) {
            document.getElementById(msg).innerHTML = "{{trans('lang.accept_only_alphabets')}}";
            return false;
        } else {
            document.getElementById(msg).innerHTML = "";
            return true;
        }
    }

    function chkAlphabets2(event, msg) {
        if (!(event.which >= 48 && event.which <= 57)) {
            document.getElementById(msg).innerHTML = "{{trans('lang.accept_only_number')}}";
            return false;
        } else {
            document.getElementById(msg).innerHTML = "";
            return true;
        }
    }

    var newcountriesjs = '<?php echo json_encode($newcountriesjs); ?>';
    var newcountriesjs = JSON.parse(newcountriesjs);
    function formatState(state) {
        if (!state.id) {
            return state.text;
        }
        var baseUrl = "<?php echo URL::to('/');?>/scss/icons/flag-icon-css/flags";
        var $state = $(
            '<span><img src="' + baseUrl + '/' + newcountriesjs[state.element.value].toLowerCase() + '.svg" class="img-flag" /> ' + state.text + '</span>'
        );
        return $state;
    }
    function formatState2(state) {
        if (!state.id) {
            return state.text;
        }
        var baseUrl = "<?php echo URL::to('/');?>/scss/icons/flag-icon-css/flags"
        var $state = $(
            '<span><img class="img-flag" /> <span></span></span>'
        );
        $state.find("span").text(state.text);
        $state.find("img").attr("src", baseUrl + "/" + newcountriesjs[state.element.value].toLowerCase() + ".svg");
        return $state;
    }
</script>
