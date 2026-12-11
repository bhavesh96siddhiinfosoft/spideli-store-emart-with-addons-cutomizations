@extends('layouts.app')
{{-- F11 phase 2: one claim. The partner decides it (client 9 Dec): review, ask the customer, approve an amount, pay it (from
     the partner's wallet to the customer's Finance wallet, user 11 Dec), or reject it. The customer's documents open through
     a short signed link. --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
@php
    $cur = $c['currency'] ?? '';
    $st = (string)($c['status'] ?? '');
    $balance = (int)($balances[$cur] ?? 0);
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pi_claim') . ' · ' . ($c['productName'] ?? '')])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('partner.insurance.claims') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ trans('lang.pi_claims') }}</a></div>
        <div class="row">
            <div class="col-lg-5"><div class="card"><div class="card-body">
                <h5>{{ $c['productName'] ?? '' }} <span class="badge {{ $piBadge($st) }}" id="pi_claim_status">{{ $piStatus($st) }}</span></h5>
                <table class="table table-sm mb-0">
                    <tr><th>{{ trans('lang.pi_customer') }}</th><td>{{ $names[$c['userId'] ?? ''] ?? '' }}</td></tr>
                    <tr><th>{{ trans('lang.pi_policy_number') }}</th><td><a href="{{ route('partner.insurance.policies.show', $c['policyId']) }}">{{ $c['policyNumber'] ?? ($policy['policyNumber'] ?? '') }}</a></td></tr>
                    <tr><th>{{ trans('lang.pi_incident') }}</th><td>{{ $piDay($c['incidentDate'] ?? null) }}</td></tr>
                    <tr><th>{{ trans('lang.pi_amount_claimed') }}</th><td>{{ $piMoney($c['amountClaimed'] ?? 0, $cur) }}</td></tr>
                    @if (isset($c['approvedAmount']))<tr><th>{{ trans('lang.pi_approved_amount') }}</th><td>{{ $piMoney($c['approvedAmount'], $cur) }}</td></tr>@endif
                    @if (isset($c['paidAmount']))<tr><th>{{ trans('lang.pi_paid_amount') }}</th><td>{{ $piMoney($c['paidAmount'], $cur) }} · {{ $c['reference'] ?? '' }}</td></tr>@endif
                    @if (!empty($c['reason']))<tr><th>{{ trans('lang.pi_reason') }}</th><td>{{ $c['reason'] }}</td></tr>@endif
                    <tr><th>{{ trans('lang.pi_description') }}</th><td style="white-space:pre-line">{{ $c['description'] ?? '' }}</td></tr>
                    @foreach ((array)($c['documents'] ?? []) as $i => $d)
                        <tr><th>{{ trans('lang.re_document') }} {{ $i + 1 }}</th><td><a href="{{ route('partner.insurance.claims.file', [$c['id'], $i]) }}" target="_blank" rel="noopener">{{ is_array($d) ? ($d['name'] ?? trans('lang.view')) : trans('lang.view') }}</a></td></tr>
                    @endforeach
                </table>
            </div></div></div>
            <div class="col-lg-7">
                @if (in_array($st, ['submitted', 'under_review', 'info_requested'], true))
                <div class="card"><div class="card-body" id="pi_claim_decide">
                    <h5>{{ trans('lang.pi_decide') }}</h5>
                    @if ($st === 'submitted')
                        <form method="POST" action="{{ route('partner.insurance.claims.action', [$c['id'], 'review']) }}" class="mb-3">@csrf<button type="submit" class="btn btn-outline-primary">{{ trans('lang.pi_start_review') }}</button></form>
                    @endif
                    @if ($st !== 'info_requested')
                    <form method="POST" action="{{ route('partner.insurance.claims.action', [$c['id'], 'approve']) }}" class="form-inline mb-3" id="pi_approve_claim">
                        @csrf<label for="ca-amount" class="mr-2">{{ trans('lang.pi_approve_amount') }} ({{ $cur }})</label>
                        <input type="text" inputmode="decimal" id="ca-amount" name="amount" class="form-control mr-2" style="width:150px" required value="{{ old('amount', \App\Services\PartnerInsurance::major($c['amountClaimed'] ?? 0, $cur)) }}">
                        <input type="text" name="text" class="form-control mr-2" maxlength="300" placeholder="{{ trans('lang.pi_note') }}" aria-label="{{ trans('lang.pi_note') }}">
                        <button type="submit" class="btn btn-success">{{ trans('lang.pi_approve') }}</button>
                    </form>
                    <form method="POST" action="{{ route('partner.insurance.claims.action', [$c['id'], 'request-info']) }}" class="form-inline mb-3">
                        @csrf<input type="text" name="text" class="form-control mr-2" style="min-width:260px" maxlength="300" required placeholder="{{ trans('lang.pi_question_customer') }}" aria-label="{{ trans('lang.pi_question_customer') }}">
                        <button type="submit" class="btn btn-outline-primary">{{ trans('lang.pi_ask_customer') }}</button>
                    </form>
                    @endif
                    <form method="POST" action="{{ route('partner.insurance.claims.action', [$c['id'], 'reject']) }}" class="form-inline">
                        @csrf<input type="text" name="text" class="form-control mr-2" style="min-width:260px" maxlength="300" required placeholder="{{ trans('lang.pi_reason_customer') }}" aria-label="{{ trans('lang.pi_reason') }}">
                        <button type="submit" class="btn btn-outline-danger">{{ trans('lang.pi_reject') }}</button>
                    </form>
                </div></div>
                @elseif ($st === 'approved')
                <div class="card"><div class="card-body" id="pi_claim_pay">
                    <h5>{{ trans('lang.pi_pay_claim') }}</h5>
                    <p class="small {{ $balance < (int)($c['approvedAmount'] ?? 0) ? 'text-danger' : 'text-muted' }}" id="pi_pay_balance">{{ trans('lang.pi_pay_help', ['balance' => $piMoney($balance, $cur)]) }}</p>
                    <form method="POST" action="{{ route('partner.insurance.claims.action', [$c['id'], 'pay']) }}" class="form-inline" onsubmit="return confirm({{ json_encode(trans('lang.pi_pay_confirm')) }})">
                        @csrf<input type="text" name="text" class="form-control mr-2" maxlength="100" placeholder="{{ trans('lang.pi_your_reference') }}" aria-label="{{ trans('lang.pi_your_reference') }}">
                        <button type="submit" class="btn btn-success">{{ trans('lang.pi_pay') }} {{ $piMoney($c['approvedAmount'] ?? 0, $cur) }}</button>
                    </form>
                </div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
