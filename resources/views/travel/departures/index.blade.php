@extends('layouts.app')
{{-- Spideli Travel: the company's departures (owner and operators) for a period (default: today and the next 6 days), with the
     seats sold / left per class and the status; each opens its passenger list. --}}
@section('content')
@php use App\Services\Travel; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_departures')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <form method="GET" action="{{ route('tr.departures') }}" class="form-inline" id="tr_dep_filter" style="gap:8px">
                <label for="df_from">{{ trans('lang.trs_from_date') }}</label><input type="date" class="form-control" id="df_from" name="from" value="{{ $from }}">
                <label for="df_to">{{ trans('lang.trs_to_date') }}</label><input type="date" class="form-control" id="df_to" name="to" value="{{ $to }}">
                <select name="route" class="form-control" aria-label="{{ trans('lang.trs_route') }}" style="max-width:320px">
                    <option value="">{{ trans('lang.trs_route') }}: {{ trans('lang.all') }}</option>
                    @foreach ($routes as $rid => $rt)<option value="{{ $rid }}" {{ $route === $rid ? 'selected' : '' }}>{{ ($rt['from']['city'] ?? '') }} → {{ ($rt['to']['city'] ?? '') }}</option>@endforeach
                </select>
                <select name="status" class="form-control" aria-label="{{ trans('lang.status') }}">
                    <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                    @foreach (['scheduled', 'cancelled', 'departed'] as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.trs_departure_' . $s) }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary">{{ trans('lang.trs_show') }}</button>
                <span class="text-muted small">{{ trans('lang.trs_times_zone', ['zone' => $zone]) }}</span>
            </form>
        </div></div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="display table table-hover table-striped table-bordered mb-0" id="tr_departures" width="100%">
                        <thead><tr><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_route') }}</th><th>{{ trans('lang.trs_seats_sold_left') }}</th><th>{{ trans('lang.status') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $d)
                            @php $st = in_array($d['status'] ?? '', ['scheduled', 'cancelled', 'departed'], true) ? $d['status'] : 'scheduled'; @endphp
                            <tr>
                                <td>{{ $d['date'] ?? '' }} <strong>{{ $d['time'] ?? '' }}</strong></td>
                                <td class="tr-route-cell"><div class="tr-end"><i class="mdi mdi-map-marker text-success"></i><div><strong>{{ $d['from']['city'] ?? '' }}</strong>@if (!empty($d['from']['place']))<small>{{ $d['from']['place'] }}</small>@endif</div></div>
                                    <div class="tr-end"><i class="mdi mdi-map-marker text-danger"></i><div><strong>{{ $d['to']['city'] ?? '' }}</strong>@if (!empty($d['to']['place']))<small>{{ $d['to']['place'] }}</small>@endif</div></div></td>
                                <td class="tr-seats">@foreach ((array)($d['classes'] ?? []) as $c)<span>{{ $c['name'] ?? '' }}: {{ (int)(($d['booked'] ?? [])[$c['key'] ?? ''] ?? 0) }} / {{ Travel::classOf($d, $c['key'] ?? '')[1] }}</span>@endforeach</td>
                                <td><span class="badge {{ Travel::badge($st) }}">{{ trans('lang.trs_departure_' . $st) }}</span></td>
                                <td><span class="action-btn"><a href="{{ route('tr.departures.show', $id) }}" data-toggle="tooltip" title="{{ trans('lang.trs_passenger_list') }}"><i class="mdi mdi-account-multiple"></i></a>
                                    @if ($st === 'scheduled')<a href="{{ route('tr.sell', ['departure' => $id]) }}" data-toggle="tooltip" title="{{ trans('lang.trs_sell') }}"><i class="mdi mdi-ticket"></i></a>@endif</span></td>
                            </tr>
                        @empty
                            <tr class="tr-empty"><td colspan="5" class="text-muted">{{ trans('lang.trs_no_departures') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('travel._datatable')
<script>$(function () { trDataTable('#tr_departures', { order: [[0, 'asc']], pageLength: 25 }); });</script>
@endsection
