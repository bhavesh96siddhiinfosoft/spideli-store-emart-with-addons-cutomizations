@extends('layouts.app')
{{-- Real Estate property owner: their details (the admin's owner fields), profile photo and address. The login e-mail
     and the section are the admin's. --}}
@section('content')
@php
    $v = function ($k, $d = '') use ($reOwner) { return old($k, $reOwner[$k] ?? $d); };
    $adr = is_array($reOwner['ownerAddress'] ?? null) ? $reOwner['ownerAddress'] : [];
    $loc = is_array($adr['location'] ?? null) ? $adr['location'] : [];
    $photo = old('profilePictureURL', $reOwner['profilePictureURL'] ?? '');
@endphp
<div class="page-wrapper">
    @include('realestate.owner._top', ['pageTitle' => trans('lang.reo_my_profile')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('reo.profile.save') }}" id="reo_profile_form">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.reo_owner_details') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_first">{{ trans('lang.first_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="op_first" name="firstName" maxlength="60" required value="{{ $v('firstName') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_last">{{ trans('lang.last_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="op_last" name="lastName" maxlength="60" value="{{ $v('lastName') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label">{{ trans('lang.re_login_email') }}</label>
                                <div class="col-7"><input type="text" class="form-control" value="{{ $reOwner['email'] ?? '' }}" disabled></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_phone">{{ trans('lang.phone') }}</label>
                                <div class="col-7"><div style="display:flex;gap:8px">
                                    <input type="text" class="form-control" style="flex:0 0 80px;width:80px" name="countryCode" maxlength="6" required value="{{ old('countryCode', $reOwner['countryCode'] ?? '') }}" aria-label="{{ trans('lang.reo_country_code') }}">
                                    <input type="text" class="form-control" style="flex:1 1 auto;min-width:0" id="op_phone" name="phoneNumber" maxlength="20" required value="{{ old('phoneNumber', $localPhone) }}"></div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label">{{ trans('lang.re_section') }}</label>
                                <div class="col-7"><input type="text" class="form-control" value="{{ $sectionName }}" disabled></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_region">{{ trans('lang.region') }}</label>
                                <div class="col-7"><select class="form-control" id="op_region" name="regionId" required>
                                    @foreach ($regionChoices as $rid => $rname)<option value="{{ $rid }}" {{ (string)old('regionId', $reOwner['regionId'] ?? '') === (string)$rid ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                                </select>
                                    <div class="form-text text-muted">{{ trans('lang.reo_region_help') }}</div></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.reo_photo') }}</label>
                                <div class="col-7">
                                    <input type="hidden" name="profilePictureURL" id="op_photo" value="{{ $photo }}">
                                    <img id="op_photo_img" src="{{ $photo }}" alt="" style="max-width:120px;{{ $photo ? '' : 'display:none' }}" class="mb-2 rounded d-block">
                                    <input type="file" accept="image/*" id="op_photo_file" class="form-control">
                                    <div class="form-text text-muted re-upload-state"></div>
                                </div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.address') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="op_address" name="address" maxlength="300" required autocomplete="off" value="{{ old('address', $adr['address'] ?? '') }}" placeholder="{{ trans('lang.re_address_placeholder') }}">
                                    <input type="hidden" name="latitude" id="op_lat" value="{{ old('latitude', $loc['latitude'] ?? '') }}"><input type="hidden" name="longitude" id="op_lng" value="{{ old('longitude', $loc['longitude'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.reo_address_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_city">{{ trans('lang.re_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="op_city" name="city" maxlength="80" value="{{ old('city', $adr['city'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="op_zip">{{ trans('lang.re_zip_code') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="op_zip" name="zipCode" maxlength="20" value="{{ old('zipCode', $adr['zipCode'] ?? '') }}"></div></div>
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
    /* Google address suggestions in the owner's country (the chosen region's countryCode) */
    var OP_ADDRESS = { input: '#op_address', lat: '#op_lat', lng: '#op_lng', city: '#op_city', zip: '#op_zip',
        country: function () { return OP_REGION_COUNTRY[$('#op_region').val()] || ''; } };
    $(function () { reAddressAutocomplete(OP_ADDRESS); });
    /* The region (user, 9 Dec): choosing another one sets the phone code and the country of the address suggestions. */
    var OP_REGION_COUNTRY = {!! json_encode($regionCountries) !!}, OP_REGION_PHONE = {!! json_encode($regionPhones) !!};
    $('#op_region').on('change', function () {
        var code = OP_REGION_PHONE[$(this).val()];
        if (code) { $('input[name=countryCode]').val('+' + code); }
        if (OP_ADDRESS.restrict) { OP_ADDRESS.restrict(); }
    });
    /* The photo goes to Firebase Storage first; its link is saved with the form. */
    $('#op_photo_file').on('change', async function () {
        var f = this.files && this.files[0];
        var $st = $(this).siblings('.re-upload-state');
        if (!f) { return; }
        if (!/^image\//.test(f.type) || f.size > 5 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.re_upload_image_only')) !!}); return; }
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            var ref = firebase.storage().ref('images/owner_{{ $reOwner['id'] }}_' + Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
            var snap = await ref.put(f, { contentType: f.type });
            var url = await snap.ref.getDownloadURL();
            $('#op_photo').val(url); $('#op_photo_img').attr('src', url).show(); $st.text({!! json_encode(trans('lang.re_uploaded_save')) !!});
        } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
</script>
@endsection
