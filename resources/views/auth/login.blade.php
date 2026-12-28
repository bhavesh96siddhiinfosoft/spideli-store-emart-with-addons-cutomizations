<!doctype html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>

        <meta charset="utf-8">

        <meta name="viewport" content="width=device-width, initial-scale=1">

        <!-- CSRF Token -->

        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/x-icon" href="{{ asset('images/spideli-circle.png')}}">


        <!-- Fonts -->

        <link rel="dns-prefetch" href="//fonts.gstatic.com">

        <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">

        <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

        <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') }}" rel="stylesheet">

        <link href="{{ asset('css/style.css') }}" rel="stylesheet">

    </head>

    <body>
        <?php if (isset($_COOKIE['store_panel_color'])) { ?>
        <style type="text/css">
            a,
            a:hover,
            a:focus {
                color: <?php echo $_COOKIE['store_panel_color']; ?>;
            }

            .form-group.default-admin {
                padding: 10px;
                font-size: 14px;
                color: #000;
                font-weight: 600;
                border-radius: 10px;
                box-shadow: 0 0px 6px 0px rgba(0, 0, 0, 0.5);
                margin: 20px 10px 10px 10px;
            }

            .form-group.default-admin .crediantials-field {
                position: relative;
                padding-right: 15px;
                text-align: left;
                padding-top: 5px;
                padding-bottom: 5px;
            }

            .form-group.default-admin .crediantials-field>a {
                position: absolute;
                right: 0;
                top: 0;
                bottom: 0;
                margin: auto;
                height: 20px;
            }

            .btn-primary,
            .btn-primary.disabled,
            .btn-primary:hover,
            .btn-primary.disabled:hover {
                background: <?php echo $_COOKIE['store_panel_color']; ?>;
                border: 1px solid<?php echo $_COOKIE['store_panel_color']; ?>;
            }

            [type="checkbox"]:checked+label::before {
                border-right: 2px solid<?php echo $_COOKIE['store_panel_color']; ?>;
                border-bottom: 2px solid<?php echo $_COOKIE['store_panel_color']; ?>;
            }

            .form-material .form-control,
            .form-material .form-control.focus,
            .form-material .form-control:focus {
                background-image: linear-gradient(<?php echo $_COOKIE['store_panel_color']; ?>, <?php echo $_COOKIE['store_panel_color']; ?>), linear-gradient(rgba(120, 130, 140, 0.13), rgba(120, 130, 140, 0.13));
            }

            .btn-primary.active,
            .btn-primary:active,
            .btn-primary:focus,
            .btn-primary.disabled.active,
            .btn-primary.disabled:active,
            .btn-primary.disabled:focus,
            .btn-primary.active.focus,
            .btn-primary.active:focus,
            .btn-primary.active:hover,
            .btn-primary.focus:active,
            .btn-primary:active:focus,
            .btn-primary:active:hover,
            .open>.dropdown-toggle.btn-primary.focus,
            .open>.dropdown-toggle.btn-primary:focus,
            .open>.dropdown-toggle.btn-primary:hover,
            .btn-primary.focus,
            .btn-primary:focus,
            .btn-primary:not(:disabled):not(.disabled).active:focus,
            .btn-primary:not(:disabled):not(.disabled):active:focus,
            .show>.btn-primary.dropdown-toggle:focus {
                background: <?php echo $_COOKIE['store_panel_color']; ?>;
                border-color: <?php echo $_COOKIE['store_panel_color']; ?>;
                box-shadow: 0 0 0 0.2rem<?php echo $_COOKIE['store_panel_color']; ?>;
            }
            .error {
                color: red;
            }
        </style>
        <?php } ?>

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

        <section id="wrapper">

            <div class="login-register" <?php if (isset($_COOKIE['store_panel_color'])){ ?>
                style="background-color:<?php echo $_COOKIE['store_panel_color']; ?>; <?php } ?>">

                <div class="login-logo text-center py-3" style="margin-top:5%;">

                    <a href="#"
                        style="display: inline-block;background: #fff;padding: 10px;border-radius: 5px;">
                        <img
                            src="{{ asset('images/spideli_dark_logo.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/spideli_dark_logo.png') }}';" style="width: 50%;"> </a>

                </div>

                <div class="login-box card" style="margin-bottom:0%;">

                    <div class="card-body">

                        @if (count($errors) > 0)
                            @foreach ($errors->all() as $message)
                                <div class="alert alert-danger display-hide">
                                    <button class="close" data-close="alert"></button>
                                    <span>{{ $message }}</span>
                                </div>
                            @endforeach
                        @endif

                        {{-- Real Estate agencies (client, 8 Dec) --}}
                        @if (session('re_login_ok'))<div class="alert alert-success">{{ session('re_login_ok') }}</div>@endif
                        @if (session('re_login_error'))<div class="alert alert-danger">{{ session('re_login_error') }}</div>@endif
                        <form class="form-horizontal form-material" name="login" id="login-box" action="#">
                            @csrf
                            <div class="box-title m-b-20">{{ trans('lang.login') }}</div>
                            <div class="form-group ">
                                <div class="col-xs-12">
                                    <input class="form-control" placeholder="{{ trans('lang.email_address') }}" id="email"
                                        type="email" class="form-control @error('email') is-invalid @enderror"
                                        name="email" value="{{ old('email') }}" required autocomplete="email"
                                        autofocus>
                                </div>
                                <div class="error email_error"></div>

                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <div class="col-xs-12">
                                    <input id="password" placeholder="{{ trans('lang.password') }}" type="password"
                                        class="form-control @error('password') is-invalid @enderror" name="password"
                                        required autocomplete="current-password">
                                </div>
                                <div class="error password_error"></div>

                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                <div class="error" id="password_required"></div>
                            </div>
                            <div class="form-group">
                                <div class="col-xs-12">
                                    <label class="mb-4"><strong>{{ trans('lang.login_as') }}</strong></label>
                                   <div class="d-flex align-items-center gap-2 spideli-login-roles">{{-- 4 choices: they wrap (user, 9 Dec) --}}<style>.spideli-login-roles{flex-wrap:wrap;row-gap:8px}.spideli-login-roles .radio-inline label{white-space:nowrap}</style> 
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_vendor" value="vendor" checked>
                                        <label for="role_vendor"> {{ trans('lang.owner') }} </label>
                                    </div>
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_employee" value="employee">
                                        <label for="role_employee"> {{ trans('lang.employee') }} </label>
                                    </div>
                                    {{-- Real Estate agencies and their agents (client, 8 Dec) --}}
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_agency" value="agency">
                                        <label for="role_agency"> {{ trans('lang.re_login_agency') }} </label>
                                    </div>
                                    {{-- Real Estate property owners (user, 9 Dec) --}}
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_property_owner" value="property_owner">
                                        <label for="role_property_owner"> {{ trans('lang.reo_login_owner') }} </label>
                                    </div>
                                    {{-- Spideli Travel (client, 22 Dec): transport companies and their operators --}}
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_transport" value="transport_company">
                                        <label for="role_transport"> {{ trans('lang.trs_login_company') }} </label>
                                    </div>
                                    {{-- Car Rental (client's point 79): rental companies and their staff --}}
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_rental" value="rental_company">
                                        <label for="role_rental"> {{ trans('lang.rms_login_company') }} </label>
                                    </div>
                                    {{-- F11 Partner Panel (client, 11 Dec): finance, insurance and project management companies and their staff --}}
                                    <div class="radio radio-info radio-inline">
                                        <input type="radio" name="role" id="role_partner" value="partner">
                                        <label for="role_partner"> {{ trans('lang.pt_login_partner') }} </label>
                                    </div>
                                  </div>
                                </div>
                                <div class="error role_error"></div>
                                @error('role')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            <div class="forgot-password">
                                <p><a href="{{ url('forgot-password') }}" class="standard-link"
                                        target="_blank">{{ trans('lang.forgot_password') }}?</a></p>
                            </div>


                           

                            <div class="form-group text-center m-t-20">


                                <div class="col-xs-12">
                                    <button type="button" onclick="loginClick()" id="login_btn"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.login') }}
                                    </button>

                                    <button type="button" onclick="loginWithPhoneClick()" id="loginphon_btn"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.login') }} {{ trans('lang.with_phone') }}
                                    </button>
                                    <button type="button" onclick="googleAuth()"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">

                                        <i class="fa fa-google"> </i> {{ trans('lang.continue_with_google') }}

                                    </button>

                                    <div class="or-line mb-4 ">
                                        <span>{{ trans('lang.or') }}</span>
                                    </div>
                                    <a href="{{ route('register') }}" id="signup_btn"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.sign_up') }}
                                    </a>
                                    <a href="{{ route('register.phone') }}"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary"
                                        id="btn-signup-phone">

                                        <i class="fa fa-phone"> </i> {{ trans('lang.signup_with_phone') }}

                                    </a>
                                    <a href="{{ route('register.agency') }}" id="btn-signup-agency"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        <i class="fa fa-building"> </i> {{ trans('lang.re_signup_agency') }}
                                    </a>
                                    <a href="{{ route('register.owner') }}" id="btn-signup-property-owner"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        <i class="fa fa-home"> </i> {{ trans('lang.reo_signup_owner') }}
                                    </a>
                                    {{-- Spideli Travel (client, 22 Dec) --}}
                                    <a href="{{ route('register.travel') }}" id="btn-signup-transport"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        <i class="fa fa-bus"> </i> {{ trans('lang.trs_signup_company') }}
                                    </a>
                                    {{-- Car Rental (client's point 79) --}}
                                    <a href="{{ route('register.rental') }}" id="btn-signup-rental"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        <i class="fa fa-car"> </i> {{ trans('lang.rms_signup_company') }}
                                    </a>
                                    {{-- F11 Partner Panel (client, 11 Dec) --}}
                                    <a href="{{ route('register.partner') }}" id="btn-signup-partner"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        <i class="fa fa-handshake-o"> </i> {{ trans('lang.pt_signup_partner') }}
                                    </a>



                                </div>
                            </div>
                        </form>

                        <form class="form-horizontal form-material" name="loginwithphon" id="login-with-phone-box"
                            action="#" style="display:none;">
                            @csrf
                            <div class="box-title m-b-20">{{ trans('lang.login') }}</div>
                            <div class="form-group " id="phone-box">
                                <div class="col-xs-12">
                                    <select name="country" id="country_selector">
                                        <?php foreach ($newcountries as $keycy => $valuecy) { ?>
                                        <?php $selected = ''; ?>
                                        <option <?php echo $selected; ?> code="<?php echo $valuecy->code; ?>"
                                            value="<?php echo $keycy; ?>">
                                            +<?php echo $valuecy->phoneCode; ?> {{ $valuecy->countryName }}</option>
                                        <?php } ?>
                                    </select>
                                    <input class="form-control" placeholder="Phone" id="phone" type="text"
                                        class="form-control" name="phone" value="{{ old('phone') }}" required
                                        autocomplete="phone" autofocus>
                                </div>
                                @error('phone')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            <div class="form-group " id="otp-box" style="display:none;">
                                <input class="form-control" placeholder="OTP" id="verificationcode" type="text"
                                    class="form-control" name="otp" value="{{ old('otp') }}" required
                                    autocomplete="otp" autofocus>
                            </div>
                            <div id="recaptcha-container" style="display:none;"></div>

                            <div class="form-group text-center m-t-20">
                                <div class="col-xs-12">
                                    <button type="button" style="display:none;" onclick="applicationVerifier()"
                                        id="verify_btn"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.otp_verify') }}
                                    </button>
                                    <button type="button" style="display:none;" onclick="sendOTP()"
                                        id="sendotp_btn"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.otp_send') }}
                                    </button>
                                    <button type="button" onclick="loginBackClick()"
                                        class="btn btn-dark btn-lg btn-block text-uppercase waves-effect waves-light btn btn-primary">
                                        {{ trans('lang.login') }} {{ trans('lang.with_email') }}
                                    </button>
                                    <div class="error" id="password_required_new"></div>

                                </div>
                            </div>
                        </form>

                    </div>
                </div>

            </div>

        </section>

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
        <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
        <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
        <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
        <script src="{{ asset('js/crypto-js.js') }}"></script>
        <script src="{{ asset('js/jquery.cookie.js') }}"></script>
        <script src="{{ asset('js/jquery.validate.js') }}"></script>
        <script src="{{ asset('js/spideli-email-verification.js') }}"></script>
        <script>
            // F39: texts for an account whose e-mail is not confirmed yet
            var EV_TEXTS = {!! json_encode(['notVerified' => trans('lang.ev_not_verified'), 'resend' => trans('lang.ev_resend'), 'resent' => trans('lang.ev_resent'), 'failed' => trans('lang.ev_resend_failed')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        </script>

        <script type="text/javascript">
            var database = firebase.firestore();

            /* Whether the store this owner is working on has a subscription.
             *
             * A subscription belongs to the STORE, not the account - a vendor
             * with two stores subscribes each separately. Reading the account
             * copy let one subscribed store carry every store on the account
             * past the paywall.
             *
             * This screen has no access to the helpers in layouts/app.blade.php,
             * so it carries its own copy. It answers the same question as
             * storeIsSubscribed() there; keep the two in step.
             *
             * `users.vendorID` names the selected store. When it is missing or
             * names a store that is gone, the first store on the account is used,
             * which is what the panel itself settles on. */
            async function loginStoreIsSubscribed(ownerUserId) {
                try {
                    const stores = await database.collection('vendors')
                        .where('author', '==', ownerUserId).get();

                    const userSnapshot = await database.collection('users').doc(ownerUserId).get();

                    /* No store yet. A vendor subscribes before they create one,
                     * so the plan they paid for is on the account and there is
                     * nowhere else to look. Answering false here sent a vendor
                     * who had already paid back to the plans screen every time
                     * they signed in. Matches storeIsSubscribed() in
                     * layouts/store_helpers.blade.php - keep the two in step. */
                    if (stores.empty) {
                        const accountPlanId = userSnapshot.exists
                            ? userSnapshot.data().subscriptionPlanId : '';

                        return accountPlanId !== undefined && accountPlanId !== null && accountPlanId !== '';
                    }

                    const selectedId = userSnapshot.exists ? (userSnapshot.data().vendorID || '') : '';

                    let store = stores.docs[0].data();

                    if (selectedId) {
                        const match = stores.docs.find(function (doc) {
                            const data = doc.data();
                            return (data.id || doc.id) === selectedId;
                        });

                        if (match) {
                            store = match.data();
                        }
                    }

                    const planId = store.subscriptionPlanId;

                    return planId !== undefined && planId !== null && planId !== '';
                } catch (err) {
                    console.error("Could not read the store's subscription:", err);
                    return false;
                }
            }
            var subscriptionModel = false;
            var onlyPhoneNumber = '';
            var documentVerificationEnable = false;  
            var businessModel = database.collection('settings').doc("vendor");

            businessModel.get().then(async function(snapshots) {

                var businessModelSettings = snapshots.data();

                if (businessModelSettings.hasOwnProperty('subscription_model') &&

                    businessModelSettings.subscription_model == true) {

                    subscriptionModel = true;

                }

            });

            database.collection('settings').doc("document_verification_settings").get().then(function(snapshot) {
                if (snapshot.exists) {
                    var settings = snapshot.data();
                    documentVerificationEnable = !!settings.isStoreVerification;   // true only if explicitly true
                    console.log("Document Verification Setting Loaded:", {
                        isStoreVerification: settings.isStoreVerification,
                        documentVerificationEnable: documentVerificationEnable
                    });
                } else {
                    console.log("document_verification_settings document does not exist");
                }
            }).catch(err => {
                console.error("❌ Error loading document verification settings:", err);
            });
            
            var commissionModel = false;

            function loginClick() {

                var email = $("#email").val();
                var password = $("#password").val();
                var role = $('input[name="role"]:checked').val();   
                $(".email_error").hide();

                $(".password_error").hide();
                if(email=='') {

                    $(".email_error").show();

                    $(".email_error").html("");

                    $(".email_error").append("<p>{{ trans('lang.enter_owners_email') }}</p>");

                    window.scrollTo(0,0);

                    return;

                } else if(password=='') {

                    $(".password_error").show();

                    $(".password_error").html("");

                    $(".password_error").append("<p>{{ trans('lang.enter_owners_password_error') }}</p>");

                    window.scrollTo(0,0);

                    return;

                }else if (!role) {
                    $(".role_error").show();
                    $(".role_error").html("");
                    $(".role_error").append("<p>{{ trans('lang.please_select_login_role') }}</p>");
                    window.scrollTo(0,0);
                    return;
                   
                }
                firebase.auth().signInWithEmailAndPassword(email, password).then(function(result) {
                        // var userEmail = result.user.email;
                        var userEmail = result.user.email.toLowerCase().trim(); // Convert email to lowercase newly added 
                        console.log(userEmail);                      
                        database.collection("users").where("email", "==", userEmail).get().then(async function(snapshots) {
                            var userData = snapshots.docs[0].data();
                            // a Real Estate property owner is an owner of the Owners module (role driver + isOwner) with the Real Estate service
                            var reoOwner = userData.role === 'driver' && userData.isOwner === true && Array.isArray(userData.serviceTypes) && userData.serviceTypes.indexOf('real-estate-service') !== -1;
                            if (role === 'property_owner' && !reoOwner) {
                                $("#password_required").html("<p>{{ trans('lang.reo_not_owner') }}</p>").css('color','red');
                                return;
                            }
                            if (userData.role !== role && !(role === 'agency' && userData.role === 'agency_agent') && !(role === 'property_owner' && reoOwner) && !(role === 'partner' && userData.role === 'partner_staff') && !(role === 'transport_company' && userData.role === 'transport_operator') && !(role === 'rental_company' && userData.role === 'rental_staff')) {
                                $("#password_required").html(
                                    `<p>{{ trans('lang.selected_role') }} (${role}) {{ trans('lang.does_not_match_your_account_type') }} (${userData.role}).</p>`
                                ).css('color','red');
                                return;
                            }
                            // F39: an account that must confirm its e-mail first
                            if (window.spideliEmailVerification && spideliEmailVerification.blocked(result.user, userData)) {
                                $("#password_required").css('color', 'red');
                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                return;
                            }

                            if (!userData.active) {
                                $("#password_required").css('color','black').html(
                                    "<p>{{ trans('lang.waiting_for_approval') }}</p>"
                                );
                                return;
                            }
                            var userToken=result.user.getIdToken();
                            var uid=result.user.uid;
                            if (userData.active == true) {
                                if (userData.role == "vendor") {
                                    if (userData.hasOwnProperty('sectionId') && userData.sectionId != null && userData.sectionId != '') {
                                        await database.collection('sections').where('id', '==', userData.sectionId).get().then(async function(snapshots) {
                                            var section_data = snapshots.docs[0].data();
                                            if (section_data.adminCommision != null && section_data
                                                .adminCommision != '') {
                                                if (section_data.adminCommision.enable) {
                                                    commissionModel = true;
                                                }
                                            }
                                        });
                                    }
                                    // var userToken = result.user.getIdToken();
                                    // var uid = result.user.uid;
                                    var user = userData.id;
                                    var firstName = userData.firstName;
                                    var lastName = userData.lastName;
                                    var imageURL = userData.profilePictureURL;
                                    if (subscriptionModel || commissionModel) {
                                        /* The selected store's subscription, not
                                         * the account's - see the helper above. */
                                        if (await loginStoreIsSubscribed(userData.id)) {
                                            var isSubscribed = 'true';
                                        } else {

                                            var isSubscribed = 'false';
                                        }
                                    } else {

                                        var isSubscribed = '';
                                    }
                                    var url = "{{ route('setToken') }}";
                                    var idToken = await result.user.getIdToken().catch(function () { return ''; });   // F39: the server checks it
                                    $.ajax({
                                        type: 'POST',
                                        url: url,
                                        data: {
                                            id: uid,
                                            userId: user,
                                            email: email,
                                            password: password,
                                            firstName: firstName,
                                            lastName: lastName,
                                            profilePicture: imageURL,
                                            isSubscribed: isSubscribed,
                                            idToken: idToken
                                        },
                                        headers: {
                                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                        },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {   // F39: refused by the server
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                                      ? userData.isDocumentVerify 
                                                      : false;
                                                var isAutoVerified = userData.hasOwnProperty('isAutoVerify') 
                                                      ? userData.isAutoVerify 
                                                      : false;
                                                /* Same question as above, and it
                                                 * decides where they land. */
                                                if (isSubscribed === 'true') {
                                                    if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ) {                                                        
                                                        window.location = "{{ route('vendors.document') }}";
                                                    } else if(documentVerificationEnable && isAutoVerified){
                                                        window.location = "{{ route('dashboard') }}";
                                                    }else if(!documentVerificationEnable && isAutoVerified){
                                                        window.location = "{{ route('dashboard') }}";
                                                    }else{
                                                        window.location = "{{ route('dashboard') }}";
                                                    }
                                                } else {
                                                    if (subscriptionModel || commissionModel) {

                                                        window.location =
                                                            "{{ route('subscription-plan.show') }}";

                                                    } else {
                                                        // window.location = "{{ route('dashboard') }}";
                                                        if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ){                                                           
                                                            window.location = "{{ route('vendors.document') }}";
                                                        } else if(documentVerificationEnable && isAutoVerified){
                                                            window.location = "{{ route('dashboard') }}";
                                                        }else if(!documentVerificationEnable && isAutoVerified){
                                                            window.location = "{{ route('dashboard') }}";
                                                        }else{
                                                            window.location = "{{ route('dashboard') }}";
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    })

                                } else if (role === "agency") {
                                    /* Real Estate agency or agent: signed in like an employee; the server checks the
                                     * agency on each of its pages (re.agency). */
                                    var agencyToken = await result.user.getIdToken().catch(function () { return ''; });
                                    $.ajax({
                                        type: 'POST',
                                        url: "{{ route('setToken') }}",
                                        data: {
                                            id: uid, userId: userData.id || uid, email: email, password: password,
                                            firstName: userData.firstName || '', lastName: userData.lastName || '',
                                            profilePicture: userData.profilePictureURL || '', isSubscribed: '', idToken: agencyToken
                                        },
                                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                window.location = "{{ route('re.dashboard') }}";
                                            } else {
                                                $("#password_required").html("Login failed - token issue");
                                            }
                                        },
                                        error: function() {
                                            $("#password_required").html("Server error during login");
                                        }
                                    });
                                } else if (role === "rental_company") {
                                    /* Car Rental (client's point 79): a rental company's owner or staff, signed in as a transport
                                     * company; the server checks the company on each of its pages (rental). */
                                    var rentalToken = await result.user.getIdToken().catch(function () { return ''; });
                                    $.ajax({
                                        type: 'POST',
                                        url: "{{ route('setToken') }}",
                                        data: {
                                            id: uid, userId: userData.id || uid, email: email, password: password,
                                            firstName: userData.firstName || '', lastName: userData.lastName || '',
                                            profilePicture: userData.profilePictureURL || '', isSubscribed: '', idToken: rentalToken
                                        },
                                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                window.location = "{{ route('rm.dashboard') }}";
                                            } else {
                                                $("#password_required").html("Login failed - token issue");
                                            }
                                        },
                                        error: function() {
                                            $("#password_required").html("Server error during login");
                                        }
                                    });
                                } else if (role === "transport_company") {
                                    /* Spideli Travel (client, 22 Dec): a transport company's owner or operator, signed in like a
                                     * partner; the server checks the company on each of its pages (travel). */
                                    var travelToken = await result.user.getIdToken().catch(function () { return ''; });
                                    $.ajax({
                                        type: 'POST',
                                        url: "{{ route('setToken') }}",
                                        data: {
                                            id: uid, userId: userData.id || uid, email: email, password: password,
                                            firstName: userData.firstName || '', lastName: userData.lastName || '',
                                            profilePicture: userData.profilePictureURL || '', isSubscribed: '', idToken: travelToken
                                        },
                                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                window.location = "{{ route('tr.dashboard') }}";
                                            } else {
                                                $("#password_required").html("Login failed - token issue");
                                            }
                                        },
                                        error: function() {
                                            $("#password_required").html("Server error during login");
                                        }
                                    });
                                } else if (role === "partner") {
                                    /* F11 Partner Panel (client, 11 Dec): a partner company's owner or staff, signed in like an
                                     * agency; the server checks the company on each of its pages (partner). */
                                    var partnerToken = await result.user.getIdToken().catch(function () { return ''; });
                                    $.ajax({
                                        type: 'POST',
                                        url: "{{ route('setToken') }}",
                                        data: {
                                            id: uid, userId: userData.id || uid, email: email, password: password,
                                            firstName: userData.firstName || '', lastName: userData.lastName || '',
                                            profilePicture: userData.profilePictureURL || '', isSubscribed: '', idToken: partnerToken
                                        },
                                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                window.location = "{{ route('partner.dashboard') }}";
                                            } else {
                                                $("#password_required").html("Login failed - token issue");
                                            }
                                        },
                                        error: function() {
                                            $("#password_required").html("Server error during login");
                                        }
                                    });
                                } else if (role === "property_owner") {
                                    /* Real Estate property owner (user, 9 Dec): signed in like an agency; the server checks
                                     * the owner on each of its pages (re.owner). */
                                    var ownerToken = await result.user.getIdToken().catch(function () { return ''; });
                                    $.ajax({
                                        type: 'POST',
                                        url: "{{ route('setToken') }}",
                                        data: {
                                            id: uid, userId: userData.id || uid, email: email, password: password,
                                            firstName: userData.firstName || '', lastName: userData.lastName || '',
                                            profilePicture: userData.profilePictureURL || '', isSubscribed: '', idToken: ownerToken
                                        },
                                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                        success: function(data) {
                                            if (!data.access && data.reason === 'email_not_verified' && window.spideliEmailVerification) {
                                                $("#password_required").css('color', 'red');
                                                spideliEmailVerification.show(document.getElementById('password_required'), EV_TEXTS, email, password, '{{ app()->getLocale() }}');
                                                return;
                                            }
                                            if (data.access) {
                                                window.location = "{{ route('reo.dashboard') }}";
                                            } else {
                                                $("#password_required").html("Login failed - token issue");
                                            }
                                        },
                                        error: function() {
                                            $("#password_required").html("Server error during login");
                                        }
                                    });
                                } else if (role === "employee") {
                                    userToken.then(token => {
                                        $.ajax({
                                            type: 'POST',
                                            url: "{{ route('setToken') }}",
                                            data: {
                                                id: uid,
                                                userId: userData.id || uid,
                                                email: email,
                                                password: password,
                                                firstName: userData.firstName || '',
                                                lastName: userData.lastName || '',
                                                profilePicture: userData.profilePictureURL || '',
                                                isSubscribed: '',               
                                                role: role                     
                                            },
                                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                            success: function(data) {
                                                if (data.access) {
                                                    window.location = "{{ route('dashboard') }}";   // or employee-specific dashboard
                                                } else {
                                                    $("#password_required").html("Login failed - token issue");
                                                }
                                            },
                                            error: function() {
                                                $("#password_required").html("Server error during login");
                                            }
                                        });
                                    });
                                } else {
                                }
                            } else {
                                $("#password_required").css('color', 'black').html(
                                    "<p>{{ trans('lang.waiting_for_approval') }}</p>");
                                return false;
                            }

                        })

                    })
                    .catch(function(error) {
                        let message = '';

                        switch (error.code) {
                            case 'auth/user-not-found':
                                message = "{{ trans('lang.user_not_found') }}"; // or custom text
                                break;

                            case 'auth/wrong-password':
                                message = "{{ trans('lang.invalid_password') }}";
                                break;

                            case 'auth/invalid-email':
                                message = "{{ trans('lang.invalid_email_format') }}";
                                break;

                            case 'auth/too-many-requests':
                                message = "{{ trans('lang.too_many_attempts_try_later') }}";
                                break;

                            case 'auth/network-request-failed':
                                message = "{{ trans('lang.network_error') }}";
                                break;

                            default:
                                message = "{{ trans('lang.login_failed_try_again') }}";
                        }

                        $("#password_required")
                        .html("<p>" + message + "</p>");
                    });
                return false;
            }

            var provider = new firebase.auth.PhoneAuthProvider();

            function loginWithPhoneClick() {
                jQuery("#login-box").hide();
                jQuery("#login-with-phone-box").show();
                jQuery("#phone-box").show();
                jQuery("#recaptcha-container").show();
                jQuery("#sendotp_btn").show();
                window.recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
                    'size': 'invisible',
                    'callback': (response) => {}
                });
            }

            function loginBackClick() {
                jQuery("#login-box").show();
                jQuery("#login-with-phone-box").hide();
                jQuery("#sendotp_btn").hide();
            }

            function sendOTP() {

                if (jQuery("#phone").val() && jQuery("#country_selector").val()) {
                    var phoneNumber = '+' + jQuery("#country_selector").val() + '' + jQuery("#phone").val();
                    onlyPhoneNumber = jQuery("#phone").val();
                    database.collection("users").where("phoneNumber", "==", phoneNumber).where("role", "==", 'vendor').where(
                        "active", "==", true).get().then(async function(snapshots) {
                        if (snapshots.docs.length) {
                            var userData = snapshots.docs[0].data();
                            firebase.auth().signInWithPhoneNumber(phoneNumber, window.recaptchaVerifier)
                                .then(function(confirmationResult) {
                                    window.confirmationResult = confirmationResult;
                                    if (confirmationResult.verificationId) {
                                        jQuery("#phone-box").hide();
                                        jQuery("#recaptcha-container").hide();
                                        jQuery("#otp-box").show();
                                        jQuery("#verify_btn").show();
                                    }
                                });
                        } else {
                            jQuery("#password_required_new").html("{{trans('lang.user_is_inactive_or_not_found')}}");
                        }
                    });
                }
            }

            function applicationVerifier() {
                window.confirmationResult.confirm(document.getElementById("verificationcode").value)
                    .then(function(result) {                        
                        database.collection("users").where('phoneNumber', "==", result.user.phoneNumber /* onlyPhoneNumber */).get().then(
                            async function(snapshots_login) {
                                userData = snapshots_login.docs[0].data();
                                if (userData) {
                                    if (userData.role == "vendor" && userData.active == true) {
                                        if (userData.hasOwnProperty('sectionId') && userData.sectionId != null && userData.sectionId != '') {
                                            await database.collection('sections').where('id', '==', userData.sectionId).get().then(async function(snapshots) {
                                                var section_data = snapshots.docs[0].data();
                                                if (section_data.adminCommision != null && section_data
                                                    .adminCommision != '') {
                                                    if (section_data.adminCommision.enable) {
                                                        commissionModel = true;
                                                    }
                                                }
                                            });
                                        }
                                        var uid = userData.id;
                                        var user = userData.id;
                                        var firstName = userData.firstName;
                                        var phoneNumber = userData.phoneNumber;
                                        var lastName = userData.lastName;
                                        var imageURL = '';
                                        if (subscriptionModel || commissionModel) {
                                            /* The selected store's subscription,
                                             * not the account's. */
                                            if (await loginStoreIsSubscribed(userData.id)) {
                                                var isSubscribed = 'true';
                                            } else {

                                                var isSubscribed = 'false';
                                            }
                                        } else {

                                            var isSubscribed = '';
                                        }
                                        var url = "{{ route('setToken') }}";

                                        $.ajax({
                                            type: 'POST',
                                            url: url,
                                            data: {
                                                id: uid,
                                                userId: user,
                                                email: phoneNumber,
                                                password: '',
                                                firstName: firstName,
                                                lastName: lastName,
                                                profilePicture: imageURL,
                                                isSubscribed: isSubscribed
                                            },
                                            headers: {
                                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                            },
                                            success: function(data) {
                                                if (data.access) {
                                                    
                                                    var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                                      ? userData.isDocumentVerify 
                                                      : false;
                                                    var isAutoVerified = userData.hasOwnProperty('isAutoVerified') 
                                                      ? userData.isDocumentVerify 
                                                      : false;
                                                    /* Same question as above. */
                                                    if (isSubscribed === 'true') {
                                                       if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ) {                                                        
                                                            window.location = "{{ route('vendors.document') }}";
                                                        } else if(documentVerificationEnable && isAutoVerified){
                                                            window.location = "{{ route('dashboard') }}";
                                                        }else if(!documentVerificationEnable && isAutoVerified){
                                                            window.location = "{{ route('dashboard') }}";
                                                        }else{
                                                            window.location = "{{ route('dashboard') }}";
                                                        }
                                                    } else {
                                                        if (subscriptionModel || commissionModel) {

                                                            window.location =
                                                                "{{ route('subscription-plan.show') }}";

                                                        } else {
                                                            // window.location = "{{ route('dashboard') }}";
                                                           if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ) {                                                          
                                                                window.location = "{{ route('vendors.document') }}";
                                                            } else if(documentVerificationEnable && isAutoVerified){
                                                                window.location = "{{ route('dashboard') }}";
                                                            }else if(!documentVerificationEnable && isAutoVerified){
                                                                window.location = "{{ route('dashboard') }}";
                                                            }else{
                                                                window.location = "{{ route('dashboard') }}";
                                                            }
                                                        }
                                                    }
                                                    
                                                }
                                            }
                                        });

                                    } else {
                                        jQuery("#password_required_new").html("{{trans('lang.user_is_inactive_or_not_found')}}");
                                    }
                                }
                            })
                    }).catch(function(error) {
                        jQuery("#password_required_new").html(error.message);
                    });
            }            

            var newcountriesjs = '<?php echo json_encode($newcountriesjs); ?>';
            var newcountriesjs = JSON.parse(newcountriesjs);

            function formatState(state) {
                if (!state.id) {
                    return state.text;
                }
                var baseUrl = "<?php echo URL::to('/'); ?>/flags/120/";
                var $state = $(
                    '<span><img src="' + baseUrl + '/' + newcountriesjs[state.element.value].toLowerCase() +
                    '.png" class="img-flag" /> ' + state.text + '</span>'
                );
                return $state;
            }

            function formatState2(state) {
                if (!state.id) {
                    return state.text;
                }

                var baseUrl = "<?php echo URL::to('/'); ?>/flags/120/"
                var $state = $(
                    '<span><img class="img-flag" /> <span></span></span>'
                );
                $state.find("span").text(state.text);
                $state.find("img").attr("src", baseUrl + "/" + newcountriesjs[state.element.value].toLowerCase() + ".png");

                return $state;
            }

            jQuery(document).ready(function() {

                jQuery("#country_selector").select2({
                    templateResult: formatState,
                    templateSelection: formatState2,
                    placeholder: "{{trans('lang.select_country')}}",
                    allowClear: true
                });

            });
            var ref = database.collection('settings').doc("globalSettings");

            $(document).ready(function() {
                ref.get().then(async function(snapshots) {
                    var globalSettings = snapshots.data();
                    store_panel_color = globalSettings.store_panel_color;
                    setCookie('store_panel_color', store_panel_color, 365);
                })

            });

            function setCookie(cname, cvalue, exdays) {
                const d = new Date();
                d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
                let expires = "expires=" + d.toUTCString();
                document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
            }
            function googleAuth() {
                var provider=new firebase.auth.GoogleAuthProvider();
                firebase.auth().signInWithPopup(provider)
                    .then(function(result) {
                        var user=result.user;
                        saveUserData(user);
                    }).catch(function(error) {
                        console.error("Google Sign-In Error:",error.message);

                    });
            }



            function saveUserData(user) {
                jQuery('#data-table_processing').show();
                database.collection("users").doc(user.uid).get().then(async function(snapshots_login) {
                    var userData=snapshots_login.data();
                    if(userData) {
                        if(userData.role=="vendor"&&userData.active) {
                            var uid=userData.id;
                            var firstName=userData.firstName;
                            var phoneNumber=userData.phoneNumber;
                            var lastName=userData.lastName;
                            var imageURL='';
                            var documentVerify=userData.hasOwnProperty('isDocumentVerify')? userData.isDocumentVerify:false;
                            setCookie('documentVerify',documentVerify);
                            if(subscriptionModel||commisionModel) {
                                /* The selected store's subscription, not the account's. */
                                if (await loginStoreIsSubscribed(userData.id)) {
                                    var isSubscribed='true';
                                } else {
                                    var isSubscribed='false';
                                }
                            } else {
                                var isSubscribed='';
                            }
                            $.ajax({
                                type: 'POST',
                                url: "{{ route('setToken') }}",
                                data: {
                                    id: uid,
                                    userId: uid,
                                    email: phoneNumber,
                                    password: '',
                                    firstName: firstName,
                                    lastName: lastName,
                                    profilePicture: imageURL,
                                    provider: "google",
                                    isSubscribed:isSubscribed
                                },

                                headers: {
                                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                },

                                success: function(data) {
                                    if(data.access) {
                                        jQuery('#data-table_processing').hide();                                        
                                       
                                        var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                                ? userData.isDocumentVerify 
                                                : false;
                                        var isAutoVerified = userData.hasOwnProperty('isAutoVerified') 
                                                ? userData.isDocumentVerify 
                                                : false;
                                        /* Same question as above. */
                                        if (isSubscribed === 'true') {
                                            if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ) {                                                        
                                                window.location = "{{ route('vendors.document') }}";
                                            } else if(documentVerificationEnable && isAutoVerified){
                                                window.location = "{{ route('dashboard') }}";
                                            }else if(!documentVerificationEnable && isAutoVerified){
                                                window.location = "{{ route('dashboard') }}";
                                            }else{
                                                window.location = "{{ route('dashboard') }}";
                                            }
                                        } else {
                                            if (subscriptionModel || commissionModel) {

                                                window.location =
                                                    "{{ route('subscription-plan.show') }}";

                                            } else {
                                                // window.location = "{{ route('dashboard') }}";
                                                if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ){                                                           
                                                    window.location = "{{ route('vendors.document') }}";
                                                } else if(documentVerificationEnable && isAutoVerified){
                                                    window.location = "{{ route('dashboard') }}";
                                                }else if(!documentVerificationEnable && isAutoVerified){
                                                    window.location = "{{ route('dashboard') }}";
                                                }else{
                                                    window.location = "{{ route('dashboard') }}";
                                                }
                                            }
                                        }
                                    } else {
                                        jQuery('#data-table_processing').hide();
                                        $(".email_error").hide();
                                        $(".password_error").show();
                                        $(".password_error").html("");
                                        window.scrollTo(0,0);
                                        $(".password_error").append( "<p>{{ trans('lang.set_token_error') }}</p>");

                                    }

                                },

                                error: function() {
                                    jQuery('#data-table_processing').hide();
                                    $(".email_error").hide();
                                    $(".password_error").show();
                                    $(".password_error").html("");
                                    window.scrollTo(0,0);
                                    $(".password_error").append(
                                        "<p>{{ trans('lang.set_token_error') }}</p>");
                                }

                            });

                        } else {
                            jQuery('#data-table_processing').hide();
                            $(".email_error").hide();
                            $(".password_error").show();
                            $(".password_error").html("");
                            window.scrollTo(0,0);
                            $(".password_error").append("<p>{{ trans('lang.user_active_error') }}</p>");
                        }

                    } else {
                        var loginType='google';
                        var phoneNumber=user.phoneNumber||'';
                        var firstName=user.displayName? user.displayName.split(' ')[0]:'';
                        var lastName=user.displayName? user.displayName.split(' ')[1]:'';
                        var uuid=user.uid;
                        var email=user.email||'';
                        var photoURL=user.photoURL||'';
                        var createdAtman=firebase.firestore.Timestamp.fromDate(new Date());
                        var redirectUrl=
                            `{{ url('register') }}?uuid=${encodeURIComponent(uuid)}&loginType=${encodeURIComponent(loginType)}&phoneNumber=${encodeURIComponent(phoneNumber)}&firstName=${encodeURIComponent(firstName)}&lastName=${encodeURIComponent(lastName)}&email=${encodeURIComponent(email)}&photoURL=${encodeURIComponent(photoURL)}&createdAt=${createdAtman.toDate()}`;
                        jQuery('#data-table_processing').hide();
                        window.location.href=redirectUrl;
                    }

                }).catch(function(error) {
                    console.log(error);
                    jQuery('#data-table_processing').hide();
                    $(".email_error").hide();
                    $(".password_error").show();
                    $(".password_error").html("");
                    window.scrollTo(0,0);
                    $(".password_error").append("<p>"+error.message+"</p>");

                });

            }
        </script>

    </body>

</html>
