@extends('layouts.app')
{{-- Spideli Travel: the company's routes (owner; T4 direct only): classes with price and seats (T16), repeating times (T5).
     Departures are made from them for the days ahead (the region's setting) once the company is approved. --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_routes')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div><h4 class="mb-1">{{ trans('lang.trs_routes') }}</h4><p class="mb-0 text-muted">{{ trans('lang.trs_routes_help') }}</p></div>
                <a href="{{ route('tr.routes.create') }}" class="btn btn-primary" id="tr_route_add"><i class="mdi mdi-plus"></i> {{ trans('lang.trs_route_add') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="tr_routes">
                        <thead><tr><th>{{ trans('lang.trs_route') }}</th><th>{{ trans('lang.trs_classes') }}</th><th>{{ trans('lang.trs_times') }}</th><th>{{ trans('lang.trs_duration') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($routes as $id => $r)
                            <tr>
                                <td>{{ Travel::place($r['from'] ?? []) }} → {{ Travel::place($r['to'] ?? []) }}</td>
                                <td>@foreach ((array)($r['classes'] ?? []) as $c)<div>{{ $c['name'] ?? '' }}: {{ RA::amount($c['price'] ?? 0, $r['currency'] ?? $currency) }} · {{ trans('lang.trs_n_seats', ['n' => (int)($c['seats'] ?? 0)]) }}</div>@endforeach</td>
                                <td>@foreach ((array)($r['times'] ?? []) as $t)<div>{{ $t['time'] ?? '' }} <span class="text-muted small">{{ empty($t['days']) ? trans('lang.trs_every_day') : implode(', ', array_map(function ($d) { return trans('lang.trs_day_' . $d); }, (array)$t['days'])) }}</span></div>@endforeach</td>
                                <td>{{ Travel::duration($r['durationMin'] ?? 0) }}</td>
                                <td><span class="badge {{ ($r['active'] ?? false) ? 'badge-success' : 'badge-secondary' }}">{{ ($r['active'] ?? false) ? trans('lang.trs_route_on') : trans('lang.trs_route_off') }}</span></td>
                                <td><a href="{{ route('tr.routes.edit', $id) }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.edit') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ trans('lang.trs_no_routes_yet') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
