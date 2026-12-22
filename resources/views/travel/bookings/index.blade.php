@extends('layouts.app')
{{-- Spideli Travel: the company's tickets (owner and operators): website, app and counter; search by code, name or phone. --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_bookings')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <form method="GET" action="{{ route('tr.bookings') }}" class="form-inline" id="tr_bk_filter" style="gap:8px">
                <input type="search" class="form-control" name="q" value="{{ $f['q'] }}" placeholder="{{ trans('lang.trs_search_booking') }}" style="min-width:260px">
                <select name="status" class="form-control" aria-label="{{ trans('lang.status') }}">
                    <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                    @foreach (Travel::BOOKING_STATUSES as $s)<option value="{{ $s }}" {{ $f['status'] === $s ? 'selected' : '' }}>{{ trans('lang.trs_booking_' . $s) }}</option>@endforeach
                </select>
                <select name="channel" class="form-control" aria-label="{{ trans('lang.trs_channel') }}">
                    <option value="">{{ trans('lang.trs_channel') }}: {{ trans('lang.all') }}</option>
                    @foreach (['website', 'app', 'counter'] as $s)<option value="{{ $s }}" {{ $f['channel'] === $s ? 'selected' : '' }}>{{ trans('lang.trs_channel_' . $s) }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary">{{ trans('lang.trs_show') }}</button>
            </form>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="table-responsive">
                <table class="display table table-hover table-striped table-bordered mb-0" id="tr_bookings" width="100%">
                    <thead><tr><th>{{ trans('lang.trs_ticket') }}</th><th>{{ trans('lang.trs_passengers') }}</th><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_channel') }}</th><th class="text-right">{{ trans('lang.re_wallet_amount') }}</th><th>{{ trans('lang.status') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $code => $b)
                        @php $bs = Travel::state($b); $ch = in_array($b['channel'] ?? '', ['app', 'website', 'counter'], true) ? $b['channel'] : 'app'; @endphp
                        <tr>
                            <td data-order="{{ RA::ts($b['createdAt'] ?? null) }}"><a href="{{ route('tr.bookings.show', $code) }}"><strong>{{ $code }}</strong></a><div class="small text-muted">{{ RA::display($b['createdAt'] ?? null) }}</div></td>
                            <td>@foreach ((array)($b['passengers'] ?? []) as $p)<div>{{ $p['number'] ?? '' }}. {{ $p['name'] ?? '' }}</div>@endforeach</td>
                            <td>{{ $b['departureDate'] ?? '' }} {{ $b['departureTime'] ?? '' }}<div class="small text-muted">{{ Travel::place($b['from'] ?? []) }} → {{ Travel::place($b['to'] ?? []) }}</div></td>
                            <td>{{ trans('lang.trs_channel_' . $ch) }}</td>
                            <td class="text-right" data-order="{{ (float)($b['amount'] ?? 0) }}">{{ RA::amount($b['amount'] ?? 0, $b['currency'] ?? '') }}</td>
                            <td><span class="badge {{ Travel::badge($bs) }}">{{ trans('lang.trs_booking_' . $bs) }}</span></td>
                            <td><span class="action-btn"><a href="{{ route('tr.bookings.show', $code) }}" data-toggle="tooltip" title="{{ trans('lang.trs_view_ticket') }}"><i class="mdi mdi-eye"></i></a></span></td>
                        </tr>
                    @empty
                        <tr class="tr-empty"><td colspan="7" class="text-muted">{{ trans('lang.trs_no_bookings') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
@include('travel._datatable')
<script>$(function () { trDataTable('#tr_bookings', { order: [[0, 'desc']], pageLength: 25 }); });</script>
@endsection
