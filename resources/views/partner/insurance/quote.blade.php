@extends('layouts.app')
{{-- F11 phase 2: one quote: the customer's answers, the suggestion from the product's rating, price it (the customer is
     notified and accepts in the app) or refuse it with a reason. --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
@php
    use App\Services\PartnerInsurance as PI;
    $cur = $q['currency'] ?? '';
    $labels = [];
    foreach ((array)($product['rating']['factors'] ?? []) as $f) { $labels[$f['key'] ?? ''] = $f['label'] ?? ($f['key'] ?? ''); }
    $open = ($q['status'] ?? '') === 'requested';
    $start = $q['coverStart'] ?? null;
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pi_quote') . ' · ' . ($q['productName'] ?? '')])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('partner.insurance.quotes') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ trans('lang.pi_quotes') }}</a></div>
        <div class="row">
            <div class="col-lg-5"><div class="card"><div class="card-body">
                <h5>{{ $q['productName'] ?? '' }} <span class="badge {{ $piBadge($q['status'] ?? '') }}">{{ $piStatus($q['status'] ?? '') }}</span></h5>
                <table class="table table-sm mb-0" id="pi_quote_info">
                    <tr><th>{{ trans('lang.pi_customer') }}</th><td>{{ $names[$q['userId'] ?? ''] ?? '' }}</td></tr>
                    <tr><th>{{ trans('lang.pi_frequency') }}</th><td>{{ trans('lang.pi_freq_' . ($q['frequency'] ?? 'annual')) }}</td></tr>
                    <tr><th>{{ trans('lang.pi_cover_start') }}</th><td>{{ $piDay($start) }}</td></tr>
                    @foreach ((array)($q['answers'] ?? []) as $k => $a)<tr><th>{{ $labels[$k] ?? $k }}</th><td>{{ is_scalar($a) ? $a : json_encode($a) }}</td></tr>@endforeach
                    @if (!$open)
                        <tr><th>{{ trans('lang.pi_premium_year') }}</th><td>{{ $piMoney($q['premium'] ?? 0, $cur) }}</td></tr>
                        <tr><th>{{ trans('lang.pi_installment') }}</th><td>{{ $piMoney($q['installmentAmount'] ?? 0, $cur) }}</td></tr>
                        <tr><th>{{ trans('lang.pi_valid_until') }}</th><td>{{ $piDay($q['validUntil'] ?? null) }}</td></tr>
                        @if (!empty($q['reason']))<tr><th>{{ trans('lang.pi_reason') }}</th><td>{{ $q['reason'] }}</td></tr>@endif
                    @endif
                </table>
            </div></div></div>
            <div class="col-lg-7">
                @if ($open)
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pi_price_quote') }}</h5>
                    @if ($suggestion)
                        <div class="alert alert-info small" id="pi_suggestion">{{ trans('lang.pi_suggested') }}: <strong>{{ $piMoney($suggestion['premium'], $cur) }}</strong> / {{ trans('lang.pi_year') }} · {{ $piMoney($suggestion['installment'], $cur) }}
                            <ul class="mb-0 mt-1">@foreach ($suggestion['lines'] as $l)<li>{{ $l }}</li>@endforeach</ul></div>
                    @endif
                    <form method="POST" action="{{ route('partner.insurance.quotes.action', [$q['id'], 'price']) }}" id="pi_price_form">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 form-group"><label for="qp-premium">{{ trans('lang.pi_premium_year') }} ({{ $cur }})</label>
                                <input type="text" inputmode="decimal" id="qp-premium" name="premium" class="form-control" required value="{{ old('premium', $suggestion ? PI::major($suggestion['premium'], $cur) : '') }}"></div>
                            <div class="col-md-4 form-group"><label for="qp-inst">{{ trans('lang.pi_installment') }} ({{ $cur }})</label>
                                <input type="text" inputmode="decimal" id="qp-inst" name="installmentAmount" class="form-control" required value="{{ old('installmentAmount', $suggestion ? PI::major($suggestion['installment'], $cur) : '') }}"></div>
                            <div class="col-md-4 form-group"><label for="qp-ded">{{ trans('lang.pi_deductible') }} ({{ $cur }})</label>
                                <input type="text" inputmode="decimal" id="qp-ded" name="deductible" class="form-control" value="{{ old('deductible', PI::major($product['deductible'] ?? 0, $cur)) }}"></div>
                            <div class="col-md-4 form-group"><label for="qp-start">{{ trans('lang.pi_cover_start') }}</label>
                                <input type="date" id="qp-start" name="coverStart" class="form-control" required value="{{ old('coverStart', $start instanceof \DateTimeInterface ? $start->format('Y-m-d') : '') }}"></div>
                            <div class="col-md-4 form-group"><label for="qp-valid">{{ trans('lang.pi_valid_until') }}</label>
                                <input type="date" id="qp-valid" name="validUntil" class="form-control" required value="{{ old('validUntil', date('Y-m-d', strtotime('+14 days'))) }}"></div>
                            <div class="col-md-4 form-group"><label for="qp-ref">{{ trans('lang.pi_your_reference') }}</label>
                                <input type="text" id="qp-ref" name="insurerReference" class="form-control" maxlength="100" value="{{ old('insurerReference') }}"></div>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ trans('lang.pi_send_quote') }}</button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('partner.insurance.quotes.action', [$q['id'], 'refuse']) }}" class="form-inline" id="pi_refuse_quote">
                        @csrf<input type="text" name="reason" class="form-control mr-2" style="min-width:260px" maxlength="300" required placeholder="{{ trans('lang.pi_reason_customer') }}" aria-label="{{ trans('lang.pi_reason') }}">
                        <button type="submit" class="btn btn-outline-danger">{{ trans('lang.pi_refuse') }}</button>
                    </form>
                </div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
