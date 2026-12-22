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
                    <table class="table table-bordered mb-0" id="tr_departures">
                        <thead><tr><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_route') }}</th><th>{{ trans('lang.trs_seats_sold_left') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $d)
                            @php $st = in_array($d['status'] ?? '', ['scheduled', 'cancelled', 'departed'], true) ? $d['status'] : 'scheduled'; @endphp
                            <tr>
                                <td>{{ $d['date'] ?? '' }} <strong>{{ $d['time'] ?? '' }}</strong></td>
                                <td>{{ Travel::place($d['from'] ?? []) }} → {{ Travel::place($d['to'] ?? []) }}</td>
                                <td class="tr-seats">@foreach ((array)($d['classes'] ?? []) as $c)<span>{{ $c['name'] ?? '' }}: {{ (int)(($d['booked'] ?? [])[$c['key'] ?? ''] ?? 0) }} / {{ Travel::classOf($d, $c['key'] ?? '')[1] }}</span>@endforeach</td>
                                <td><span class="badge {{ Travel::badge($st) }}">{{ trans('lang.trs_departure_' . $st) }}</span></td>
                                <td style="white-space:nowrap"><a href="{{ route('tr.departures.show', $id) }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.trs_passenger_list') }}</a>
                                    @if ($st === 'scheduled')<a href="{{ route('tr.sell', ['departure' => $id]) }}" class="btn btn-sm btn-outline-success">{{ trans('lang.trs_sell') }}</a>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">{{ trans('lang.trs_no_departures') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
