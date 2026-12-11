@extends('layouts.app')
{{-- F11 Partner Panel: the company's details and its regions (several allowed, client 9 Dec). Its kind (finance, insurance,
     project management) is changed by the admin only. --}}
@section('content')
@php
    use App\Services\Partner;
    $p = $ptPartner;
    $sel = (array)old('regionIds', (array)($p['regionIds'] ?? []));
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pt_company')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <form method="POST" action="{{ route('partner.company.save') }}" id="pt_company_form">
                @csrf
                <div class="row">
                    <div class="col-md-6 form-group"><label>{{ trans('lang.pt_type') }}</label>
                        <input type="text" class="form-control" value="{{ trans('lang.pt_type_' . Partner::type($p)) }}" disabled>
                        <div class="form-text text-muted small">{{ trans('lang.pt_type_admin_only') }}</div></div>
                    <div class="col-md-6 form-group"><label for="pc_name">{{ trans('lang.pt_company_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="pc_name" name="name" maxlength="120" required value="{{ old('name', $p['name'] ?? '') }}"></div>
                    <div class="col-md-6 form-group"><label for="pc_legal">{{ trans('lang.pt_legal_name') }}</label>
                        <input type="text" class="form-control" id="pc_legal" name="legalName" maxlength="160" value="{{ old('legalName', $p['legalName'] ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label for="pc_reg">{{ trans('lang.re_registration_number') }}</label>
                        <input type="text" class="form-control" id="pc_reg" name="registrationNumber" maxlength="80" value="{{ old('registrationNumber', $p['registrationNumber'] ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label for="pc_lic">{{ trans('lang.re_licence_number') }}</label>
                        <input type="text" class="form-control" id="pc_lic" name="licenceNumber" maxlength="80" value="{{ old('licenceNumber', $p['licenceNumber'] ?? '') }}"></div>
                    <div class="col-md-6 form-group"><label for="pc_email">{{ trans('lang.email') }} <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="pc_email" name="email" maxlength="160" required value="{{ old('email', $p['email'] ?? '') }}"></div>
                    <div class="col-md-6 form-group"><label for="pc_phone">{{ trans('lang.phone') }} <span class="text-danger">*</span></label>
                        <div style="display:flex;gap:8px"><input type="text" class="form-control" style="flex:0 0 80px;width:80px" name="countryCode" maxlength="6" required value="{{ old('countryCode', $p['phone']['countryCode'] ?? '') }}" aria-label="{{ trans('lang.reo_country_code') }}">
                            <input type="text" class="form-control" style="flex:1 1 auto;min-width:0" id="pc_phone" name="phoneNumber" maxlength="20" required value="{{ old('phoneNumber', $p['phone']['phoneNumber'] ?? '') }}"></div></div>
                    <div class="col-md-6 form-group"><label for="pc_address">{{ trans('lang.address') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="pc_address" name="address" maxlength="300" required value="{{ old('address', $p['address'] ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label for="pc_city">{{ trans('lang.re_city') }}</label>
                        <input type="text" class="form-control" id="pc_city" name="city" maxlength="80" value="{{ old('city', $p['city'] ?? '') }}"></div>
                    <div class="col-md-3 form-group"><label for="pc_country">{{ trans('lang.pt_country') }}</label>
                        <input type="text" class="form-control" id="pc_country" name="country" maxlength="80" value="{{ old('country', $p['country'] ?? '') }}"></div>
                    <div class="col-md-12 form-group"><label for="pc_regions">{{ trans('lang.pt_regions') }} <span class="text-danger">*</span></label>
                        <select class="form-control" id="pc_regions" name="regionIds[]" multiple required>
                            @foreach ($regions as $rid => $rname)<option value="{{ $rid }}" {{ in_array($rid, $sel, true) ? 'selected' : '' }}>{{ $rname }}</option>@endforeach
                        </select>
                        <div class="form-text text-muted small">{{ trans('lang.pt_regions_help') }}</div></div>
                    <div class="col-md-12 form-group"><label for="pc_desc">{{ trans('lang.pt_description') }}</label>
                        <textarea class="form-control" id="pc_desc" name="description" rows="4" maxlength="2000">{{ old('description', $p['description'] ?? '') }}</textarea></div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $(function () { if ($.fn.select2) { $('#pc_regions').select2({ width: '100%' }); } });
</script>
@endsection
