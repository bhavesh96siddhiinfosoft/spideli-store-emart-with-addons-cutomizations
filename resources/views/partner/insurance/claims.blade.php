@extends('layouts.app')
{{-- F11 phase 2: the claims on the partner's policies (to decide first). --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pi_claims')])
    <div class="container-fluid">
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item"><a class="nav-link {{ $tab === 'open' ? 'active' : '' }}" href="{{ route('partner.insurance.claims') }}">{{ trans('lang.pi_to_decide') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('partner.insurance.claims', ['tab' => 'all']) }}">{{ trans('lang.pi_all') }}</a></li>
        </ul>
        <div class="card"><div class="card-body"><div class="table-responsive">
            <table class="table table-bordered mb-0" id="pi_claims">
                <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.pi_customer') }}</th><th>{{ trans('lang.pi_product') }}</th><th>{{ trans('lang.pi_amount_claimed') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $id => $q)
                    <tr><td>{{ $piDay($q['createdAt'] ?? null) }}</td><td>{{ $names[$q['userId'] ?? ''] ?? '' }}</td><td>{{ $q['productName'] ?? '' }}</td>
                        <td>{{ $piMoney($q['amountClaimed'] ?? 0, $q['currency'] ?? '') }}</td>
                        <td><span class="badge {{ $piBadge($q['status'] ?? '') }}">{{ $piStatus($q['status'] ?? '') }}</span></td>
                        <td><a class="btn btn-sm btn-primary" href="{{ route('partner.insurance.claims.show', $id) }}">{{ trans('lang.pi_open') }}</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ trans('lang.pi_no_claims') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
@endsection
