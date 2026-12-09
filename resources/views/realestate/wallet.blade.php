@extends('layouts.app')
{{-- Real Estate agency: its wallet (owner only; the paid estimate, user 9 Dec). The agency's share of each answered estimate
     is added here (the agency owner's Spideli wallet). Withdrawals come in a later step. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_wallet')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="re-stat" style="background:#e6f4ea"><div>{{ trans('lang.re_wallet_balance') }}</div><h4 id="re_wallet_balance">{{ RA::amount($balance, $currency) ?: '0' }}</h4></div>
                <p class="small text-muted mt-2 mb-0">{{ trans('lang.re_wallet_help') }}</p>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_wallet_lines') }}</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="re_wallet_lines">
                                <thead><tr><th>{{ trans('lang.re_date') }}</th><th>{{ trans('lang.re_wallet_what') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                                <tbody>
                                @forelse ($lines as $id => $l)
                                    @php $in = ($l['isTopUp'] ?? false) === true; $oid = (string)($l['order_id'] ?? ''); @endphp
                                    <tr>
                                        <td class="small">{{ RA::display($l['date'] ?? null) }}</td>
                                        <td>{{ ($l['note'] ?? '') === 'Real Estate estimate payment' ? trans('lang.re_wallet_estimate_line') : (string)($l['note'] ?? '') }}
                                            @if (preg_match('/^rer_[0-9]+_[a-z0-9]{10}$/', $oid))<a href="{{ route('re.requests.show', $oid) }}" class="small ml-1">{{ trans('lang.re_open') }}</a>@endif</td>
                                        <td class="text-right {{ $in ? 'text-success' : 'text-danger' }}">{{ $in ? '+' : '-' }} {{ RA::amount($l['amount'] ?? 0, $currency) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">{{ trans('lang.re_wallet_empty') }}</td></tr>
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
