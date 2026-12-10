@extends('layouts.app')
{{-- Real Estate agency: its details (as the admin's agency form), its logo and the price of an estimate (client, 8 Dec:
     estimates are paid; user: each agency sets its own price). The section is the admin's; the region can be changed here (user, 9 Dec). --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($reAgency) { return old($k, $reAgency[$k] ?? $d); };
    $phone = is_array($reAgency['phone'] ?? null) ? $reAgency['phone'] : [];
    $loc = is_array($reAgency['location'] ?? null) ? $reAgency['location'] : [];
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_agency_profile')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('re.profile.save') }}" id="re_profile_form">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.re_agency_details') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_name">{{ trans('lang.re_agency_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_name" name="name" maxlength="120" required value="{{ $v('name') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_legal">{{ trans('lang.re_legal_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_legal" name="legalName" maxlength="160" value="{{ $v('legalName') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_reg">{{ trans('lang.re_registration_number') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_reg" name="registrationNumber" maxlength="80" value="{{ $v('registrationNumber') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_lic">{{ trans('lang.re_licence_number') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_lic" name="licenceNumber" maxlength="80" value="{{ $v('licenceNumber') }}"></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label" for="rp_desc">{{ trans('lang.description') }}</label>
                                <div class="col-7"><textarea class="form-control" id="rp_desc" name="description" rows="3" maxlength="2000">{{ $v('description') }}</textarea></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.re_logo') }}</label>
                                <div class="col-7">
                                    <input type="hidden" name="logo" id="rp_logo" value="{{ $v('logo') }}">
                                    <img id="rp_logo_img" src="{{ $v('logo') }}" alt="" style="max-width:120px;{{ $v('logo') ? '' : 'display:none' }}" class="mb-2 rounded d-block">
                                    <input type="file" accept="image/*" id="rp_logo_file" class="form-control">
                                    <div class="form-text text-muted re-upload-state"></div>
                                </div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label">{{ trans('lang.re_section') }}</label>
                                <div class="col-7"><input type="text" class="form-control" value="{{ $sectionName }}" disabled></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_region">{{ trans('lang.region') }}</label>
                                <div class="col-7"><select class="form-control" id="rp_region" name="regionId" required>
                                    @foreach ($regionChoices as $rid => $rname)<option value="{{ $rid }}" {{ (string)old('regionId', $reAgency['regionId'] ?? '') === (string)$rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                                </select>
                                    <div class="form-text text-muted">{{ trans('lang.re_region_change_help') }}</div></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_contact') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_email">{{ trans('lang.email') }}</label>
                                <div class="col-7"><input type="email" class="form-control" id="rp_email" name="email" maxlength="160" required value="{{ $v('email') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_phone">{{ trans('lang.phone') }}</label>
                                <div class="col-7"><div style="display:flex;gap:8px"><input type="text" class="form-control" style="flex:0 0 80px;width:80px" name="countryCode" maxlength="6" required value="{{ old('countryCode', $phone['countryCode'] ?? '') }}" aria-label="{{ trans('lang.reo_country_code') }}">
                                    <input type="text" class="form-control" style="flex:1 1 auto;min-width:0" id="rp_phone" name="phoneNumber" maxlength="20" required value="{{ old('phoneNumber', $phone['phoneNumber'] ?? '') }}"></div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_address" name="address" maxlength="300" required autocomplete="off" value="{{ $v('address') }}" placeholder="{{ trans('lang.re_address_placeholder') }}">
                                    <input type="hidden" name="latitude" id="rp_lat" value="{{ old('latitude', $loc['latitude'] ?? '') }}"><input type="hidden" name="longitude" id="rp_lng" value="{{ old('longitude', $loc['longitude'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.re_address_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_city">{{ trans('lang.re_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_city" name="city" maxlength="80" value="{{ $v('city') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_zip">{{ trans('lang.re_zip_code') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_zip" name="zipCode" maxlength="20" value="{{ $v('zipCode') }}"></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_estimate') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_estimate">{{ trans('lang.re_estimate_price') }} {{ $currency ? '(' . $currency . ')' : '' }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="rp_estimate" name="estimatePrice" min="0" step="{{ in_array($currency, App\Services\RealEstateAgency::ZERO_DECIMAL, true) ? '1' : '0.01' }}" value="{{ old('estimatePrice', $reAgency['estimatePrice'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.re_estimate_price_help') }}</div></div></div>
                        </fieldset>
                        {{-- RE4 (client, 10 Dec, D14): the fee for managing an owner's property; owners see it and accept it --}}
                        <fieldset id="rp_management">
                            <legend>{{ trans('lang.rem_fee') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_mfee">{{ trans('lang.rem_fee') }} (%)</label>
                                <div class="col-7"><input type="number" class="form-control" id="rp_mfee" name="managementFee" min="0" max="100" step="0.01" value="{{ old('managementFee', $reAgency['managementFee'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.rem_fee_help') }}</div></div></div>
                        </fieldset>
                        {{-- withdrawals (user, 9 Dec): the bank account the admin pays, as a store's bank details --}}
                        <fieldset id="rp_bank">
                            <legend>{{ trans('lang.re_wd_bank_details') }}</legend>
                            <p class="text-muted small">{{ trans('lang.re_wd_bank_help') }} <a href="{{ route('re.withdraw-method') }}">{{ trans('lang.re_wd_other_methods') }}</a></p>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_bank_holderName">{{ trans('lang.re_wd_holder') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_bank_holderName" name="bank[holderName]" maxlength="120" value="{{ old('bank.holderName', $bank['holderName'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_bank_bankName">{{ trans('lang.re_wd_bank') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_bank_bankName" name="bank[bankName]" maxlength="120" value="{{ old('bank.bankName', $bank['bankName'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_bank_branchName">{{ trans('lang.re_wd_branch') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_bank_branchName" name="bank[branchName]" maxlength="120" value="{{ old('bank.branchName', $bank['branchName'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_bank_accountNumber">{{ trans('lang.re_wd_account') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_bank_accountNumber" name="bank[accountNumber]" maxlength="40" value="{{ old('bank.accountNumber', $bank['accountNumber'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="rp_bank_otherDetails">{{ trans('lang.re_wd_other') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="rp_bank_otherDetails" name="bank[otherDetails]" maxlength="300" value="{{ old('bank.otherDetails', $bank['otherDetails'] ?? '') }}"></div></div>
                        </fieldset>
                    </div></div>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary save-form-btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate._address_autocomplete')
<script>
    /* Google address suggestions in the agency's country (the chosen region's countryCode) */
    var RP_ADDRESS = { input: '#rp_address', lat: '#rp_lat', lng: '#rp_lng', city: '#rp_city', zip: '#rp_zip',
        country: function () { return RP_REGION_COUNTRY[$('#rp_region').val()] || ''; } };
    $(function () { reAddressAutocomplete(RP_ADDRESS); });
    /* The region (user, 9 Dec): choosing another one sets the phone code and the country of the address suggestions. */
    var RP_REGION_COUNTRY = {!! json_encode($regionCountries) !!}, RP_REGION_PHONE = {!! json_encode($regionPhones) !!};
    $('#rp_region').on('change', function () {
        var code = RP_REGION_PHONE[$(this).val()];
        if (code) { $('input[name=countryCode]').val('+' + code); }
        if (RP_ADDRESS.restrict) { RP_ADDRESS.restrict(); }
    });
    /* The logo goes to Firebase Storage first; its link is saved with the form. */
    $('#rp_logo_file').on('change', async function () {
        var f = this.files && this.files[0];
        var $st = $(this).siblings('.re-upload-state');
        if (!f) { return; }
        if (!/^image\//.test(f.type) || f.size > 5 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.re_upload_image_only')) !!}); return; }
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            var ref = firebase.storage().ref('real_estate/{{ $reAgency['id'] }}/logo_' + Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
            var snap = await ref.put(f, { contentType: f.type });
            var url = await snap.ref.getDownloadURL();
            $('#rp_logo').val(url); $('#rp_logo_img').attr('src', url).show(); $st.text({!! json_encode(trans('lang.re_uploaded_save')) !!});
        } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
</script>
@endsection
