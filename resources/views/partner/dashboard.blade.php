@extends('layouts.app')
{{-- F11 Partner Panel: the company's dashboard (its kind, its approval, its documents, its balances). --}}
@section('content')
@php use App\Services\Partner; $ptIsOwner = Partner::isOwner($ptUser); @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.dashboard')])
    <div class="container-fluid">
        <div class="card mb-3"><div class="card-body">
            <h4 class="mb-1" id="pt_name">{{ $ptPartner['name'] ?? '' }}</h4>
            <div class="text-muted">{{ trans('lang.pt_type_' . Partner::type($ptPartner)) }}</div>
            <p class="mt-3 mb-0 small text-muted">{{ trans($work ? 'lang.pi_dashboard_help' : ($fwork ? 'lang.pf_dashboard_help' : 'lang.pt_dashboard_help')) }}</p>
        </div></div>
        <div class="row">
            <div class="col-md-4 mb-3"><div class="pt-stat" style="background:#eef3ff">
                <div>{{ trans('lang.re_documents') }}</div>
                <h4 id="pt_docs_state">{{ count(array_filter($docs['rows'], function ($d) { return $d['status'] === 'approved'; })) }} / {{ count($docs['rows']) }}</h4>
                <div class="small">{{ trans('lang.pt_docs_approved') }}</div>
                @if ($ptIsOwner && !$docs['complete'])<a href="{{ route('partner.documents') }}" class="small">{{ trans('lang.pt_send_documents') }}</a>@endif
            </div></div>
            <div class="col-md-4 mb-3"><div class="pt-stat" style="background:#e6f4ea">
                <div>{{ trans('lang.pt_balance') }}</div>
                <h4 id="pt_balance">@forelse ($balances as $cur => $minor){{ Partner::format($minor, $cur) }}@if (!$loop->last)<br>@endif @empty 0 @endforelse</h4>
                @if ($ptIsOwner)<a href="{{ route('partner.wallet') }}" class="small">{{ trans('lang.re_wallet') }}</a>@endif
            </div></div>
            <div class="col-md-4 mb-3"><div class="pt-stat" style="background:#fff4e5">
                <div>{{ trans('lang.pt_staff') }}</div>
                <h4>{{ $staffCount }}</h4>
                <div class="small">{{ trans('lang.pt_pending_withdrawals', ['n' => $pending]) }}</div>
            </div></div>
        </div>
        @if ($fwork)
        {{-- F11 phase 3: a finance company's work waiting --}}
        <div class="row" id="pf_work">
            @foreach (['funds' => trans('lang.pf_funds'), 'subscriptions' => trans('lang.pf_work_subscriptions'), 'redemptions' => trans('lang.pf_work_redemptions')] as $k => $label)
                <div class="col-md-4 mb-3"><a href="{{ route('partner.finance.funds') }}" class="d-block pt-stat" style="background:#f4f6f9;color:inherit">
                    <div>{{ $label }}</div><h4>{{ $fwork[$k] }}</h4></a></div>
            @endforeach
        </div>
        @endif
        @if ($work)
        {{-- F11 phase 2: an insurance company's work waiting --}}
        <div class="row" id="pi_work">
            @foreach (['products' => 'partner.insurance.products', 'quotes' => 'partner.insurance.quotes', 'policies' => 'partner.insurance.policies', 'claims' => 'partner.insurance.claims'] as $k => $route)
                <div class="col-md-3 mb-3"><a href="{{ route($route) }}" class="d-block pt-stat" style="background:#f4f6f9;color:inherit">
                    <div>{{ trans('lang.pi_work_' . $k) }}</div><h4>{{ $work[$k] }}</h4></a></div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
