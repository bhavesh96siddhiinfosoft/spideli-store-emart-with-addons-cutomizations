<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="icon" id="favicon" type="image/x-icon" href="{{ asset('images/logo-light-icon.png') }}">

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
    <!-- Styles -->
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"rel="stylesheet">
    <!-- @yield('style') -->
    @include('layouts.network')
</head>

<body>

    <div class="page-wrapper pl-0 p-5">

        <div class="subscription-checkout">

            <div class="container position-relative">

                <div id="data-table_processing" class="page-overlay" style="display:none;">
                    <div class="overlay-text">
                        <img src="{{asset('images/spinner.gif')}}">
                    </div>
                </div>

                <div class="subscription-section">
                    <div class="subscription-section-inner">
                        <div class="card border">
                            <div class="card-header border-0">
                                <div class="d-flex align-items-center">
                                    <a href="{{ route('subscription-plan.show') }}">
                                    <span class="mdi mdi-arrow-left mr-3 text-dark-2"></span>
                                    </a>
                                    <h6 class="text-dark-2 h6 mb-0">{{ trans('lang.shift_to_plan') }}</h6>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row" id="plan-details"></div>
                                <div class="pay-method-section pt-4">
                                    <h6 class="text-dark-2 h6 mb-3 pb-3">{{ trans('lang.pay_via_online') }}</h6>
                                    <div class="row">
                                        <div class="col-md-4 d-none" id="wallet_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/wallet_icon_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <h6 class="text-dark-2 h6 mb-0">{{ trans('lang.my_wallet') }} <b class="ml-2">(<span id="wallet_amount"></span>)</b></h6>
                                                    <input type="radio" id="wallet" name="payment_method" value="wallet" checked=""> 
                                                    <label class="control-label mb-0" for="wallet"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="user_wallet_amount">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paypal_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paypal_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paypal" name="payment_method"
                                                        value="paypal">
                                                    {{ trans('lang.pay_pal') }} <label class="control-label mb-0" for="paypal"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="ispaypalSandboxEnabled">
                                                    <input type="hidden" id="paypalKey">
                                                    <input type="hidden" id="paypalSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="stripe_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/stripe_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="stripe" name="payment_method"
                                                        value="stripe">
                                                    {{ trans('lang.stripe') }} <label class="control-label mb-0" for="stripe"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="isStripeSandboxEnabled">
                                                    <input type="hidden" id="stripeKey">
                                                    <input type="hidden" id="stripeSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paystack_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paystack_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paystack" name="payment_method"
                                                        value="paystack">
                                                    {{ trans('lang.pay_stack') }} <label class="control-label mb-0" for="paystack"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="paystack_isEnabled">
                                                    <input type="hidden" id="paystack_isSandbox">
                                                    <input type="hidden" id="paystack_public_key">
                                                    <input type="hidden" id="paystack_secret_key">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="razorpay_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/razorpay_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="razorpay" name="payment_method"
                                                        value="razorpay">
                                                    {{ trans('lang.razorpay') }} <label class="control-label mb-0" for="razorpay"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="isEnabled">
                                                    <input type="hidden" id="isSandboxEnabled">
                                                    <input type="hidden" id="razorpayKey">
                                                    <input type="hidden" id="razorpaySecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="payfast_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/payfast_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="payfast" name="payment_method"
                                                        value="payfast">
                                                    {{ trans('lang.pay_fast') }} <label class="control-label mb-0" for="payfast"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="payfast_isEnabled">
                                                    <input type="hidden" id="payfast_isSandbox">
                                                    <input type="hidden" id="payfast_merchant_key">
                                                    <input type="hidden" id="payfast_merchant_id">
                                                    <input type="hidden" id="payfast_notify_url">
                                                    <input type="hidden" id="payfast_return_url">
                                                    <input type="hidden" id="payfast_cancel_url">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="mercadopago_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/mercado_pago_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="mercadopago" name="payment_method"
                                                        value="mercadopago">
                                                    {{ trans('lang.mercadopago') }} <label class="control-label mb-0"
                                                        for="mercadopago"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="mercadopago_isEnabled">
                                                    <input type="hidden" id="mercadopago_isSandbox">
                                                    <input type="hidden" id="mercadopago_public_key">
                                                    <input type="hidden" id="mercadopago_access_token">
                                                    <input type="hidden" id="title">
                                                    <input type="hidden" id="quantity">
                                                    <input type="hidden" id="unit_price">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="flutterWave_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/flutterwave_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="flutterwave" name="payment_method"
                                                        value="flutterwave">
                                                    {{ trans('lang.flutter_wave') }} <label class="control-label mb-0"
                                                        for="flutterwave"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="flutterWave_isEnabled">
                                                    <input type="hidden" id="flutterWave_isSandbox">
                                                    <input type="hidden" id="flutterWave_encryption_key">
                                                    <input type="hidden" id="flutterWave_public_key">
                                                    <input type="hidden" id="flutterWave_secret_key">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paytm_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paytm_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paytm" name="payment_method"
                                                        value="paytm">
                                                    {{ trans('lang.paytm') }} <label class="control-label mb-0" for="paytm"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="midtrans_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/mindtrans_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="midtrans" name="payment_method"
                                                        value="midtrans">
                                                    {{ trans('lang.midtrans') }} <label class="control-label mb-0" for="midtrans"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="midtrans_enable">
                                                    <input type="hidden" id="midtrans_serverKey">
                                                    <input type="hidden" id="midtrans_image">
                                                    <input type="hidden" id="midtrans_isSandbox">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="orangepay_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/orangemoney_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="orangepay" name="payment_method"
                                                        value="orangepay">
                                                    {{ trans('lang.orangepay') }} <label class="control-label mb-0"
                                                        for="orangepay"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="orangepay_auth">
                                                    <input type="hidden" id="orangepay_clientId">
                                                    <input type="hidden" id="orangepay_clientSecret">
                                                    <input type="hidden" id="orangepay_image">
                                                    <input type="hidden" id="orangepay_isSandbox">
                                                    <input type="hidden" id="orangepay_merchantKey">
                                                    <input type="hidden" id="orangepay_cancelUrl">
                                                    <input type="hidden" id="orangepay_notifyUrl">
                                                    <input type="hidden" id="orangepay_returnUrl">
                                                    <input type="hidden" id="orangepay_enable">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- #92 MyCoolPay: shown below when enabled and the currency is XAF --}}
                                        <div class="col-md-4 d-none" id="mycoolpay_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-mobile" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="mycoolpay" name="payment_method"
                                                        value="mycoolpay">
                                                    {{ trans('lang.mycoolpay') }} <label class="control-label mb-0"
                                                        for="mycoolpay"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- #92 MyPVIT: shown below when enabled, set up, and the currency is XAF --}}
                                        <div class="col-md-4 d-none" id="mypvit_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-mobile" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="mypvit" name="payment_method"
                                                        value="mypvit">
                                                    {{ trans('lang.mypvit') }} <label class="control-label mb-0"
                                                        for="mypvit"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- #92 Sebpay Cameroun: shown below when enabled, with its keys, for a store paying in XAF --}}
                                        <div class="col-md-4 d-none" id="sebpay_cm_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-mobile" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="sebpay_cm" name="payment_method"
                                                        value="sebpay_cm">
                                                    {{ trans('lang.sebpay_cm') }} <label class="control-label mb-0"
                                                        for="sebpay_cm"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- #92 Sebpay Guinée: shown below when enabled, with its keys, for a store paying in GNF --}}
                                        <div class="col-md-4 d-none" id="sebpay_gn_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-mobile" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="sebpay_gn" name="payment_method"
                                                        value="sebpay_gn">
                                                    {{ trans('lang.sebpay_gn') }} <label class="control-label mb-0"
                                                        for="sebpay_gn"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- F78 Wave: shown below when enabled, with its key, for a store paying in XOF --}}
                                        <div class="col-md-4 d-none" id="wave_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-mobile" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="wave" name="payment_method"
                                                        value="wave">
                                                    {{ trans('lang.wave') }} <label class="control-label mb-0"
                                                        for="wave"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- F78 Kratos Pay: shown below when enabled, with its keys, for a store paying in XAF --}}
                                        <div class="col-md-4 d-none" id="kratos_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-credit-card" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="kratos" name="payment_method"
                                                        value="kratos">
                                                    {{ trans('lang.kratos') }} <label class="control-label mb-0"
                                                        for="kratos"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        {{-- #92 PI-SPI: shown below when enabled and set up, for a store paying in XOF --}}
                                        <div class="col-md-4 d-none" id="pispi_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <i class="fa fa-university" style="font-size:28px"></i>
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="pispi" name="payment_method"
                                                        value="pispi">
                                                    {{ trans('lang.pispi') }} <label class="control-label mb-0"
                                                        for="pispi"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="xendit_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/xendit_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="xendit" name="payment_method"
                                                        value="xendit">
                                                    {{ trans('lang.xendit') }} <label class="control-label mb-0" for="xendit"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="xendit_enable">
                                                    <input type="hidden" id="xendit_apiKey">
                                                    <input type="hidden" id="xendit_image">
                                                    <input type="hidden" id="xendit_isSandbox">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="card-footer border-top">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h6 class="text-dark-2 h6 mb-0 font-weight-semibold">{{ trans('lang.pay') }} <span id="subtotal"></span></h6>
                                    <div class="edit-form-group btm-btn text-right">
                                        <div class="card-block-active-plan d-none">
                                            <a href="{{ route('home') }}" class="btn btn-default rounded-full mr-2">{{ trans('lang.cancel_plan') }}</a>
                                            <button type="button" class="btn-primary btn rounded-full" onclick="finalCheckout()">{{ trans('lang.proceed_to_pay') }}</button>
                                        </div>
                                        <div class="card-block-new-plan d-none">
                                            <a href="{{ route('subscription-plan.show') }}" class="btn btn-default rounded-full mr-2">{{ trans('lang.cancel') }}</a>
                                            <button type="button" class="btn-primary btn rounded-full" onclick="finalCheckout()">{{ trans('lang.choose_plan') }}</button>
                                        </div>
                                        <div class="input-box">
                                            <input type="hidden" id="sub_total">
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
    <script src="{{ asset('js/crypto-js.js') }}"></script>
    <script src="{{ asset('js/jquery.cookie.js') }}"></script>
    <script src="{{ asset('js/jquery.validate.js') }}"></script>

    {{-- This page renders its own <html>, so it gets nothing from
         layouts/app.blade.php. The store helpers it calls live here. --}}
    @include('layouts.store_helpers')

    <script type="text/javascript">
    
        jQuery('#data-table_processing').show();

        var database = firebase.firestore();
        var currentCurrency = '';
        var currencyAtRight = false;
        var decimal_degits = 0;
        var currencyData = '';
        var refCurrency = storeCurrencyRef();
        refCurrency.get().then(async function(snapshots) {
            currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });

        var wallet_amount = 0;
        var fcmToken = '';
        var id_order = database.collection('tmp').doc().id;
        var userId = "<?php echo $userId; ?>";
        var planId = "<?php echo $planId; ?>";
        var sectionId="<?php echo $sectionId; ?>";
        
        var planData = '';
        var expiryDay = '';
        var vendorId=null;
        
        var commisionModel = false;
        var AdminCommission = '';
        var activeSubscriptionData = '';
        database.collection('users').where('id','==',userId).get().then(async function(snapshot) {
                var userData=snapshot.docs[0].data();
                if(userData.hasOwnProperty('vendorID')&&userData.vendorID!=''&&userData.vendorID!=null) {
                    vendorId=userData.vendorID;
                }
                await getCommissionDataBySection();
            });
        
        var activeSubscriptionId = '';
        var subscriptionHistory = database.collection('subscription_history').where('user_id', '==', userId).orderBy('createdAt', 'desc');
        subscriptionHistory.get().then(async function(snapshot) {
            if (snapshot.docs.length > 0) {
                var data = snapshot.docs[0].data();
                activeSubscriptionId = data.subscription_plan.id;
                activeSubscriptionData = data.subscription_plan;                
            }
        });

        var ref=database.collection('settings').doc("globalSettings");
        ref.get().then(async function(snapshots) {
            var globalSettings=snapshots.data();
            store_panel_color=globalSettings.store_panel_color;               
            setCookie('store_panel_color',store_panel_color,365);
        })

        function setCookie(cname,cvalue,exdays) {
            const d=new Date();
            d.setTime(d.getTime()+(exdays*24*60*60*1000));
            let expires="expires="+d.toUTCString();
            document.cookie=cname+"="+cvalue+";"+expires+";path=/";
        }

        
        var planRef = database.collection('subscription_plans').where('id', '==', planId);
        planRef.get().then(async function(snapshot) {
            await storeCurrencyReady();
            planData = snapshot.docs[0].data();
            if (!planSoldInRegion(planData, await resolvePlanRegionId())) {
                window.location.href = "{{ route('subscription-plan.show') }}";   // opened by its link: not sold in this region
                return;
            }
            if(planData.expiryDay!='-1') {
            var currentDate = new Date();
            currentDate.setDate(currentDate.getDate() + parseInt(planData.expiryDay));
            expiryDay = firebase.firestore.Timestamp.fromDate(currentDate);
            }else{
                expiryDay=null
            }
            if (currencyAtRight) {
                var html = parseFloat(planData.price).toFixed(decimal_degits) + currentCurrency;
            } else {
                var html = currentCurrency + parseFloat(planData.price).toFixed(decimal_degits);
            }
            $('#subtotal').html(html);
            $('#sub_total').val(planData.price);
            showPlanDetail(activeSubscriptionData, planData);
        });

        async function showPlanDetail(activePlan='', choosedPlan) {
            
            let html = '';
            
            let choosedPlan_price = currencyAtRight ? parseFloat(choosedPlan.price).toFixed(decimal_degits) + currentCurrency
            : currentCurrency + parseFloat(choosedPlan.price).toFixed(decimal_degits);

            if(activePlan){

                $(".card-block-active-plan").removeClass('d-none');

                let activePlan_price = currencyAtRight ? parseFloat(activePlan.price).toFixed(decimal_degits) + currentCurrency
                : currentCurrency + parseFloat(activePlan.price).toFixed(decimal_degits);

                html += ` 
                <div class="col-md-8">
                    <div class="subscription-card-left"> 
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${activePlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${activePlan.isCommissionPlan == true ? "{{trans('lang.commission')}}" : activePlan.name}</h2>
                                    </div>
                                    <h3 class="text-dark-2">${activePlan.isCommissionPlan == true ? AdminCommission + " {{trans('lang.plan')}}" : activePlan_price}</h3>
                                    <p>${activePlan.isCommissionPlan == true ? "{{ trans('lang.free') }}" : activePlan.expiryDay==-1? "{{ trans('lang.unlimited') }}": activePlan.expiryDay + "{{trans('lang.days')}}" }   </p>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <img src="{{asset('images/left-right-arrow.png')}}">
                            </div>
                            <div class="col-md-5">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${choosedPlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${choosedPlan.name}
                                        </h2>
                                    </div>
                                    <h3 class="text-dark-2">${choosedPlan_price}</h3>
                                    <p>${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="subscription-card-right">
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans('lang.validity')}}</span>
                            <span class="font-weight-semibold">${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans('lang.price')}}</span>
                            <span class="font-weight-semibold">${choosedPlan_price}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans("lang.bill_status")}}</span>
                            <span class="font-weight-semibold">{{trans("lang.migrate_to_new_plan")}}</span>
                        </div>
                    </div>
                </div>`;

            }else{

                $(".card-block-new-plan").removeClass('d-none');

                html += ` 
                <div class="col-md-8">
                    <div class="subscription-card-left"> 
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${choosedPlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${choosedPlan.name}
                                        </h2>
                                    </div>
                                    <h3 class="text-dark-2">${choosedPlan_price}</h3>
                                    <p>${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="subscription-card-right">
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans('lang.validity')}}</span>
                            <span class="font-weight-semibold">${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans('lang.price')}}</span>
                            <span class="font-weight-semibold">${choosedPlan_price}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans("lang.bill_status")}}</span>
                            <span class="font-weight-semibold">{{trans("lang.migrate_to_new_plan")}}</span>
                        </div>
                    </div>
                </div>`;
            }
            $("#plan-details").html(html);
            jQuery('#data-table_processing').hide();
        }

        var userDetailsRef = database.collection('users').where('id', "==", userId);
        var uservendorDetailsRef = database.collection('users');
        var razorpaySettings = database.collection('settings').doc('razorpaySettings');
        var stripeSettings = database.collection('settings').doc('stripeSettings');
        var paypalSettings = database.collection('settings').doc('paypalSettings');
        var walletSettings = database.collection('settings').doc('walletSettings');
        var payFastSettings = database.collection('settings').doc('payFastSettings');
        var payStackSettings = database.collection('settings').doc('payStack');
        var flutterWaveSettings = database.collection('settings').doc('flutterWave');
        var MercadoPagoSettings = database.collection('settings').doc('MercadoPago');
        var XenditSettings = database.collection('settings').doc('xendit_settings');
        var Midtrans_settings = database.collection('settings').doc('midtrans_settings');
        var OrangePaySettings = database.collection('settings').doc('orange_money_settings');

        var authorName = '';
        var authorEmail = '';
        var documentVerificationEnable = false; 
        $(document).ready(function() {
            var today = new Date().toISOString().slice(0, 16);
            getUserDetails();
            database.collection('settings').doc("document_verification_settings").get().then(function(snapshot) {
                if (snapshot.exists) {
                    var settings = snapshot.data();
                    documentVerificationEnable = !!settings.isStoreVerification;   
                    
                } else {
                    console.log("document_verification_settings document does not exist");
                }
            }).catch(err => {
                console.error("❌ Error loading document verification settings:", err);
            });
        });

        async function getUserDetails() {

            razorpaySettings.get().then(async function(razorpaySettingsSnapshots) {
                razorpaySetting = razorpaySettingsSnapshots.data();
                if (razorpaySetting.isEnabled) {
                    var isEnabled = razorpaySetting.isEnabled;
                    $("#isEnabled").val(isEnabled);
                    var isSandboxEnabled = razorpaySetting.isSandboxEnabled;
                    $("#isSandboxEnabled").val(isSandboxEnabled);
                    var razorpayKey = razorpaySetting.razorpayKey;
                    $("#razorpayKey").val(razorpayKey);
                    var razorpaySecret = razorpaySetting.razorpaySecret;
                    $("#razorpaySecret").val(razorpaySecret);
                    if(isEnabled){
                        $("#razorpay_box").removeClass('d-none');
                    }
                }
            });

            stripeSettings.get().then(async function(stripeSettingsSnapshots) {
                stripeSetting = stripeSettingsSnapshots.data();
                if (stripeSetting.isEnabled) {
                    var isEnabled = stripeSetting.isEnabled;
                    var isSandboxEnabled = stripeSetting.isSandboxEnabled;
                    $("#isStripeSandboxEnabled").val(isSandboxEnabled);
                    var stripeKey = stripeSetting.stripeKey;
                    $("#stripeKey").val(stripeKey);
                    var stripeSecret = stripeSetting.stripeSecret;
                    $("#stripeSecret").val(stripeSecret);
                    if(isEnabled){
                        $("#stripe_box").removeClass('d-none');
                    }
                }
            });

            paypalSettings.get().then(async function(paypalSettingsSnapshots) {
                paypalSetting = paypalSettingsSnapshots.data();
                if (paypalSetting.isEnabled) {
                    var isEnabled = paypalSetting.isEnabled;
                    var isLive = paypalSetting.isLive;
                    if (isLive) {
                        $("#ispaypalSandboxEnabled").val(false);
                    } else {
                        $("#ispaypalSandboxEnabled").val(true);
                    }
                    var paypalAppId = paypalSetting.paypalClient;
                    $("#paypalKey").val(paypalSetting.paypalClient);
                    var paypalSecret = paypalSetting.paypalSecret;
                    $("#paypalSecret").val(paypalSecret);
                    if(isEnabled){
                        $("#paypal_box").removeClass('d-none');
                    }
                }
            });

            walletSettings.get().then(async function(walletSettingsSnapshots) {
                walletSetting = walletSettingsSnapshots.data();
                if (walletSetting.isEnabled) {
                    var isEnabled = walletSetting.isEnabled;
                    if (isEnabled) {
                        $("#walletenabled").val(true);
                        $("#wallet_box").removeClass('d-none');
                    } else {
                        $("#walletenabled").val(false);
                        $("#wallet_box").addClass('d-none');
                    }
                }
            });

            payFastSettings.get().then(async function(payfastSettingsSnapshots) {
                payFastSetting = payfastSettingsSnapshots.data();
                if (payFastSetting.isEnable) {
                    var isEnable = payFastSetting.isEnable;
                    $("#payfast_isEnabled").val(isEnable);
                    var isSandboxEnabled = payFastSetting.isSandbox;
                    $("#payfast_isSandbox").val(isSandboxEnabled);
                    var merchant_id = payFastSetting.merchant_id;
                    $("#payfast_merchant_id").val(merchant_id);
                    var merchant_key = payFastSetting.merchant_key;
                    $("#payfast_merchant_key").val(merchant_key);
                    var return_url = payFastSetting.return_url;
                    $("#payfast_return_url").val(return_url);
                    var cancel_url = payFastSetting.cancel_url;
                    $("#payfast_cancel_url").val(cancel_url);
                    var notify_url = payFastSetting.notify_url;
                    $("#payfast_notify_url").val(notify_url);
                    if(isEnable){
                        $("#payfast_box").removeClass('d-none');
                    }
                }
            });
            payStackSettings.get().then(async function(payStackSettingsSnapshots) {
                payStackSetting = payStackSettingsSnapshots.data();
                if (payStackSetting.isEnable) {
                    var isEnable = payStackSetting.isEnable;
                    $("#paystack_isEnabled").val(isEnable);
                    var isSandboxEnabled = payStackSetting.isSandbox;
                    $("#paystack_isSandbox").val(isSandboxEnabled);
                    var publicKey = payStackSetting.publicKey;
                    $("#paystack_public_key").val(publicKey);
                    var secretKey = payStackSetting.secretKey;
                    $("#paystack_secret_key").val(secretKey);
                    if(isEnable){
                        $("#paystack_box").removeClass('d-none');
                    }
                }
            });

            flutterWaveSettings.get().then(async function(flutterWaveSettingsSnapshots) {
                flutterWaveSetting = flutterWaveSettingsSnapshots.data();
                if (flutterWaveSetting.isEnable) {
                    var isEnable = flutterWaveSetting.isEnable;
                    $("#flutterWave_isEnabled").val(isEnable);
                    var isSandboxEnabled = flutterWaveSetting.isSandbox;
                    $("#flutterWave_isSandbox").val(isSandboxEnabled);
                    var encryptionKey = flutterWaveSetting.encryptionKey;
                    $("#flutterWave_encryption_key").val(encryptionKey);
                    var secretKey = flutterWaveSetting.secretKey;
                    $("#flutterWave_secret_key").val(secretKey);
                    var publicKey = flutterWaveSetting.publicKey;
                    $("#flutterWave_public_key").val(publicKey);
                    if(isEnable){
                        $("#flutterWave_box").removeClass('d-none');
                    }
                }
            });

            MercadoPagoSettings.get().then(async function(MercadoPagoSettingsSnapshots) {
                MercadoPagoSetting = MercadoPagoSettingsSnapshots.data();
                if (MercadoPagoSetting.isEnabled) {
                    var isEnable = MercadoPagoSetting.isEnabled;
                    $("#mercadopago_isEnabled").val(isEnable);
                    var isSandboxEnabled = MercadoPagoSetting.isSandboxEnabled;
                    $("#mercadopago_isSandbox").val(isSandboxEnabled);
                    var PublicKey = MercadoPagoSetting.PublicKey;
                    $("#mercadopago_public_key").val(PublicKey);
                    var AccessToken = MercadoPagoSetting.AccessToken;
                    $("#mercadopago_access_token").val(AccessToken);
                    var AccessToken = MercadoPagoSetting.AccessToken;
                    if(isEnable){
                        $("#mercadopago_box").removeClass('d-none');
                    }
                }

            });

            XenditSettings.get().then(async function(XenditSettingsSnapshots) {
                XenditSetting = XenditSettingsSnapshots.data();
                if (XenditSetting.enable) {
                    var enable = XenditSetting.enable;
                    $("#xendit_enable").val(enable);
                    var apiKey = XenditSetting.apiKey;
                    $("#xendit_apiKey").val(apiKey);
                    var image = XenditSetting.image;
                    $("#xendit_image").val(image);
                    var isSandbox = XenditSetting.isSandbox;
                    $("#xendit_isSandbox").val(isSandbox);
                    if(enable){
                        $("#xendit_box").removeClass('d-none');
                    }
                }
            });

            Midtrans_settings.get().then(async function(Midtrans_settingsSnapshots) {
                Midtrans_setting = Midtrans_settingsSnapshots.data();
                if (Midtrans_setting.enable) {
                    var enable = Midtrans_setting.enable;
                    $("#midtrans_enable").val(enable);
                    var serverKey = Midtrans_setting.serverKey;
                    $("#midtrans_serverKey").val(serverKey);
                    var image = Midtrans_setting.image;
                    $("#midtrans_image").val(image);
                    var isSandbox = Midtrans_setting.isSandbox;
                    $("#midtrans_isSandbox").val(isSandbox);
                    if(enable){
                        $("#midtrans_box").removeClass('d-none');
                    }
                }
            });

            /* #92 Sebpay Cameroun: offered when enabled, with its keys, for a store paying in the account's currency. */
            database.collection('settings').doc('sebpay_cm_settings').get().then(async function (doc) {
                var d = doc.exists ? doc.data() : null;
                if (!(d && (d.isEnabled === true || d.enable === true) && d.publicKey && d.secretKey)) {
                    return;
                }
                var want = String(d.currency || 'XAF').toUpperCase();
                try {
                    var snap = await refCurrency.get();
                    var cur = snap.docs.length ? snap.docs[0].data() : null;
                    var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                    if (code !== '' && code !== want) {
                        return;
                    }
                } catch (e) {
                    console.error('Sebpay: currency unknown', e);
                }
                $("#sebpay_cm_box").removeClass('d-none');
            }).catch(function (e) {
                console.error('Sebpay settings could not be read', e);
            });

            /* #92 Sebpay Guinée: offered when enabled, with its keys, for a store paying in the account's currency. */
            database.collection('settings').doc('sebpay_gn_settings').get().then(async function (doc) {
                var d = doc.exists ? doc.data() : null;
                if (!(d && (d.isEnabled === true || d.enable === true) && d.publicKey && d.secretKey)) {
                    return;
                }
                var want = String(d.currency || 'GNF').toUpperCase();
                try {
                    var snap = await refCurrency.get();
                    var cur = snap.docs.length ? snap.docs[0].data() : null;
                    var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                    if (code !== '' && code !== want) {
                        return;
                    }
                } catch (e) {
                    console.error('Sebpay: currency unknown', e);
                }
                $("#sebpay_gn_box").removeClass('d-none');
            }).catch(function (e) {
                console.error('Sebpay settings could not be read', e);
            });

            /* F78 Wave (XOF) and Kratos Pay (XAF): offered when enabled, with their keys, for a store paying in that currency. */
            [['wave_settings', 'XOF', '#wave_box', function (d) { return !!d.apiKey; }],
                ['kratos_settings', 'XAF', '#kratos_box', function (d) { return !!(d.apiKey && d.applicationId); }]].forEach(function (g) {
                database.collection('settings').doc(g[0]).get().then(async function (doc) {
                    var d = doc.exists ? doc.data() : null;
                    if (!(d && (d.isEnabled === true || d.enable === true) && g[3](d))) {
                        return;
                    }
                    try {
                        var snap = await refCurrency.get();
                        var cur = snap.docs.length ? snap.docs[0].data() : null;
                        var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                        if (code !== '' && code !== g[1]) {
                            return;
                        }
                    } catch (e) {
                        console.error(g[0] + ': currency unknown', e);
                    }
                    $(g[2]).removeClass('d-none');
                }).catch(function (e) {
                    console.error(g[0] + ' could not be read', e);
                });
            });

            /* #92 PI-SPI: offered when enabled and set up, for a store paying in XOF (the secrets stay on the server). */
            database.collection('settings').doc('pispi_settings').get().then(async function (doc) {
                var d = doc.exists ? doc.data() : null;
                if (!(d && (d.isEnabled === true || d.enable === true) && d.tokenUrl && d.clientId && d.payeAlias)) {
                    return;
                }
                try {
                    var snap = await refCurrency.get();
                    var cur = snap.docs.length ? snap.docs[0].data() : null;
                    var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                    if (code !== '' && code !== 'XOF') {
                        return;
                    }
                } catch (e) {
                    console.error('PI-SPI: currency unknown', e);
                }
                $("#pispi_box").removeClass('d-none');
            }).catch(function (e) {
                console.error('PI-SPI settings could not be read', e);
            });

            /* #92 MyPVIT: offered when enabled and set up, for a store paying in XAF. */
            database.collection('settings').doc('mypvit_settings').get().then(async function (doc) {
                var d = doc.exists ? doc.data() : null;
                if (!(d && (d.isEnabled === true || d.enable === true) && d.accountCode && d.linkCode && d.callbackCode && d.successUrl)) {
                    return;
                }
                try {
                    var snap = await refCurrency.get();
                    var cur = snap.docs.length ? snap.docs[0].data() : null;
                    var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                    if (code !== '' && code !== 'XAF') {
                        return;
                    }
                } catch (e) {
                    console.error('MyPVIT: currency unknown', e);
                }
                $("#mypvit_box").removeClass('d-none');
            }).catch(function (e) {
                console.error('MyPVIT settings could not be read', e);
            });

            /* #92 MyCoolPay: offered when enabled, with a public key, for a store paying in XAF
             * (or EUR when the admin allows it). */
            database.collection('settings').doc('mycoolpay_settings').get().then(async function (doc) {
                var d = doc.exists ? doc.data() : null;
                if (!(d && (d.isEnabled === true || d.enable === true) && d.publicKey)) {
                    return;
                }
                var allowed = String(d.currency || 'XAF').toUpperCase() === 'EUR' ? ['XAF', 'EUR'] : ['XAF'];
                try {
                    var snap = await refCurrency.get();
                    var cur = snap.docs.length ? snap.docs[0].data() : null;
                    var code = cur && cur.code ? String(cur.code).toUpperCase() : '';
                    if (code !== '' && allowed.indexOf(code) === -1) {
                        return;
                    }
                } catch (e) {
                    console.error('MyCoolPay: currency unknown', e);
                }
                $("#mycoolpay_box").removeClass('d-none');
            }).catch(function (e) {
                console.error('MyCoolPay settings could not be read', e);
            });

            OrangePaySettings.get().then(async function(OrangePaySettingsSnapshots) {
                OrangePaySetting = OrangePaySettingsSnapshots.data();
                if (OrangePaySetting.enable) {
                    $("#orangepay_enable").val(OrangePaySetting.enable);
                    $("#orangepay_auth").val(OrangePaySetting.auth);
                    $("#orangepay_image").val(OrangePaySetting.image);
                    $("#orangepay_isSandbox").val(OrangePaySetting.isSandbox);
                    $("#orangepay_clientId").val(OrangePaySetting.clientId);
                    $("#orangepay_clientSecret").val(OrangePaySetting.clientSecret);
                    $("#orangepay_merchantKey").val(OrangePaySetting.merchantKey);
                    $("#orangepay_notifyUrl").val(OrangePaySetting.notifyUrl);
                    $("#orangepay_returnUrl").val(OrangePaySetting.returnUrl);
                    $("#orangepay_cancelUrl").val(OrangePaySetting.cancelUrl);
                    $("#orangepay_box").show();
                    if(OrangePaySetting.enable){
                        $("#orangepay_box").removeClass('d-none');
                    }
                }
            });

            userDetailsRef.get().then(async function(userSnapshots) {

                var userDetails = userSnapshots.docs[0].data();

                /* A subscription belongs to a store, so it is paid for out of
                 * that store's balance rather than the account total. `vendorId`
                 * is filled in by a promise that is not awaited, so the store is
                 * resolved here rather than raced for. */
                if (!vendorId) {
                    vendorId = await resolveCurrentStoreId(userId);
                }

                wallet_amount = await storeWalletAmount(vendorId);

                if (wallet_amount > 0) {
                    $("#wallet").attr('disabled', false);
                    $("#user_wallet_amount").val(wallet_amount);
                }
                await storeCurrencyReady();
                var wallet_balance = 0;
                if (currencyAtRight) {
                    wallet_balance = parseFloat(wallet_amount).toFixed(decimal_degits) + "" +
                        currentCurrency;
                } else {
                    wallet_balance = currentCurrency + "" + parseFloat(wallet_amount).toFixed(
                        decimal_degits);
                }
                $("#wallet_amount").html(wallet_balance);
                authorName = userDetails.firstName + ' ' + userDetails.lastName;
                authorEmail = userDetails.email;
            });
        }

        async function finalCheckout() {

            var payment_method = $('input[name="payment_method"]:checked').val();
            if (payment_method == false || payment_method == undefined || payment_method == '') {
                alert("{{ trans('lang.select_payment_option') }}");
                return false;
            }

            var total_pay = $('#sub_total').val();
            if (total_pay == 0 || total_pay == '' || total_pay == "0") {
                return false;
            }

            var createdAt = firebase.firestore.FieldValue.serverTimestamp();
            var now = new Date();
            var order_json = {
                id: id_order,
                userId: userId,
                planId: planId,
                sectionId: sectionId,
                authorName: authorName,
                authorEmail: authorEmail
            };

            if (payment_method == "razorpay") {
                var razorpayKey = $("#razorpayKey").val();
                var razorpaySecret = $("#razorpaySecret").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        razorpaySecret: razorpaySecret,
                        razorpayKey: razorpayKey,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "mercadopago") {

                var mercadopago_public_key = $("#mercadopago_public_key").val();
                var mercadopago_access_token = $("#mercadopago_access_token").val();
                var mercadopago_isSandbox = $("#mercadopago_isSandbox").val();
                var mercadopago_isEnabled = $("#mercadopago_isEnabled").val();
                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        mercadopago_public_key: mercadopago_public_key,
                        mercadopago_access_token: mercadopago_access_token,
                        payment_method: payment_method,
                        id: id_order,
                        total_pay: total_pay,
                        currencyData: currencyData,
                        mercadopago_isSandbox: mercadopago_isSandbox,
                        mercadopago_isEnabled: mercadopago_isEnabled,
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "stripe") {

                var stripeKey = $("#stripeKey").val();
                var stripeSecret = $("#stripeSecret").val();
                var isStripeSandboxEnabled = $("#isStripeSandboxEnabled").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        stripeKey: stripeKey,
                        stripeSecret: stripeSecret,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        isStripeSandboxEnabled: isStripeSandboxEnabled,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "paypal") {

                var paypalKey = $("#paypalKey").val();
                var paypalSecret = $("#paypalSecret").val();
                var ispaypalSandboxEnabled = $("#ispaypalSandboxEnabled").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        paypalKey: paypalKey,
                        paypalSecret: paypalSecret,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        ispaypalSandboxEnabled: ispaypalSandboxEnabled,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "payfast") {

                var payfast_merchant_key = $("#payfast_merchant_key").val();
                var payfast_merchant_id = $("#payfast_merchant_id").val();
                var payfast_return_url = $("#payfast_return_url").val();
                var payfast_notify_url = $("#payfast_notify_url").val();
                var payfast_cancel_url = $("#payfast_cancel_url").val();
                var payfast_isSandbox = $("#payfast_isSandbox").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payfast_merchant_key: payfast_merchant_key,
                        payfast_merchant_id: payfast_merchant_id,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        payfast_isSandbox: payfast_isSandbox,
                        payfast_return_url: payfast_return_url,
                        payfast_notify_url: payfast_notify_url,
                        payfast_cancel_url: payfast_cancel_url,
                        currencyData: currencyData

                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";

                    }
                });

            } else if (payment_method == "paystack") {

                var paystack_public_key = $("#paystack_public_key").val();
                var paystack_secret_key = $("#paystack_secret_key").val();
                var paystack_isSandbox = $("#paystack_isSandbox").val();
                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        paystack_isSandbox: paystack_isSandbox,
                        paystack_public_key: paystack_public_key,
                        paystack_secret_key: paystack_secret_key,
                        currencyData: currencyData

                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "flutterwave") {

                var flutterwave_isenabled = $("#flutterWave_isEnabled").val();
                var flutterWave_encryption_key = $("#flutterWave_encryption_key").val();
                var flutterWave_public_key = $("#flutterWave_public_key").val();
                var flutterWave_secret_key = $("#flutterWave_secret_key").val();
                var flutterWave_isSandbox = $("#flutterWave_isSandbox").val();
                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        flutterWave_isSandbox: flutterWave_isSandbox,
                        flutterWave_public_key: flutterWave_public_key,
                        flutterWave_secret_key: flutterWave_secret_key,
                        flutterwave_isenabled: flutterwave_isenabled,
                        flutterWave_encryption_key: flutterWave_encryption_key,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "xendit") {

                if (!['IDR', 'PHP', 'USD', 'VND', 'THB', 'MYR', 'SGD'].includes(currencyData.code)) {
                    alert("{{ trans('lang.currency_restriction') }}");
                    return false;
                }

                var xendit_enable = $("#xendit_enable").val();
                var xendit_apiKey = $("#xendit_apiKey").val();
                var xendit_image = $("#xendit_image").val();
                var xendit_isSandbox = $("#xendit_isSandbox").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        xendit_enable: xendit_enable,
                        xendit_apiKey: xendit_apiKey,
                        xendit_image: xendit_image,
                        xendit_isSandbox: xendit_isSandbox,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "midtrans") {

                var midtrans_enable = $("#midtrans_enable").val();
                var midtrans_serverKey = $("#midtrans_serverKey").val();
                var midtrans_image = $("#midtrans_image").val();
                var midtrans_isSandbox = $("#midtrans_isSandbox").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        midtrans_enable: midtrans_enable,
                        midtrans_serverKey: midtrans_serverKey,
                        midtrans_image: midtrans_image,
                        midtrans_isSandbox: midtrans_isSandbox,
                        currencyData: currencyData
                    },
                    success: function(data) {
                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if ((payment_method == "orangepay" || payment_method == "mycoolpay" || payment_method == "mypvit" || payment_method == "sebpay_cm" || payment_method == "sebpay_gn" || payment_method == "wave" || payment_method == "kratos" || payment_method == "pispi")) {

                var orangepay_enable = $("#orangepay_enable").val();
                var orangepay_auth = $("#orangepay_auth").val();
                var orangepay_image = $("#orangepay_image").val();
                var orangepay_isSandbox = $("#orangepay_isSandbox").val();
                var orangepay_clientId = $("#orangepay_clientId").val();
                var orangepay_clientSecret = $("#orangepay_clientSecret").val();
                var orangepay_merchantKey = $("#orangepay_merchantKey").val();
                var orangepay_notifyUrl = $("#orangepay_notifyUrl").val();
                var orangepay_returnUrl = $("#orangepay_returnUrl").val();
                var orangepay_cancelUrl = $("#orangepay_cancelUrl").val();

                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        payment_method: payment_method,
                        total_pay: total_pay,
                        orangepay_enable: orangepay_enable,
                        orangepay_auth: orangepay_auth,
                        orangepay_image: orangepay_image,
                        orangepay_isSandbox: orangepay_isSandbox,
                        orangepay_clientId: orangepay_clientId,
                        orangepay_clientSecret: orangepay_clientSecret,
                        orangepay_merchantKey: orangepay_merchantKey,
                        orangepay_notifyUrl: orangepay_notifyUrl,
                        orangepay_returnUrl: orangepay_returnUrl,
                        orangepay_cancelUrl: orangepay_cancelUrl,
                        currencyData: currencyData
                    },
                    success: function(data) {

                        data = JSON.parse(data);
                        $('#cart_list').html(data.html);
                        window.location.href =
                            "<?php echo route('pay-subscription'); ?>";
                    }
                });

            } else if (payment_method == "wallet") {

                if (wallet_amount < total_pay) {
                    alert("{{ trans('lang.do_not_have_sufficient_amount') }}");
                    return false;
                }
                
                database.collection('users').doc(userId).update({
                    'subscription_plan': planData,
                    'subscriptionPlanId': planId,
                    'subscriptionExpiryDate': expiryDay,
                    'sectionId':sectionId
                }).then(async function(result) {
                    var sectionCommissionSetting = {};
                    if(vendorId!=null){
                        const sectionRef = database.collection('sections').where('id', '==', sectionId);
                        const sectionSnap = await sectionRef.get();
                        if (!sectionSnap.empty) {
                            const sectionData = sectionSnap.docs[0].data();
                            // F113: the section's commission as it applies in this store's region
                            var storeRegionForCommission = '';
                            try {
                                var rSnap = await database.collection('vendors').doc(vendorId).get();
                                storeRegionForCommission = rSnap.exists ? (rSnap.data().regionId || '') : '';
                            } catch (e) {
                            }
                            sectionCommissionSetting = spideliSectionForRegion(sectionData, storeRegionForCommission).adminCommision;
                        }
                        await database.collection('vendors').doc(vendorId).update({
                           'subscription_plan': planData,
                            'subscriptionPlanId': planId,
                            'subscriptionExpiryDate': expiryDay,
                            'subscriptionTotalOrders':planData.orderLimit,
                            'section_id':sectionId,
                            'adminCommission': sectionCommissionSetting
                        })
                    }
                    await database.collection('subscription_history').doc(id_order).set({
                        'id': id_order,
                        'user_id': userId,
                        /* Which store this payment was for. Without it a vendor
                         * with several stores sees one merged list, and an admin
                         * extending an expiry cannot tell the rows apart. */
                        'vendorID': vendorId || '',
                        /* Was 'expire_date' here and 'expiry_date' everywhere
                         * else, so a subscription paid for from the wallet showed
                         * no expiry date at all on My Subscriptions. */
                        'expiry_date': expiryDay,
                        'createdAt': createdAt,
                        'subscription_plan': planData,
                        'payment_type': payment_method
                    }).then(async function(snapshot) {
                        wallet_amount = wallet_amount - total_pay;
                        applyVendorWalletDelta(vendorId, userId, -total_pay).then(async function(result) {
                            walletId = database.collection("tmp").doc().id;
                            database.collection('wallet').doc(walletId).set({
                                'amount': parseFloat(total_pay),
                                'date': createdAt,
                                'id': walletId,
                                'isTopUp': false,
                                'subscriptionId': id_order,
                                'payment_method': "Wallet",
                                'payment_status': 'success',
                                'user_id': userId,
                                'note': 'subscription amount debited'
                            }).then(async function(result) {
                                var url="{{ route('setSubcriptionFlag') }}";

                                $.ajax({

                                    type: 'POST',
                                    url: url,
                                    data: {
                                        email: "<?php echo Auth::user()->email?>",
                                        isSubscribed: 'true'
                                    },

                                    headers: {
                                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                    },

                                    success: function(data) {
                                        if(data.access) {
                                            database.collection("users").doc(userId).get().then(async function(snapshots_login) {
                                                var userData=snapshots_login.data();
                                                var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                                    ? userData.isDocumentVerify 
                                                    : false;
                                                var isAutoVerified = userData.hasOwnProperty('isAutoVerify') 
                                                    ? userData.isAutoVerify 
                                                    : false;                                                

                                                /* The store that was just paid for, not the account. A
                                                 * vendor with two stores has one subscribed and one not,
                                                 * and the account copy cannot tell them apart. */
                                                if (await storeIsSubscribed(userId)) {
                                                    if (documentVerificationEnable && (!isDocumentVerified || userData.isDocumentVerify)) {                                                        
                                                        window.location = "{{ route('vendors.document') }}";
                                                    } else if(documentVerificationEnable && isAutoVerified){
                                                        window.location = "{{ route('dashboard') }}";
                                                    }else if(!documentVerificationEnable && isAutoVerified){
                                                        window.location = "{{ route('dashboard') }}";
                                                    }else{
                                                        window.location = "{{ route('dashboard') }}";
                                                    }
                                                } else {
                                                    if (subscriptionModel || commisionModel) {

                                                        window.location =
                                                            "{{ route('subscription-plan.show') }}";

                                                    } else {
                                                        if (documentVerificationEnable && (!isDocumentVerified || userData.isDocumentVerify)) {                                                           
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
                                            })
                                        }
                                    }


                                });

                            });
                        });
                    })
                });

            }
        }
      
       async function getCommissionDataBySection() {
                  
                    var commissionBusinessModel = database.collection('sections').where('id', '==',
                        sectionId);
                    await commissionBusinessModel.get().then(async function(snapshots) {
                        if (snapshots.docs.length > 0) {
                            var data = snapshots.docs[0].data();
                            
                            var commissionSetting = data.adminCommision;
                            if (commissionSetting.enable == true) {
                                commisionModel = true;
                            }else{
                             commisionModel = false;
                            }

                            if (commissionSetting.type == "percentage") {
                                AdminCommission = commissionSetting.commission + '' + '%';
                            } else {
                                if (currencyAtRight) {
                                    AdminCommission = commissionSetting.commission.toFixed(
                                            decimal_degits) +
                                        currentCurrency;
                                } else {
                                    AdminCommission = currentCurrency + commissionSetting
                                        .commission
                                        .toFixed(
                                            decimal_degits);
                                }
                            }
                        }
                    });
                   

                }

    </script>

</body>
