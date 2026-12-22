@extends('layouts.app')
{{-- Spideli Travel: the company's details (owner), its fees and ticket validity (T13: set by the company; the admin can correct
     them), and the bank account Spideli pays its withdrawals to (users.userBankDetails, as the agencies). Section and region
     are the admin's; Spideli's commission (T9) is shown, set by the admin. --}}
@section('content')
@php
    use App\Services\Travel; use App\Services\RealEstateAgency as RA;
    $v = function ($k, $d = '') use ($trCompany) { return old($k, $trCompany[$k] ?? $d); };
    $phone = is_array($trCompany['phone'] ?? null) ? $trCompany['phone'] : [];
    $step = in_array($currency, RA::ZERO_DECIMAL, true) ? '1' : '0.01';
    $own = is_array($trCompany['adminCommission'] ?? null) ? $trCompany['adminCommission'] : null;
    $rate = $own ?: $settings['commission'];
    $rateText = ($rate['type'] ?? '') === 'percentage' ? RA::num($rate['commission'] ?? 0) . ' %' : RA::amount($rate['commission'] ?? 0, $currency);
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_company')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('tr.company.save') }}" id="tr_company_form">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.trs_company_details') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_name">{{ trans('lang.trs_company_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_name" name="name" maxlength="120" required value="{{ $v('name') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_legal">{{ trans('lang.trs_legal_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_legal" name="legalName" maxlength="160" value="{{ $v('legalName') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_reg">{{ trans('lang.re_registration_number') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_reg" name="registrationNumber" maxlength="80" value="{{ $v('registrationNumber') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_lic">{{ trans('lang.trs_licence_number') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_lic" name="licenceNumber" maxlength="80" value="{{ $v('licenceNumber') }}"></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label" for="tc_desc">{{ trans('lang.description') }}</label>
                                <div class="col-7"><textarea class="form-control" id="tc_desc" name="description" rows="3" maxlength="2000">{{ $v('description') }}</textarea></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.re_logo') }}</label>
                                <div class="col-7">
                                    <input type="hidden" name="logo" id="tc_logo" value="{{ $v('logo') }}">
                                    <img id="tc_logo_img" src="{{ $v('logo') }}" alt="" style="max-width:120px;{{ $v('logo') ? '' : 'display:none' }}" class="mb-2 rounded d-block">
                                    <input type="file" accept="image/*" id="tc_logo_file" class="form-control">
                                    <div class="form-text text-muted tr-upload-state"></div>
                                </div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label">{{ trans('lang.re_section') }}</label>
                                <div class="col-7"><input type="text" class="form-control" value="{{ $sectionName }}" disabled></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label">{{ trans('lang.region') }}</label>
                                <div class="col-7"><input type="text" class="form-control" value="{{ $regionName }}{{ $currency ? ' (' . $currency . ')' : '' }}" disabled></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.trs_commission') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_rate" value="{{ $rateText }}" disabled>
                                    <div class="form-text text-muted">{{ trans('lang.trs_commission_help') }}</div></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_contact') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_email">{{ trans('lang.email') }}</label>
                                <div class="col-7"><input type="email" class="form-control" id="tc_email" name="email" maxlength="160" required value="{{ $v('email') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_phone">{{ trans('lang.phone') }}</label>
                                <div class="col-7"><div style="display:flex;gap:8px"><input type="text" class="form-control" style="flex:0 0 80px;width:80px" name="countryCode" maxlength="6" required value="{{ old('countryCode', $phone['countryCode'] ?? '') }}" aria-label="{{ trans('lang.reo_country_code') }}">
                                    <input type="text" class="form-control" style="flex:1 1 auto;min-width:0" id="tc_phone" name="phoneNumber" maxlength="20" required value="{{ old('phoneNumber', $phone['phoneNumber'] ?? '') }}"></div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_address" name="address" maxlength="300" required value="{{ $v('address') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_city">{{ trans('lang.re_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="tc_city" name="city" maxlength="80" value="{{ $v('city') }}"></div></div>
                        </fieldset>
                        {{-- T13: the company's fees and the validity of its tickets --}}
                        <fieldset id="tc_fees">
                            <legend>{{ trans('lang.trs_fees_validity') }}</legend>
                            <div class="form-group row width-100"><div class="col-12"><div class="form-text text-muted" id="tc_fees_help">{{ trans('lang.trs_fees_help') }}</div></div></div>
                            @foreach (['rebookingFee' => 'trs_rebooking_fee', 'rescheduleFee' => 'trs_reschedule_fee'] as $k => $label)
                                @php $f = Travel::fee($trCompany[$k] ?? null); @endphp
                                <div class="form-group row width-50"><label class="col-3 control-label" for="tc_{{ $k }}">{{ trans('lang.' . $label) }}</label>
                                    <div class="col-7"><div style="display:flex;gap:8px">
                                        <select class="form-control" style="flex:0 0 160px;width:160px" name="{{ $k }}Type" aria-label="{{ trans('lang.' . $label) }}">
                                            <option value="">{{ trans('lang.trs_no_fee') }}</option>
                                            <option value="percentage" {{ old($k . 'Type', $f['type'] ?? '') === 'percentage' ? 'selected' : '' }}>{{ trans('lang.trs_fee_percentage') }}</option>
                                            <option value="fixed" {{ old($k . 'Type', $f['type'] ?? '') === 'fixed' ? 'selected' : '' }}>{{ trans('lang.trs_fee_fixed') }} {{ $currency }}</option>
                                        </select>
                                        <input type="number" class="form-control" style="flex:1 1 auto;min-width:0;width:auto" id="tc_{{ $k }}" name="{{ $k }}Value" min="0" step="0.01" value="{{ old($k . 'Value', $f['value'] ?? '') }}"></div>
                                        <div class="form-text text-muted">{{ trans('lang.' . $label . '_help') }}</div></div></div>
                            @endforeach
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tc_validity">{{ trans('lang.trs_validity_days') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="tc_validity" name="validityDays" min="1" max="730" step="1" value="{{ old('validityDays', $trCompany['validityDays'] ?? '') }}" placeholder="{{ $settings['validityDays'] }}">
                                    <div class="form-text text-muted">{{ trans('lang.trs_validity_help', ['n' => $settings['validityDays']]) }}</div></div></div>
                        </fieldset>
                        <fieldset id="tc_bank">
                            <legend>{{ trans('lang.re_wd_bank_details') }}</legend>
                            <div class="form-group row width-100"><div class="col-12"><div class="form-text text-muted" id="tc_bank_help">{{ trans('lang.re_wd_bank_help') }} <a href="{{ route('tr.withdraw-method') }}">{{ trans('lang.re_wd_other_methods') }}</a></div></div></div>
                            @foreach (['holderName' => 're_wd_holder', 'bankName' => 're_wd_bank', 'branchName' => 're_wd_branch', 'accountNumber' => 're_wd_account', 'otherDetails' => 're_wd_other'] as $k => $label)
                                <div class="form-group row width-50"><label class="col-3 control-label" for="tc_bank_{{ $k }}">{{ trans('lang.' . $label) }}</label>
                                    <div class="col-7"><input type="text" class="form-control" id="tc_bank_{{ $k }}" name="bank[{{ $k }}]" maxlength="{{ $k === 'otherDetails' ? 300 : ($k === 'accountNumber' ? 40 : 120) }}" value="{{ old('bank.' . $k, $bank[$k] ?? '') }}"></div></div>
                            @endforeach
                        </fieldset>
                    </div></div>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary save-form-btn" id="tc_submit"><i class="fa fa-save"></i> {{ trans('lang.update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* The logo goes to Firebase Storage first; its link is saved with the form. */
    $('#tc_logo_file').on('change', async function () {
        var f = this.files && this.files[0];
        var $st = $(this).siblings('.tr-upload-state');
        if (!f) { return; }
        if (!/^image\//.test(f.type) || f.size > 5 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.re_upload_image_only')) !!}); return; }
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            var ref = firebase.storage().ref('travel/{{ $trCompany['id'] }}/logo_' + Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
            var snap = await ref.put(f, { contentType: f.type });
            var url = await snap.ref.getDownloadURL();
            $('#tc_logo').val(url); $('#tc_logo_img').attr('src', url).show(); $st.text({!! json_encode(trans('lang.re_uploaded_save')) !!});
        } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
</script>
@endsection
