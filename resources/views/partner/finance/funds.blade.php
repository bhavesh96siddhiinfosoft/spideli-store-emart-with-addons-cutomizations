@extends('layouts.app')
{{-- F11 phase 3: the finance company's investment funds (published without Spideli's approval, client 9 Dec), with the
     orders waiting on each. --}}
@section('content')
@php use App\Services\PartnerFinance as PF; @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pf_funds')])
    <div class="container-fluid">
        <div class="card"><div class="card-header d-flex justify-content-between align-items-center">
            <div><h4 class="mb-1">{{ trans('lang.pf_funds') }}</h4><p class="mb-0 text-muted small">{{ trans('lang.pf_funds_help') }}</p></div>
            <a href="{{ route('partner.finance.funds.create') }}" class="btn btn-primary" id="pf_new_fund"><i class="fa fa-plus"></i> {{ trans('lang.pf_new_fund') }}</a>
        </div><div class="card-body"><div class="table-responsive">
            <table class="table table-bordered mb-0" id="pf_funds">
                <thead><tr><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.pf_asset_class') }}</th><th>{{ trans('lang.pf_unit_price') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.pf_waiting') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($funds as $id => $f)
                    <tr><td>{{ $f['name'] ?? '' }}</td><td>{{ trans('lang.pf_asset_' . ($f['assetClass'] ?? 'mixed')) }}</td>
                        <td>{{ PF::nav($f['navPerUnit'] ?? 0, $f['currency'] ?? '') }} {{ $f['currency'] ?? '' }}</td>
                        <td><span class="badge {{ ($f['status'] ?? '') === 'open' ? 'badge-success' : 'badge-secondary' }}">{{ trans('lang.pf_status_' . ($f['status'] ?? 'open')) }}</span>
                            @if (!empty($f['published']))<span class="badge badge-info">{{ trans('lang.pi_published') }}</span>@endif</td>
                        <td>{{ trans('lang.pf_waiting_counts', ['s' => $waiting[$id]['subs'] ?? 0, 'r' => $waiting[$id]['reds'] ?? 0]) }}</td>
                        <td class="text-nowrap"><a class="btn btn-sm btn-primary" href="{{ route('partner.finance.funds.show', $id) }}">{{ trans('lang.pi_open') }}</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('partner.finance.funds.edit', $id) }}">{{ trans('lang.pi_edit') }}</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ trans('lang.pf_no_funds') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
@endsection
