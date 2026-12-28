@extends('layouts.app')
{{-- Car Rental: the company's wallet (owner; R10: its share of each rental is added by Spideli after the return) and its
     withdrawals (as the transport companies'). --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => trans('lang.re_wallet')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="tr-stat" style="background:#e6f4ea"><div>{{ trans('lang.re_wallet_balance') }}</div><h4 id="re_wallet_balance" class="{{ $balance < 0 ? 'text-danger' : '' }}">{{ RA::amount($balance, $currency) ?: '0' }}</h4></div>
                <p class="small text-muted mt-2">{{ trans('lang.rms_wallet_help') }}</p>
                {{-- withdrawals (user, 9 Dec): the amount leaves the wallet now; the admin pays it, or rejects it (back to the wallet) --}}
                <div class="card" id="re_withdraw_box">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_wd_title') }}</h4></div>
                    <div class="card-body">
                        @if (!$methods)
                            <p class="text-muted small mb-0" id="re_wd_no_method">{{ trans('lang.re_wd_no_method') }}
                                <a href="{{ route('rm.company') }}#tc_bank">{{ trans('lang.re_wd_bank_details') }}</a> · <a href="{{ route('rm.withdraw-method') }}">{{ trans('lang.re_wd_other_methods') }}</a></p>
                        @else
                            <form method="POST" action="{{ route('rm.wallet.withdraw') }}" id="re_withdraw_form">
                                @csrf
                                <div class="form-group"><label for="wd_amount">{{ trans('lang.re_wallet_amount') }} {{ $currency ? '(' . $currency . ')' : '' }}</label>
                                    <input type="number" class="form-control" id="wd_amount" name="amount" min="{{ $minimum ?? 0 }}" max="{{ $balance }}" step="{{ in_array($currency, RA::ZERO_DECIMAL, true) ? '1' : '0.01' }}" required value="{{ old('amount') }}">
                                    @if ($minimum !== null)<div class="form-text text-muted small">{{ trans('lang.re_wd_minimum', ['amount' => RA::amount($minimum, $currency)]) }}</div>@endif</div>
                                <div class="form-group"><label for="wd_method">{{ trans('lang.re_wd_pay_to') }}</label>
                                    <select class="form-control" id="wd_method" name="method" required>
                                        @foreach ($methods as $m => $info)<option value="{{ $m }}" {{ old('method') === $m ? 'selected' : '' }}>{{ $info['label'] }}{{ $m === 'bank' ? ' (' . ($info['details']['bankName'] ?? '') . ' ' . substr((string)($info['details']['accountNumber'] ?? ''), -4) . ')' : '' }}</option>@endforeach
                                    </select></div>
                                <div class="form-group"><label for="wd_note">{{ trans('lang.re_wd_note') }}</label>
                                    <input type="text" class="form-control" id="wd_note" name="note" maxlength="500" value="{{ old('note') }}"></div>
                                <button type="submit" class="btn btn-primary btn-block" onclick="return confirm({{ json_encode(trans('lang.re_wd_confirm')) }})">{{ trans('lang.re_wd_send') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_wallet_lines') }}</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display table table-hover table-striped table-bordered mb-0" id="re_wallet_lines" width="100%">
                                <thead><tr><th>{{ trans('lang.re_date') }}</th><th>{{ trans('lang.re_wallet_what') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                                <tbody>
                                @forelse ($lines as $id => $l)
                                    @php $in = ($l['isTopUp'] ?? false) === true; $oid = (string)($l['order_id'] ?? ''); @endphp
                                    <tr>
                                        <td class="small" data-order="{{ RA::ts($l['date'] ?? null) }}">{{ RA::display($l['date'] ?? null) }}</td>
                                        <td>{{ ['Withdrawal request' => trans('lang.re_wd_line_request'), 'Withdrawal refused: amount returned' => trans('lang.re_wd_line_refund'), 'Car rental earning' => trans('lang.rms_line_earning'), 'Car rental extra' => trans('lang.rms_line_extra'), 'Car rental damage (deposit)' => trans('lang.rms_line_damage')][(string)($l['note'] ?? '')] ?? (string)($l['note'] ?? '') }}
                                            @if (($l['serviceType'] ?? '') === 'rental-service' && preg_match('/^[A-Za-z0-9_-]{1,128}$/', $oid))<a href="{{ route('rm.bookings.show', $oid) }}" class="small ml-1">{{ trans('lang.rms_booking') }}</a>@endif</td>
                                        <td class="text-right {{ $in ? 'text-success' : 'text-danger' }}" data-order="{{ ($in ? 1 : -1) * (float)($l['amount'] ?? 0) }}">{{ $in ? '+' : '-' }} {{ RA::amount($l['amount'] ?? 0, $currency) }}</td>
                                    </tr>
                                @empty
                                    <tr class="tr-empty"><td colspan="3" class="text-muted">{{ trans('lang.re_wallet_empty') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card" id="re_withdrawals">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_wd_requests') }}</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display table table-hover table-striped table-bordered mb-0" id="tr_withdrawals" width="100%">
                                <thead><tr><th>{{ trans('lang.re_date') }}</th><th>{{ trans('lang.re_wd_pay_to') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                                <tbody>
                                @forelse ($withdrawals as $wid => $w)
                                    @php $ws = in_array($w['status'] ?? '', ['pending', 'paid', 'rejected'], true) ? $w['status'] : 'pending'; @endphp
                                    <tr>
                                        <td class="small" data-order="{{ RA::ts($w['createdAt'] ?? null) }}">{{ RA::display($w['createdAt'] ?? null) }}</td>
                                        <td>{{ RA::WITHDRAW_LABELS[$w['method'] ?? ''] ?? '' }}</td>
                                        <td class="text-right">{{ RA::amount($w['amount'] ?? 0, $w['currency'] ?? $currency) }}</td>
                                        <td><span class="badge {{ ['pending' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'][$ws] }}">{{ trans('lang.re_wd_st_' . $ws) }}</span>
                                            @if (!empty($w['adminNote']))<div class="small text-muted">{{ $w['adminNote'] }}</div>@endif</td>
                                    </tr>
                                @empty
                                    <tr class="tr-empty"><td colspan="4" class="text-muted">{{ trans('lang.re_wd_none') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('rental._datatable')
<script>$(function () { trDataTable('#re_wallet_lines', { order: [[0, 'desc']] }); trDataTable('#tr_withdrawals', { order: [[0, 'desc']], pageLength: 5, options: { lengthMenu: [5, 10, 25, 50] } }); });</script>
@endsection
