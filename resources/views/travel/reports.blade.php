@extends('layouts.app')
{{-- Spideli Travel: the company's statistics (owner) for a period (default: this month): seats sold per route, tickets per
     channel, money (online sales with Spideli's commission and the company's share, counter sales, fees, refunds) and
     activity (boardings, changes, cancellations). Printable. --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_reports')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <form method="GET" action="{{ route('tr.reports') }}" class="form-inline" style="gap:8px" id="tr_rep_filter">
                <label for="rf_from">{{ trans('lang.trs_from_date') }}</label><input type="date" class="form-control" id="rf_from" name="from" value="{{ $from }}">
                <label for="rf_to">{{ trans('lang.trs_to_date') }}</label><input type="date" class="form-control" id="rf_to" name="to" value="{{ $to }}">
                <button type="submit" class="btn btn-primary">{{ trans('lang.trs_show') }}</button>
                <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.trs_print') }}</button>
            </form>
        </div></div>
        @if ($report)
            @php $m = $report['money']; $a = $report['activity']; @endphp
            <div class="row" id="tr_rep_money">
                <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e8f0fe"><div>{{ trans('lang.trs_online_sales') }}</div><h4>{{ RA::amount($m['online'], $currency) ?: '0' }}</h4>
                    <div class="small">{{ trans('lang.trs_commission') }} {{ RA::amount($m['commission'], $currency) ?: '0' }} · {{ trans('lang.trs_your_share') }} {{ RA::amount($m['share'], $currency) ?: '0' }}</div></div></div>
                <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e6f4ea"><div>{{ trans('lang.trs_counter_sales') }}</div><h4>{{ RA::amount($m['counter'], $currency) ?: '0' }}</h4></div></div>
                <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fef7e0"><div>{{ trans('lang.trs_fees_counter') }}</div><h4>{{ RA::amount($m['fees'], $currency) ?: '0' }}</h4></div></div>
                <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fce8e6"><div>{{ trans('lang.trs_refunded') }}</div><h4>{{ RA::amount($m['refunded'], $currency) ?: '0' }}</h4></div></div>
            </div>
            <div class="row">
                <div class="col-lg-8"><div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.trs_rep_routes') }}</h4></div>
                    <div class="card-body"><div class="table-responsive"><table class="display table table-hover table-striped table-bordered mb-0" id="tr_rep_routes" width="100%">
                        <thead><tr><th>{{ trans('lang.trs_route') }}</th><th class="text-right">{{ trans('lang.trs_departures') }}</th><th class="text-right">{{ trans('lang.trs_seats') }}</th><th class="text-right">{{ trans('lang.trs_seats_sold') }}</th><th class="text-right">{{ trans('lang.trs_fill_rate') }}</th><th class="text-right">{{ trans('lang.trs_departure_cancelled') }}</th></tr></thead>
                        <tbody>
                        @forelse ($report['byRoute'] as $rid => $x)
                            @php $r = $report['routes'][$rid] ?? []; $seats = (int)($x['seats'] ?? 0); @endphp
                            <tr><td>{{ $r ? Travel::place($r['from'] ?? []) . ' → ' . Travel::place($r['to'] ?? []) : ($x['name'] ?? $rid) }}</td><td class="text-right">{{ (int)($x['departures'] ?? 0) }}</td><td class="text-right">{{ $seats }}</td>
                                <td class="text-right">{{ (int)($x['sold'] ?? 0) }}</td><td class="text-right">{{ $seats ? round(($x['sold'] ?? 0) * 100 / $seats, 1) : 0 }} %</td><td class="text-right">{{ (int)($x['cancelled'] ?? 0) }}</td></tr>
                        @empty
                            <tr class="tr-empty"><td colspan="6" class="text-muted">{{ trans('lang.trs_no_departures') }}</td></tr>
                        @endforelse
                        </tbody></table></div></div>
                </div></div>
                <div class="col-lg-4">
                    <div class="card"><div class="card-header"><h4 class="mb-0">{{ trans('lang.trs_rep_channels') }}</h4></div>
                        <div class="card-body"><table class="table table-bordered mb-0" id="tr_rep_channels">
                            <thead><tr><th>{{ trans('lang.trs_channel') }}</th><th class="text-right">{{ trans('lang.trs_tickets') }}</th><th class="text-right">{{ trans('lang.trs_passengers') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th></tr></thead>
                            <tbody>@forelse ($report['byChannel'] as $ch => $x)<tr><td>{{ trans('lang.trs_channel_' . $ch) }}</td><td class="text-right">{{ $x['tickets'] }}</td><td class="text-right">{{ $x['passengers'] }}</td><td class="text-right">{{ RA::amount($x['amount'], $currency) ?: '0' }}</td></tr>@empty<tr><td colspan="4" class="text-muted">{{ trans('lang.trs_no_bookings') }}</td></tr>@endforelse</tbody>
                        </table></div></div>
                    <div class="card"><div class="card-header"><h4 class="mb-0">{{ trans('lang.trs_rep_activity') }}</h4></div>
                        <div class="card-body"><ul class="list-unstyled tr-info-list mb-0" id="tr_rep_activity">
                            @foreach (['tickets' => 'trs_tickets', 'passengers' => 'trs_passengers', 'boarded' => 'trs_booking_boarded', 'moves' => 'trs_rep_moves', 'cancelled' => 'trs_rep_cancelled', 'refunded' => 'trs_booking_refunded'] as $k => $label)
                                <li class="d-flex"><label>{{ trans('lang.' . $label) }}</label><span>{{ $a[$k] }}</span></li>
                            @endforeach
                        </ul></div></div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
@section('scripts')
@include('travel._datatable')
<script>$(function () { trDataTable('#tr_rep_routes', { order: [[3, 'desc']] }); });</script>
@endsection
