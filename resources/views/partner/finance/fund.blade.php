@extends('layouts.app')
{{-- F11 phase 3: one fund of the finance company. Add a unit price (the holdings are revalued), execute the customers'
     paid subscriptions at the current price (the partner is credited what they paid minus Spideli's commission), execute
     redemptions and settle them (paid from the partner's wallet, user 14 Dec), refuse either with a reason, and send a PDF
     report to a holder. --}}
@section('content')
@php
    use App\Services\PartnerFinance as PF;
    extract(PF::viewHelpers());
    $cur = $f['currency'] ?? '';
    $paid = array_filter($subs, function ($s) { return ($s['status'] ?? '') === 'paid' && empty($s['demo']); });
    $submitted = array_filter($reds, function ($r) { return ($r['status'] ?? '') === 'submitted' && empty($r['demo']); });
    $settling = array_filter($reds, function ($r) { return ($r['status'] ?? '') === 'settling'; });
    $done = array_slice(array_filter($subs + $reds, function ($o) { return !in_array($o['status'] ?? '', ['paid', 'submitted', 'settling'], true); }), 0, 20, true);
    $balance = (int)($balances[$cur] ?? 0);
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => $f['name'] ?? trans('lang.pf_fund')])
    <div class="container-fluid">
        <div class="mb-3"><a href="{{ route('partner.finance.funds') }}" class="btn btn-default"><i class="fa fa-arrow-left"></i> {{ trans('lang.pf_funds') }}</a>
            <a href="{{ route('partner.finance.funds.edit', $f['id']) }}" class="btn btn-outline-primary">{{ trans('lang.pi_edit') }}</a></div>
        <div class="row">
            <div class="col-lg-4">
                <div class="card"><div class="card-body">
                    <h5>{{ $f['name'] ?? '' }} <span class="badge {{ ($f['status'] ?? '') === 'open' ? 'badge-success' : 'badge-secondary' }}">{{ trans('lang.pf_status_' . ($f['status'] ?? 'open')) }}</span></h5>
                    <table class="table table-sm mb-0" id="pf_fund_info">
                        <tr><th>{{ trans('lang.pf_unit_price') }}</th><td><strong>{{ PF::nav($f['navPerUnit'] ?? 0, $cur) }} {{ $cur }}</strong><div class="small text-muted">{{ $piDay($f['navDate'] ?? null) }}</div></td></tr>
                        <tr><th>{{ trans('lang.pf_asset_class') }}</th><td>{{ trans('lang.pf_asset_' . ($f['assetClass'] ?? 'mixed')) }} · {{ trans('lang.pf_risk') }} {{ $f['riskLevel'] ?? '' }}</td></tr>
                        <tr><th>{{ trans('lang.pf_holders') }}</th><td>{{ count($holders) }}</td></tr>
                        @if (isset($f['commission']['subscriptionPercent']))<tr><th>{{ trans('lang.pi_commission') }}</th><td>{{ $f['commission']['subscriptionPercent'] }} %</td></tr>@endif
                        @foreach ((array)($f['documents'] ?? []) as $i => $d)
                            <tr><th>{{ trans('lang.re_document') }}</th><td><a href="{{ route('partner.finance.funds.document', [$f['id'], $i]) }}" target="_blank" rel="noopener">{{ $d['name'] ?? '' }}</a></td></tr>
                        @endforeach
                    </table>
                </div></div>
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pf_add_price') }}</h5>
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'price']) }}" id="pf_price_form">
                        @csrf
                        <div class="row">
                            <div class="col-6 form-group"><label for="pp-date" class="small">{{ trans('lang.date') }}</label><input type="date" id="pp-date" name="date" class="form-control" required value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}"></div>
                            <div class="col-6 form-group"><label for="pp-time" class="small">{{ trans('lang.pf_time') }}</label><input type="time" id="pp-time" name="time" class="form-control" value="{{ old('time', date('H:i')) }}"></div>
                            <div class="col-12 form-group"><label for="pp-nav" class="small">{{ trans('lang.pf_unit_price') }} ({{ $cur }})</label><input type="text" inputmode="decimal" id="pp-nav" name="navPerUnit" class="form-control" required value="{{ old('navPerUnit') }}"></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">{{ trans('lang.pf_add_price') }}</button>
                    </form>
                </div></div>
            </div>
            <div class="col-lg-8">
                <div class="card"><div class="card-body" id="pf_subs">
                    <h5>{{ trans('lang.pf_subscriptions_waiting') }} <span class="badge badge-warning">{{ count($paid) }}</span></h5>
                    <p class="text-muted small">{{ trans('lang.pf_execute_help') }}</p>
                    @if ($paid)
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'execute-subscriptions']) }}" id="pf_exec_subs">@csrf
                        <table class="table table-sm table-bordered">
                            <thead><tr><th></th><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.pi_customer') }}</th><th>{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                            <tbody>@foreach ($paid as $sid => $s)<tr><td><input type="checkbox" name="ids[]" value="{{ $sid }}" aria-label="{{ $sid }}"></td><td>{{ $piDay($s['createdAt'] ?? null) }}</td><td>{{ $names[$s['userId'] ?? ''] ?? '' }}</td><td>{{ $piMoney($s['amount'] ?? 0, $cur) }}</td></tr>@endforeach</tbody>
                        </table>
                        <button type="submit" class="btn btn-success">{{ trans('lang.pf_execute') }}</button>
                    </form>
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'refuse-subscription']) }}" class="form-inline mt-2">@csrf
                        <select name="orderId" class="form-control form-control-sm mr-1" aria-label="{{ trans('lang.pf_subscription') }}">@foreach ($paid as $sid => $s)<option value="{{ $sid }}">{{ $names[$s['userId'] ?? ''] ?? '' }} · {{ $piMoney($s['amount'] ?? 0, $cur) }}</option>@endforeach</select>
                        <input type="text" name="reason" class="form-control form-control-sm mr-1" required maxlength="300" placeholder="{{ trans('lang.pi_reason_customer') }}" aria-label="{{ trans('lang.pi_reason') }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.pf_refuse_refund') }}</button>
                    </form>
                    @endif
                </div></div>
                <div class="card"><div class="card-body" id="pf_reds">
                    <h5>{{ trans('lang.pf_redemptions_waiting') }} <span class="badge badge-warning">{{ count($submitted) }}</span></h5>
                    @if ($submitted)
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'execute-redemptions']) }}">@csrf
                        <table class="table table-sm table-bordered">
                            <thead><tr><th></th><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.pi_customer') }}</th><th>{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                            <tbody>@foreach ($submitted as $rid => $r)<tr><td><input type="checkbox" name="ids[]" value="{{ $rid }}" aria-label="{{ $rid }}"></td><td>{{ $piDay($r['createdAt'] ?? null) }}</td><td>{{ $names[$r['userId'] ?? ''] ?? '' }}</td><td>{{ !empty($r['full']) ? trans('lang.pf_all_units') : $piMoney($r['amount'] ?? 0, $cur) }}</td></tr>@endforeach</tbody>
                        </table>
                        <button type="submit" class="btn btn-success">{{ trans('lang.pf_execute') }}</button>
                    </form>
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'refuse-redemption']) }}" class="form-inline mt-2">@csrf
                        <select name="orderId" class="form-control form-control-sm mr-1" aria-label="{{ trans('lang.pf_redemption') }}">@foreach ($submitted as $rid => $r)<option value="{{ $rid }}">{{ $names[$r['userId'] ?? ''] ?? '' }}</option>@endforeach</select>
                        <input type="text" name="reason" class="form-control form-control-sm mr-1" required maxlength="300" placeholder="{{ trans('lang.pi_reason_customer') }}" aria-label="{{ trans('lang.pi_reason') }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.pi_refuse') }}</button>
                    </form>
                    @endif
                    <h5 class="mt-3">{{ trans('lang.pf_to_settle') }} <span class="badge badge-warning">{{ count($settling) }}</span></h5>
                    <p class="small {{ $settling ? 'text-muted' : 'd-none' }}" id="pf_settle_balance">{{ trans('lang.pf_settle_help', ['balance' => $piMoney($balance, $cur)]) }}</p>
                    @foreach ($settling as $rid => $r)
                        <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'settle']) }}" class="d-flex align-items-center mb-1" onsubmit="return confirm({{ json_encode(trans('lang.pi_pay_confirm')) }})">@csrf
                            <input type="hidden" name="orderId" value="{{ $rid }}">
                            <span class="mr-2">{{ $names[$r['userId'] ?? ''] ?? '' }} · {{ $piMoney($r['netAmount'] ?? 0, $cur) }} · {{ trans('lang.pf_due') }} {{ $piDay($r['expectedSettlementDate'] ?? null) }}</span>
                            <button type="submit" class="btn btn-sm btn-success">{{ trans('lang.pi_pay') }} {{ $piMoney((int)($r['netAmount'] ?? 0), $cur) }}</button>
                        </form>
                    @endforeach
                </div></div>
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pf_send_report') }}</h5>
                    @if ($holders)
                    <form method="POST" action="{{ route('partner.finance.funds.action', [$f['id'], 'report']) }}" id="pf_report_form">@csrf
                        <div class="row">
                            <div class="col-md-4 form-group"><label for="rp-user" class="small">{{ trans('lang.pi_customer') }}</label>
                                <select id="rp-user" name="userId" class="form-control" required>@foreach ($holders as $h)<option value="{{ $h['userId'] ?? '' }}">{{ $names[$h['userId'] ?? ''] ?? '' }} · {{ PF::units($h['units'] ?? 0) }}</option>@endforeach</select></div>
                            <div class="col-md-4 form-group"><label for="rp-title" class="small">{{ trans('lang.pi_doc_title') }}</label><input type="text" id="rp-title" name="title" class="form-control" required maxlength="120"></div>
                            <div class="col-md-4 form-group"><label for="rp-period" class="small">{{ trans('lang.pf_period') }}</label><input type="text" id="rp-period" name="period" class="form-control" required maxlength="40" placeholder="2026-Q4"></div>
                            <div class="col-md-12 form-group"><input type="file" accept="application/pdf,.pdf" class="form-control" id="rp-file" aria-label="{{ trans('lang.pi_pdf_file') }}">
                                <input type="hidden" name="storagePath" value=""><div class="small text-muted" id="rp-state"></div></div>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ trans('lang.pf_send_report') }}</button>
                    </form>
                    @else
                        <p class="text-muted mb-0">{{ trans('lang.pf_no_holders') }}</p>
                    @endif
                </div></div>
                @if ($done)
                <div class="card"><div class="card-body">
                    <h5>{{ trans('lang.pf_history') }}</h5>
                    <table class="table table-sm table-bordered mb-0" id="pf_history"><tbody>
                    @foreach ($done as $oid => $o)
                        <tr><td>{{ $piDay($o['updatedAt'] ?? $o['createdAt'] ?? null) }}</td><td>{{ $names[$o['userId'] ?? ''] ?? '' }}</td><td>{{ isset($o['grossAmount']) || isset($o['full']) ? trans('lang.pf_redemption') : trans('lang.pf_subscription') }}</td>
                            <td>{{ $piMoney($o['netAmount'] ?? $o['amount'] ?? 0, $cur) }}</td><td>{{ $piStatus($o['status'] ?? '') }}</td></tr>
                    @endforeach
                    </tbody></table>
                </div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* The report PDF goes to Firebase Storage under the chosen customer's reports (investment_reports/{uid}/). */
    $('#rp-file').on('change', async function () {
        var f = this.files && this.files[0], uid = $('#rp-user').val(), $st = $('#rp-state');
        $('#pf_report_form input[name=storagePath]').val('');
        if (!f || !uid) { return; }
        if (!/pdf$/i.test(f.type || f.name) || f.size > 20 * 1024 * 1024) { $st.text({!! json_encode(trans('lang.pi_pdf_only')) !!}); return; }
        $st.text({!! json_encode(trans('lang.re_uploading')) !!});
        try {
            var ref = firebase.storage().ref('investment_reports/' + uid + '/' + Date.now() + '-' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'));
            await ref.put(f, { contentType: 'application/pdf' });
            $('#pf_report_form input[name=storagePath]').val(ref.fullPath);
            $st.text({!! json_encode(trans('lang.pi_uploaded')) !!});
        } catch (e) { $st.text({!! json_encode(trans('lang.re_upload_failed')) !!}); }
    });
    $('#rp-user').on('change', function () { $('#rp-file').val(''); $('#pf_report_form input[name=storagePath]').val(''); $('#rp-state').text(''); });
</script>
@endsection
