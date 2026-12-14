@extends('layouts.app')
{{-- F11 phase 3: a fund of the finance company (new / edit), the same fields as the admin's fund form (the manager is the
     company). The admin's engine checks and saves it; a new fund needs its first unit price. Documents: PDFs uploaded to
     Firebase Storage (investment_funds/...) from the browser. --}}
@section('content')
@php
    use App\Services\PartnerFinance as PF;
    $f = $fund ?? [];
    $cur = $f['currency'] ?? old('currency', $currencies[0] ?? '');
    $v = function ($key, $default = '') use ($f) { return old($key, $f[$key] ?? $default); };
    $check = function ($key, $stored) { return old('_sent') ? (bool)old($key) : (bool)$stored; };
    $money = function ($value) use ($cur) { return PF::major($value, $cur); };
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => $id ? ($f['name'] ?? trans('lang.pf_fund')) : trans('lang.pf_new_fund')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            @if (!$id && !$currencies)
                <div class="alert alert-warning">{{ trans('lang.pi_no_currency') }}</div>
            @else
            <form method="POST" action="{{ $id ? route('partner.finance.funds.update', $id) : route('partner.finance.funds.store') }}" id="pf_fund_form">
                @csrf
                <input type="hidden" name="_sent" value="1">
                <h5>{{ trans('lang.pf_fund') }}</h5>
                <div class="row">
                    <div class="col-md-6 form-group"><label for="fd-name">{{ trans('lang.re_name') }} <span class="text-danger">*</span></label>
                        <input type="text" id="fd-name" name="name" class="form-control" maxlength="120" required value="{{ $v('name') }}"></div>
                    <div class="col-md-3 form-group"><label for="fd-asset">{{ trans('lang.pf_asset_class') }} <span class="text-danger">*</span></label>
                        <select id="fd-asset" name="assetClass" class="form-control" required>
                            @foreach (PF::ASSET_CLASSES as $a)<option value="{{ $a }}" {{ $v('assetClass') === $a ? 'selected' : '' }}>{{ trans('lang.pf_asset_' . $a) }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label for="fd-risk">{{ trans('lang.pf_risk') }} (1-7) <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="7" id="fd-risk" name="riskLevel" class="form-control" required value="{{ $v('riskLevel', 3) }}"></div>
                    <div class="col-md-3 form-group"><label for="fd-cur">{{ trans('lang.pt_currency') }} <span class="text-danger">*</span></label>
                        @if ($id)<input type="text" class="form-control" value="{{ $cur }}" disabled>
                        @else<select id="fd-cur" name="currency" class="form-control" required>
                            @foreach ($currencies as $c)<option value="{{ $c }}" {{ $cur === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach
                        </select>@endif</div>
                    @if (!$id)
                    <div class="col-md-3 form-group"><label for="fd-nav">{{ trans('lang.pf_first_price') }} <span class="text-danger">*</span></label>
                        <input type="text" inputmode="decimal" id="fd-nav" name="navPerUnit" class="form-control" required value="{{ old('navPerUnit') }}"></div>
                    @endif
                    <div class="col-md-3 form-group"><label for="fd-status">{{ trans('lang.status') }}</label>
                        <select id="fd-status" name="status" class="form-control">
                            @foreach (PF::FUND_STATUSES as $st)<option value="{{ $st }}" {{ $v('status', 'open') === $st ? 'selected' : '' }}>{{ trans('lang.pf_status_' . $st) }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label for="fd-order">{{ trans('lang.pi_order') }}</label>
                        <input type="number" id="fd-order" name="order" class="form-control" value="{{ $v('order', 0) }}"></div>
                    <div class="col-md-12 form-group"><input type="checkbox" id="fd-pub" name="published" value="1" {{ $check('published', $f['published'] ?? false) ? 'checked' : '' }}>
                        <label for="fd-pub">{{ trans('lang.pi_published_help') }}</label></div>
                    <div class="col-md-12 form-group"><label for="fd-desc">{{ trans('lang.pi_description') }}</label>
                        <textarea id="fd-desc" name="description" class="form-control" rows="3">{{ $v('description') }}</textarea></div>
                    <div class="col-md-6 form-group"><label for="fd-obj">{{ trans('lang.pf_objective') }}</label>
                        <textarea id="fd-obj" name="objective" class="form-control" rows="2">{{ $v('objective') }}</textarea></div>
                    <div class="col-md-6 form-group"><label for="fd-elig">{{ trans('lang.pf_eligibility') }}</label>
                        <textarea id="fd-elig" name="eligibility" class="form-control" rows="2">{{ $v('eligibility') }}</textarea></div>
                </div>
                <h5 class="mt-3">{{ trans('lang.pf_amounts_fees') }}</h5>
                <div class="row">
                    <div class="col-md-3 form-group"><label for="fd-min">{{ trans('lang.pf_min_investment') }}</label>
                        <input type="text" inputmode="decimal" id="fd-min" name="minInvestment" class="form-control" value="{{ old('minInvestment', $money($f['minInvestment'] ?? '')) }}"></div>
                    <div class="col-md-3 form-group"><label for="fd-minadd">{{ trans('lang.pf_min_additional') }}</label>
                        <input type="text" inputmode="decimal" id="fd-minadd" name="minAdditional" class="form-control" value="{{ old('minAdditional', $money($f['minAdditional'] ?? '')) }}"></div>
                    @foreach (['subscriptionPercent', 'managementPercent', 'redemptionPercent', 'performancePercent'] as $k)
                        <div class="col-md-3 form-group"><label for="fd-{{ $k }}">{{ trans('lang.pf_fee_' . $k) }} (%)</label>
                            <input type="text" inputmode="decimal" id="fd-{{ $k }}" name="{{ $k }}" class="form-control" value="{{ old($k, $f['fees'][$k] ?? '') }}"></div>
                    @endforeach
                    <div class="col-md-3 form-group"><label for="fd-lock">{{ trans('lang.pf_lockup') }}</label>
                        <input type="number" min="0" id="fd-lock" name="lockUpDays" class="form-control" value="{{ $v('lockUpDays', 0) }}"></div>
                    <div class="col-md-3 form-group"><label for="fd-settle">{{ trans('lang.pf_settlement') }}</label>
                        <input type="number" min="0" id="fd-settle" name="settlementDays" class="form-control" value="{{ $v('settlementDays', 0) }}"></div>
                    <div class="col-md-6 form-group"><label class="d-block">{{ trans('lang.pf_redemptions') }}</label>
                        <input type="checkbox" id="fd-ra" name="redemptionAllowed" value="1" {{ $check('redemptionAllowed', $f['redemption']['allowed'] ?? true) ? 'checked' : '' }}> <label for="fd-ra">{{ trans('lang.pf_redemption_allowed') }}</label>
                        <input type="checkbox" id="fd-rp" name="redemptionPartial" value="1" class="ml-3" {{ $check('redemptionPartial', $f['redemption']['partial'] ?? true) ? 'checked' : '' }}> <label for="fd-rp">{{ trans('lang.pf_redemption_partial') }}</label></div>
                </div>
                <p class="text-muted small">{{ trans('lang.pf_commission_help') }}</p>
                <h5 class="mt-3">{{ trans('lang.pf_performance') }} (%)</h5>
                <div class="row">
                    @foreach (PF::PERFORMANCE as $k)
                        <div class="col form-group"><label for="fd-p-{{ $k }}" class="small">{{ trans('lang.pf_perf_' . $k) }}</label>
                            <input type="text" inputmode="decimal" id="fd-p-{{ $k }}" name="performance[{{ $k }}]" class="form-control" value="{{ old('performance.' . $k, $f['performance'][$k] ?? '') }}"></div>
                    @endforeach
                </div>
                <h5 class="mt-3">{{ trans('lang.pi_terms_documents') }}</h5>
                <div class="form-group"><label for="fd-terms">{{ trans('lang.pi_terms') }}</label>
                    <textarea id="fd-terms" name="terms" class="form-control" rows="8">{{ $v('terms') }}</textarea>
                    <div class="form-text text-muted small">{{ $id ? trans('lang.pf_terms_version', ['n' => (int)($f['termsVersion'] ?? 1)]) : trans('lang.pf_terms_help') }}</div></div>
                @if (!empty($f['documents']))
                    <table class="table table-bordered table-sm mb-3">
                        <thead><tr><th>{{ trans('lang.re_document') }}</th><th style="width:140px">{{ trans('lang.pi_remove') }}</th></tr></thead>
                        <tbody>
                        @foreach ((array)$f['documents'] as $i => $d)
                            <tr><td><a href="{{ route('partner.finance.funds.document', [$id, $i]) }}" target="_blank" rel="noopener">{{ $d['name'] ?? trans('lang.re_document') }}</a></td>
                                <td><input type="checkbox" id="fdoc-rm-{{ $i }}" name="removeDocuments[]" value="{{ $i }}"> <label for="fdoc-rm-{{ $i }}">{{ trans('lang.pi_remove') }}</label></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                @include('partner.insurance._pdf_upload', ['folder' => 'investment_funds/' . $ptPartner['id'] . '/'])
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    <a href="{{ route('partner.finance.funds') }}" class="btn btn-default">{{ trans('lang.pi_back') }}</a>
                </div>
            </form>
            @endif
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
@stack('pi_scripts')
@endsection
