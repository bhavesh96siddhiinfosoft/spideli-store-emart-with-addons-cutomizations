@extends('layouts.app')
{{-- F11 phase 2: the insurance partner's products (its own; published without Spideli's approval, client 9 Dec). --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pi_products')])
    <div class="container-fluid">
        <div class="card"><div class="card-header d-flex justify-content-between align-items-center">
            <div><h4 class="mb-1">{{ trans('lang.pi_products') }}</h4><p class="mb-0 text-muted small">{{ trans('lang.pi_products_help') }}</p></div>
            <a href="{{ route('partner.insurance.products.create') }}" class="btn btn-primary" id="pi_new_product"><i class="fa fa-plus"></i> {{ trans('lang.pi_new_product') }}</a>
        </div><div class="card-body"><div class="table-responsive">
            <table class="table table-bordered mb-0" id="pi_products">
                <thead><tr><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.pi_category') }}</th><th>{{ trans('lang.pt_currency') }}</th><th>{{ trans('lang.pi_base_premium') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($products as $id => $p)
                    <tr><td>{{ $p['name'] ?? '' }}</td><td>{{ trans('lang.pi_cat_' . ($p['category'] ?? 'health')) }}</td><td>{{ $p['currency'] ?? '' }}</td>
                        <td>{{ $piMoney($p['rating']['basePremium'] ?? 0, $p['currency'] ?? '') }}</td>
                        <td><span class="badge {{ ($p['status'] ?? '') === 'open' ? 'badge-success' : 'badge-secondary' }}">{{ trans('lang.pi_product_' . (($p['status'] ?? '') === 'open' ? 'open' : 'closed')) }}</span>
                            @if (!empty($p['published']))<span class="badge badge-info">{{ trans('lang.pi_published') }}</span>@endif</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('partner.insurance.products.edit', $id) }}">{{ trans('lang.pi_edit') }}</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ trans('lang.pi_no_products') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
@endsection
