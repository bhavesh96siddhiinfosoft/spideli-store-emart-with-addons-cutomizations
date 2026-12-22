@extends('layouts.app')
{{-- Spideli Travel: one ticket (its code is its QR code): the departure, passengers and numbers, the money, its validity (T10)
     and its changes. A counter ticket can be cancelled (T10: no refund, it stays to rebook until the end of its validity) or
     moved to another departure of the route (T12: fee and price difference paid at the counter, T17). Online tickets are
     changed by their customer on spideli.com or in the app. --}}
@section('content')
@php
    use App\Services\Travel; use App\Services\RealEstateAgency as RA;
    $bs = Travel::state($b);
    $ch = in_array($b['channel'] ?? '', ['app', 'website', 'counter'], true) ? $b['channel'] : 'app';
    $cur = (string)($b['currency'] ?? '');
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_ticket') . ' ' . $b['id'], 'crumbs' => [trans('lang.trs_bookings') => route('tr.bookings')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <h3 class="mb-2" id="tr_code">{{ $b['id'] }}</h3>
                        <span class="badge {{ Travel::badge($bs) }} px-3 py-2" id="tr_state">{{ trans('lang.trs_booking_' . $bs) }}</span>
                    </div>
                    @if ($missed)<div class="alert alert-warning small" id="tr_missed">{{ trans('lang.trs_missed') }}</div>@endif
                    <ul class="list-unstyled tr-info-list mb-0">
                        <li class="d-flex"><label>{{ trans('lang.trs_route') }}</label><span>{{ Travel::place($b['from'] ?? []) }} → {{ Travel::place($b['to'] ?? []) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_departure') }}</label><span><a href="{{ route('tr.departures.show', $b['departureId']) }}">{{ $b['departureDate'] ?? '' }} {{ $b['departureTime'] ?? '' }}</a></span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_class') }}</label><span>{{ $b['className'] ?? '' }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_channel') }}</label><span>{{ trans('lang.trs_channel_' . $ch) }}{{ !empty($b['soldByName']) ? ' · ' . $b['soldByName'] : '' }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_booked_on') }}</label><span>{{ RA::display($b['createdAt'] ?? null) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_valid_until') }}</label><span class="{{ $valid ? '' : 'text-danger' }}">{{ RA::display($b['validUntil'] ?? null) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.re_wallet_amount') }}</label><span>{{ RA::amount($b['amount'] ?? 0, $cur) }}{{ $ch === 'counter' ? ' · ' . trans('lang.trs_paid_at_counter') : '' }}</span></li>
                        @if ($bs === 'boarded')<li class="d-flex"><label>{{ trans('lang.trs_boarded_at') }}</label><span>{{ RA::display($b['boardedAt'] ?? null) }} · {{ $b['boardedBy'] ?? '' }}</span></li>@endif
                        @if ($bs === 'refunded')<li class="d-flex"><label>{{ trans('lang.trs_refunded') }}</label><span>{{ RA::amount($b['refunded'] ?? 0, $cur) }} · {{ ($b['refundTo'] ?? '') === 'counter' ? trans('lang.trs_refund_counter') : trans('lang.trs_refund_wallet') }}</span></li>@endif
                    </ul>
                    @if ($ch === 'counter' && in_array($bs, ['booked', 'open'], true) && $valid)
                        <div class="mt-3 d-flex" style="gap:8px" id="tr_ticket_actions">
                            <a href="{{ route('tr.bookings.move', $b['id']) }}" class="btn btn-primary">{{ $bs === 'open' || $missed ? trans('lang.trs_rebook') : trans('lang.trs_reschedule') }}</a>
                            @if ($bs === 'booked' && !$missed)
                                <form method="POST" action="{{ route('tr.bookings.cancel', $b['id']) }}" onsubmit="return confirm({{ json_encode(trans('lang.trs_cancel_ticket_confirm')) }})">@csrf
                                    <button type="submit" class="btn btn-outline-danger">{{ trans('lang.trs_cancel_ticket') }}</button></form>
                            @endif
                        </div>
                    @elseif ($ch !== 'counter' && in_array($bs, ['booked', 'open'], true))
                        <p class="small text-muted mt-3 mb-0">{{ trans('lang.trs_online_changes') }}</p>
                    @endif
                    @if ($bs === 'booked' && !$missed)<a href="{{ route('tr.boarding', ['code' => $b['id']]) }}" class="btn btn-success btn-block mt-2"><i class="mdi mdi-qrcode-scan"></i> {{ trans('lang.trs_boarding') }}</a>@endif
                </div></div>
            </div>
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">{{ trans('lang.trs_passengers') }}</h4>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.trs_print') }}</button></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0" id="tr_passengers">
                            <thead><tr><th>{{ trans('lang.trs_number') }}</th><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.phone') }}</th><th>{{ trans('lang.trs_class') }}</th></tr></thead>
                            <tbody>@foreach ((array)($b['passengers'] ?? []) as $p)<tr><td><strong>{{ $p['number'] ?? '' }}</strong></td><td>{{ $p['name'] ?? '' }}</td><td>{{ $p['phone'] ?? '' }}</td><td>{{ $p['className'] ?? '' }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.trs_changes') }}</h4></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0" id="tr_history">
                            <thead><tr><th>{{ trans('lang.re_date') }}</th><th>{{ trans('lang.trs_change') }}</th><th class="text-right">{{ trans('lang.trs_fee') }}</th><th class="text-right">{{ trans('lang.trs_difference') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($b['history'] ?? []) as $h)
                                <tr><td class="small">{{ RA::display($h['at'] ?? null) }}<div class="text-muted">{{ $h['by'] ?? '' }}</div></td>
                                    <td>{{ trans('lang.trs_move_' . (in_array($h['kind'] ?? '', ['cancel', 'rebook', 'reschedule'], true) ? $h['kind'] : 'reschedule')) }}{{ !empty($h['toLabel']) ? ' → ' . $h['toLabel'] : '' }}</td>
                                    <td class="text-right">{{ isset($h['fee']) ? RA::amount($h['fee'], $cur) : '' }}</td><td class="text-right">{{ isset($h['diff']) ? RA::amount($h['diff'], $cur) : '' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.trs_no_changes') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
