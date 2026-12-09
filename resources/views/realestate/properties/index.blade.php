@extends('layouts.app')
{{-- Real Estate (Store panel part 2, user 9 Dec): the properties of an agency or of a property owner, by status. Shared
     by both: $rp = route prefix (re. / reo.), $top = the header view. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; $isOwnerView = $rp === 'reo.'; @endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.re_properties')])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="card">
            <div class="card-header d-flex align-items-center" style="gap:8px;flex-wrap:wrap">
                <div class="re-filter" style="display:flex;gap:6px;flex-wrap:wrap">
                    <a href="{{ route($rp . 'properties') }}" class="btn btn-sm {{ $filter === '' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ trans('lang.re_all') }}</a>
                    @foreach (['draft', 'pending', 'published', 'refused', 'rented', 'sold', 'archived'] as $st)
                        <a href="{{ route($rp . 'properties', ['status' => $st]) }}" class="btn btn-sm {{ $filter === $st ? 'btn-primary' : 'btn-outline-secondary' }}">{{ trans('lang.re_status_' . $st) }}</a>
                    @endforeach
                </div>
                <a href="{{ route($rp . 'properties.create') }}" class="btn btn-primary ml-auto" id="re_add_property"><i class="fa fa-plus"></i> {{ trans('lang.re_add_property') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="re_properties">
                        <thead><tr><th style="width:84px"></th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_price') }}</th><th>{{ trans('lang.re_city') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.re_updated') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $p)
                            @php
                                $ph = is_array($p['photos'] ?? null) && $p['photos'] ? (string)reset($p['photos']) : '';
                                $cur = (string)($p['currency'] ?? '');
                                $st = (string)($p['status'] ?? 'draft');
                                $byAgency = $isOwnerView && ($p['managedBy'] ?? 'owner') === 'agency';
                            @endphp
                            <tr>
                                <td>@if ($ph !== '')<img src="{{ $ph }}" alt="" style="width:72px;height:54px;object-fit:cover;border-radius:6px">@endif</td>
                                <td><strong>{{ $p['title'] ?? '' }}</strong>
                                    <div class="small text-muted">{{ RA::typeName($types[$p['typeId'] ?? ''] ?? null) }} · {{ trans('lang.re_purpose_' . ($p['purpose'] ?? 'rent')) }}</div>
                                    @if ($byAgency)<div class="small"><span class="badge badge-info">{{ trans('lang.reo_managed_by_agency') }}</span></div>@endif</td>
                                <td class="small">
                                    @if (is_array($p['rent'] ?? null))<div>{{ trans('lang.re_rent') }}: {{ RA::amount($p['rent']['amount'] ?? null, $cur) }}</div>@endif
                                    @if (is_array($p['sale'] ?? null))<div>{{ trans('lang.re_sale') }}: {{ !empty($p['sale']['onRequest']) ? trans('lang.re_on_request') : RA::amount($p['sale']['price'] ?? null, $cur) }}</div>@endif
                                </td>
                                <td>{{ $p['city'] ?? '' }}</td>
                                <td><span class="badge {{ RA::badge($st) }}">{{ trans('lang.re_pstatus_' . $st) }}</span>
                                    @if ($st === 'refused' && !empty($p['refusedReason']))<div class="small text-danger">{{ $p['refusedReason'] }}</div>@endif</td>
                                <td class="small">{{ RA::display($p['updatedAt'] ?? null) }}</td>
                                <td><a href="{{ route($rp . 'properties.edit', $id) }}" class="btn btn-sm btn-outline-primary">{{ $byAgency || in_array($st, ['rented', 'sold', 'archived'], true) ? trans('lang.view') : trans('lang.edit') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">{{ trans('lang.re_no_properties') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
