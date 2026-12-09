@extends('layouts.app')
{{-- Real Estate (Store panel part 2, user 9 Dec): the clients' requests an agency or a property owner answers (visit,
     rent, buy, estimate). Shared by both: $rp = route prefix, $top = the header view. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.re_requests_received')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header" style="display:flex;gap:6px;flex-wrap:wrap">
                <a href="{{ route($rp . 'requests') }}" class="btn btn-sm {{ $filter === '' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ trans('lang.re_all') }}</a>
                @foreach (['new', 'in_progress', 'visit_planned', 'done', 'refused', 'cancelled', 'expired'] as $st)
                    <a href="{{ route($rp . 'requests', ['status' => $st]) }}" class="btn btn-sm {{ $filter === $st ? 'btn-primary' : 'btn-outline-secondary' }}">{{ trans('lang.re_rstatus_' . $st) }}</a>
                @endforeach
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="re_requests">
                        <thead><tr><th>{{ trans('lang.re_date') }}</th><th>{{ trans('lang.re_kind') }}</th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.re_client') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $r)
                            @php $st = (string)($r['status'] ?? 'new'); $pp = $props[(string)($r['propertyId'] ?? '')] ?? null; @endphp
                            <tr>
                                <td class="small">{{ RA::display($r['createdAt'] ?? null) }}</td>
                                <td><span class="badge badge-light">{{ trans('lang.re_kind_' . ($r['kind'] ?? 'visit')) }}</span></td>
                                <td>{{ $pp['title'] ?? (($r['kind'] ?? '') === 'estimate' ? trans('lang.re_kind_estimate') : '') }}</td>
                                <td>{{ $names[(string)($r['clientId'] ?? '')] ?? '' }}</td>
                                <td><span class="badge {{ RA::badge($st) }}">{{ trans('lang.re_rstatus_' . $st) }}</span></td>
                                <td><a href="{{ route($rp . 'requests.show', $id) }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.re_open') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.re_no_requests') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
