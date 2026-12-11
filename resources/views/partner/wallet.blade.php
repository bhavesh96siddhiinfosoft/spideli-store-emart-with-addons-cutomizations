@extends('layouts.app')
{{-- F11 Partner Panel: the company's money (client, 9 Dec: paid into its wallet after each sale, withdrawn by mobile money,
     bank or other methods). The balances are its Finance ledger accounts (one per currency, credited by its sales from phase
     2). A withdrawal request leaves the money where it is: the admin pays it outside Spideli and marks it paid, which takes it
     out of the account, or rejects it. --}}
@section('content')
@php
    use App\Services\Partner;
    $approved = Partner::approved($ptPartner);
    $sv = function ($m, $k) use ($saved) { return old($m . '_' . $k, (string)($saved[$m === 'mm' ? 'mobile_money' : ($m === 'bank' ? 'bank' : 'other')][['operator' => 'operator', 'number' => 'number', 'holder' => 'holderName', 'name' => 'bankName', 'branch' => 'branchName', 'account' => 'accountNumber', 'other' => 'otherDetails', 'details' => 'details'][$k]] ?? '')); };
    $wdBadges = ['pending' => 'badge-warning', 'paid' => 'badge-success', 'rejected' => 'badge-danger'];
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.re_wallet')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-4">
                <div class="pt-stat mb-3" style="background:#e6f4ea"><div>{{ trans('lang.pt_balance') }}</div>
                    <h4 id="pt_wallet_balance">@forelse ($balances as $cur => $minor){{ Partner::format($minor, $cur) }}@if (!$loop->last)<br>@endif @empty 0 @endforelse</h4></div>
                <p class="small text-muted">{{ trans('lang.pt_wallet_help') }}</p>
                <div class="card" id="pt_withdraw_box">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_wd_title') }}</h4></div>
                    <div class="card-body">
                        @if (!$approved)
                            <p class="text-muted small mb-0" id="pt_wd_not_approved">{{ trans('lang.pt_not_approved_action') }}</p>
                        @elseif (!$balances)
                            <p class="text-muted small mb-0" id="pt_wd_nothing">{{ trans('lang.pt_wd_nothing') }}</p>
                        @elseif (!$accounts)
                            <p class="text-muted small mb-0" id="pt_wd_no_method">{{ trans('lang.pt_wd_no_method') }}</p>
                        @else
                            <form method="POST" action="{{ route('partner.wallet.withdraw') }}" id="pt_withdraw_form">
                                @csrf
                                <div class="form-group"><label for="wd_currency">{{ trans('lang.pt_currency') }}</label>
                                    <select class="form-control" id="wd_currency" name="currency">
                                        @foreach ($balances as $cur => $minor)<option value="{{ $cur }}" {{ old('currency') === $cur ? 'selected' : '' }}>{{ $cur }}</option>@endforeach
                                    </select></div>
                                <div class="form-group"><label for="wd_amount">{{ trans('lang.re_wallet_amount') }}</label>
                                    <input type="text" inputmode="decimal" class="form-control" id="wd_amount" name="amount" required value="{{ old('amount') }}"></div>
                                <div class="form-group"><label for="wd_method">{{ trans('lang.re_wd_pay_to') }}</label>
                                    <select class="form-control" id="wd_method" name="method" required>
                                        @foreach ($accounts as $m => $acc)<option value="{{ $m }}" {{ old('method') === $m ? 'selected' : '' }}>{{ trans('lang.pt_payout_' . $m) }}: {{ \Illuminate\Support\Str::limit(str_replace("\n", ', ', Partner::payoutText($m, $acc)), 50) }}</option>@endforeach
                                    </select></div>
                                <div class="form-group"><label for="wd_note">{{ trans('lang.re_wd_note') }}</label>
                                    <input type="text" class="form-control" id="wd_note" name="note" maxlength="500" value="{{ old('note') }}"></div>
                                <button type="submit" class="btn btn-primary btn-block" onclick="return confirm({{ json_encode(trans('lang.pt_wd_confirm')) }})">{{ trans('lang.re_wd_send') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header"><h4 class="mb-1">{{ trans('lang.pt_payout_accounts') }}</h4><p class="mb-0 text-muted small">{{ trans('lang.pt_payout_help') }}</p></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('partner.wallet.payout') }}" id="pt_payout_form">
                            @csrf
                            <h6>{{ trans('lang.pt_payout_mobile_money') }}</h6>
                            <div class="row">
                                <div class="col-md-4 form-group"><label for="mm_operator" class="small">{{ trans('lang.pt_mm_operator') }}</label><input type="text" class="form-control" id="mm_operator" name="mm_operator" maxlength="60" value="{{ $sv('mm', 'operator') }}" placeholder="MTN, Orange Money, Airtel..."></div>
                                <div class="col-md-4 form-group"><label for="mm_number" class="small">{{ trans('lang.pt_mm_number') }}</label><input type="text" class="form-control" id="mm_number" name="mm_number" maxlength="30" value="{{ $sv('mm', 'number') }}"></div>
                                <div class="col-md-4 form-group"><label for="mm_holder" class="small">{{ trans('lang.pt_holder_name') }}</label><input type="text" class="form-control" id="mm_holder" name="mm_holder" maxlength="120" value="{{ $sv('mm', 'holder') }}"></div>
                            </div>
                            <h6 class="mt-2">{{ trans('lang.pt_payout_bank') }}</h6>
                            <div class="row">
                                <div class="col-md-4 form-group"><label for="bank_holder" class="small">{{ trans('lang.pt_holder_name') }}</label><input type="text" class="form-control" id="bank_holder" name="bank_holder" maxlength="120" value="{{ $sv('bank', 'holder') }}"></div>
                                <div class="col-md-4 form-group"><label for="bank_name" class="small">{{ trans('lang.pt_bank_name') }}</label><input type="text" class="form-control" id="bank_name" name="bank_name" maxlength="120" value="{{ $sv('bank', 'name') }}"></div>
                                <div class="col-md-4 form-group"><label for="bank_branch" class="small">{{ trans('lang.pt_bank_branch') }}</label><input type="text" class="form-control" id="bank_branch" name="bank_branch" maxlength="120" value="{{ $sv('bank', 'branch') }}"></div>
                                <div class="col-md-6 form-group"><label for="bank_account" class="small">{{ trans('lang.pt_bank_account') }}</label><input type="text" class="form-control" id="bank_account" name="bank_account" maxlength="60" value="{{ $sv('bank', 'account') }}"></div>
                                <div class="col-md-6 form-group"><label for="bank_other" class="small">{{ trans('lang.pt_bank_other') }}</label><input type="text" class="form-control" id="bank_other" name="bank_other" maxlength="300" value="{{ $sv('bank', 'other') }}"></div>
                            </div>
                            <h6 class="mt-2">{{ trans('lang.pt_payout_other') }}</h6>
                            <div class="form-group"><textarea class="form-control" id="other_details" name="other_details" rows="2" maxlength="500" placeholder="{{ trans('lang.pt_other_placeholder') }}" aria-label="{{ trans('lang.pt_payout_other') }}">{{ $sv('other', 'details') }}</textarea></div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.pt_withdrawals') }}</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="pt_withdrawals">
                                <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.re_wallet_amount') }}</th><th>{{ trans('lang.re_wd_pay_to') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.pt_wd_answer') }}</th></tr></thead>
                                <tbody>
                                @forelse ($withdrawals as $w)
                                    <tr><td>{{ \App\Services\RealEstateAgency::display($w['createdAt'] ?? null) }}</td>
                                        <td>{{ Partner::format((int)($w['amountMinor'] ?? 0), (string)($w['currency'] ?? '')) }}</td>
                                        <td>{{ $w['methodLabel'] ?? '' }}</td>
                                        <td><span class="badge {{ $wdBadges[$w['status'] ?? ''] ?? 'badge-secondary' }}">{{ trans('lang.pt_wd_' . (in_array($w['status'] ?? '', ['pending', 'paid', 'rejected'], true) ? $w['status'] : 'pending')) }}</span></td>
                                        <td>{{ ($w['status'] ?? '') === 'paid' ? ($w['paymentReference'] ?? '') : ($w['adminNote'] ?? '') }}</td></tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">{{ trans('lang.pt_no_withdrawals') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {{-- F11 phase 2: the wallet's movements, from the Finance ledger --}}
                @foreach ($movements as $cur => $rows)
                <div class="card mt-3">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.pi_movements') }} · {{ $cur }}</h4></div>
                    <div class="card-body"><div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0 pi-movements">
                            <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.pi_movement') }}</th><th>{{ trans('lang.pi_description') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                            <tbody>
                            @forelse ($rows as $m)
                                @php $mk = 'lang.pi_mv_' . $m['type']; $ml = trans($mk); @endphp
                                <tr><td>{{ \App\Services\RealEstateAgency::display($m['at']) }}</td><td>{{ $ml === $mk ? $m['type'] : $ml }}<div class="small text-muted">{{ $m['reference'] }}</div></td>
                                    <td class="small">{{ $m['description'] }}</td>
                                    <td class="text-right {{ $m['delta'] < 0 ? 'text-danger' : 'text-success' }}">{{ $m['delta'] < 0 ? '-' : '+' }}{{ Partner::format(abs($m['delta']), $cur) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">—</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div></div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
