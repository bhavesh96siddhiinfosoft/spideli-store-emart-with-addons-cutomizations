@extends('layouts.app')
{{-- F11 phase 2: one policy. Activate a paid policy (policy number, optional PDF documents) or refuse it (the first premium goes
     back to the customer); decide a cancellation (refund from the partner's wallet, user 11 Dec) or keep it; change the renewal
     premium before the customer pays it. Its premiums and claims below. --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
@php
    use App\Services\PartnerInsurance as PI;
    $cur = $p['currency'] ?? '';
    $st = (string)($p['status'] ?? '');
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pi_policy') . ' · ' . ($p['productName'] ?? '')])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('partner.insurance.policies') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ trans('lang.pi_policies') }}</a></div>
        <div class="row">
            <div class="col-lg-5"><div class="card"><div class="card-body">
                <h5>{{ $p['productName'] ?? '' }} <span class="badge {{ $piBadge($st) }}" id="pi_policy_status">{{ $piStatus($st) }}</span></h5>
                <table class="table table-sm mb-0">
                    <tr><th>{{ trans('lang.pi_customer') }}</th><td>{{ $names[$p['userId'] ?? ''] ?? '' }}</td></tr>
                    <tr><th>{{ trans('lang.pi_policy_number') }}</th><td>{{ $p['policyNumber'] ?? '' }}</td></tr>
                    <tr><th>{{ trans('lang.pi_cover') }}</th><td>{{ $piDay($p['coverStart'] ?? null) }} – {{ $piDay($p['coverEnd'] ?? null) }}</td></tr>
                    <tr><th>{{ trans('lang.pi_premium_year') }}</th><td>{{ $piMoney($p['premium'] ?? 0, $cur) }}</td></tr>
                    <tr><th>{{ trans('lang.pi_installment') }}</th><td>{{ $piMoney($p['installmentAmount'] ?? 0, $cur) }} · {{ trans('lang.pi_freq_' . ($p['frequency'] ?? 'annual')) }}</td></tr>
                    @if (isset($p['brokeragePercent']))<tr><th>{{ trans('lang.pi_commission') }}</th><td>{{ $p['brokeragePercent'] }} %</td></tr>@endif
                    @if (!empty($p['renewalPremium']))<tr><th>{{ trans('lang.pi_renewal_premium') }}</th><td>{{ $piMoney($p['renewalPremium'], $cur) }}</td></tr>@endif
                    @foreach ((array)($p['documents'] ?? []) as $i => $d)
                        <tr><th>{{ trans('lang.re_document') }}</th><td><a href="{{ route('partner.insurance.policies.document', [$p['id'], $i]) }}" target="_blank" rel="noopener">{{ $d['name'] ?? trans('lang.re_document') }}</a></td></tr>
                    @endforeach
                </table>
            </div></div></div>
            <div class="col-lg-7">
                @if ($st === 'pending_activation')
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pi_activate') }}</h5>
                    <p class="text-muted small">{{ trans('lang.pi_activate_help') }}</p>
                    <form method="POST" action="{{ route('partner.insurance.policies.action', [$p['id'], 'activate']) }}" id="pi_activate_form">
                        @csrf
                        <div class="form-group"><label for="pa-num">{{ trans('lang.pi_policy_number') }} <span class="text-danger">*</span></label>
                            <input type="text" id="pa-num" name="policyNumber" class="form-control" maxlength="100" required value="{{ old('policyNumber') }}"></div>
                        @include('partner.insurance._pdf_upload', ['folder' => 'insurance_policies/' . ($p['userId'] ?? '-') . '/' . $p['id'] . '/'])
                        <button type="submit" class="btn btn-success mt-3">{{ trans('lang.pi_activate') }}</button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('partner.insurance.policies.action', [$p['id'], 'refuse']) }}" class="form-inline" onsubmit="return confirm({{ json_encode(trans('lang.pi_refuse_policy_confirm')) }})">
                        @csrf<input type="text" name="reason" class="form-control mr-2" style="min-width:260px" maxlength="300" required placeholder="{{ trans('lang.pi_reason_customer') }}" aria-label="{{ trans('lang.pi_reason') }}">
                        <button type="submit" class="btn btn-outline-danger">{{ trans('lang.pi_refuse_refund') }}</button>
                    </form>
                </div></div>
                @elseif ($st === 'cancellation_requested')
                <div class="card"><div class="card-body" id="pi_cancel_box">
                    <h5>{{ trans('lang.pi_cancellation') }}</h5>
                    <p class="text-muted small">{{ trans('lang.pi_cancellation_help') }}</p>
                    <form method="POST" action="{{ route('partner.insurance.policies.action', [$p['id'], 'cancel']) }}" class="form-inline mb-2" onsubmit="return confirm({{ json_encode(trans('lang.pi_cancel_confirm')) }})">
                        @csrf<label for="pc-refund" class="mr-2">{{ trans('lang.pi_refund') }} ({{ $cur }})</label>
                        <input type="text" inputmode="decimal" id="pc-refund" name="refund" class="form-control mr-2" style="width:160px" required value="{{ old('refund', '0') }}">
                        <input type="text" name="note" class="form-control mr-2" maxlength="300" placeholder="{{ trans('lang.pi_note') }}" aria-label="{{ trans('lang.pi_note') }}">
                        <button type="submit" class="btn btn-danger">{{ trans('lang.pi_cancel_policy') }}</button>
                    </form>
                    <form method="POST" action="{{ route('partner.insurance.policies.action', [$p['id'], 'keep']) }}">
                        @csrf<button type="submit" class="btn btn-outline-secondary">{{ trans('lang.pi_keep_policy') }}</button>
                    </form>
                </div></div>
                @elseif ($st === 'renewal_due' && empty($p['renewalRequestedAt']))
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pi_renewal') }}</h5>
                    <form method="POST" action="{{ route('partner.insurance.policies.action', [$p['id'], 'renewal-premium']) }}" class="form-inline" id="pi_renewal_form">
                        @csrf<label for="pr-renew" class="mr-2">{{ trans('lang.pi_renewal_premium') }} ({{ $cur }})</label>
                        <input type="text" inputmode="decimal" id="pr-renew" name="renewalPremium" class="form-control mr-2" style="width:160px" required value="{{ old('renewalPremium', PI::major($p['renewalPremium'] ?? $p['premium'] ?? 0, $cur)) }}">
                        <button type="submit" class="btn btn-primary">{{ trans('lang.save') }}</button>
                    </form>
                </div></div>
                @endif
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pi_premiums') }}</h5>
                    <table class="table table-sm table-bordered mb-0" id="pi_premiums">
                        <thead><tr><th>#</th><th>{{ trans('lang.pi_due') }}</th><th>{{ trans('lang.re_wallet_amount') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($premiums as $pid => $pr)
                            <tr><td>{{ substr(strrchr($pid, '_'), 1) }}</td><td>{{ $piDay($pr['dueDate'] ?? $pr['paidAt'] ?? null) }}</td><td>{{ $piMoney($pr['amount'] ?? 0, $cur) }}</td>
                                <td><span class="badge {{ $piBadge($pr['status'] ?? '') }}">{{ $piStatus($pr['status'] ?? '') }}</span>@if (($pr['partnerSettled'] ?? null) === true) <span class="small text-success">{{ trans('lang.pi_credited') }}</span>@endif</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">—</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    @if ($claims)
                        <h5 class="mt-3">{{ trans('lang.pi_claims') }}</h5>
                        <ul class="mb-0">@foreach ($claims as $cid => $c)<li><a href="{{ route('partner.insurance.claims.show', $cid) }}">{{ $piDay($c['createdAt'] ?? null) }} · {{ $piMoney($c['amountClaimed'] ?? 0, $cur) }} · {{ $piStatus($c['status'] ?? '') }}</a></li>@endforeach</ul>
                    @endif
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@stack('pi_scripts')
@endsection
