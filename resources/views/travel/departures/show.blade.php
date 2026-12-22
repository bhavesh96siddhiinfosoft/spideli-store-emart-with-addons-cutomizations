@extends('layouts.app')
{{-- Spideli Travel: one departure and its passenger list (the manifest, by number T16; printable), the seats per class, and for
     the owner: cancel the departure (T15: every ticket still on it is refunded in full; online tickets to the customer's
     wallet, the company's share taken back from its wallet; counter tickets paid back at the counter). --}}
@section('content')
@php
    use App\Services\Travel; use App\Services\RealEstateAgency as RA;
    $st = in_array($dep['status'] ?? '', ['scheduled', 'cancelled', 'departed'], true) ? $dep['status'] : 'scheduled';
    $own = Travel::isOwner($trUser);
    $pax = 0; $online = 0;
    foreach ($manifest as $b) { if (Travel::state($b) === 'booked') { $online += ($b['channel'] ?? '') !== 'counter' ? 1 : 0; } }
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_departure') . ' ' . ($dep['date'] ?? '') . ' ' . ($dep['time'] ?? ''), 'crumbs' => [trans('lang.trs_departures') => route('tr.departures')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-4">
                <div class="card"><div class="card-body">
                    <h4>{{ Travel::place($dep['from'] ?? []) }} → {{ Travel::place($dep['to'] ?? []) }}</h4>
                    <ul class="list-unstyled tr-info-list mb-0" id="tr_dep_info">
                        <li class="d-flex"><label>{{ trans('lang.trs_departure') }}</label><span>{{ $dep['date'] ?? '' }} {{ $dep['time'] ?? '' }} <span class="text-muted small">{{ $dep['zone'] ?? '' }}</span></span></li>
                        <li class="d-flex"><label>{{ trans('lang.trs_duration') }}</label><span>{{ Travel::duration($dep['durationMin'] ?? 0) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.status') }}</label><span><span class="badge {{ Travel::badge($st) }}">{{ trans('lang.trs_departure_' . $st) }}</span></span></li>
                        @foreach ((array)($dep['classes'] ?? []) as $c)
                            <li class="d-flex"><label>{{ $c['name'] ?? '' }}</label><span>{{ (int)(($dep['booked'] ?? [])[$c['key'] ?? ''] ?? 0) }} / {{ (int)($c['seats'] ?? 0) }} · {{ RA::amount($c['price'] ?? 0, $dep['currency'] ?? '') }}</span></li>
                        @endforeach
                        @if ($st === 'cancelled')<li class="d-flex"><label>{{ trans('lang.trs_cancel_reason') }}</label><span>{{ $dep['cancelReason'] ?? '' }}</span></li>@endif
                    </ul>
                    @if ($st === 'scheduled')<a href="{{ route('tr.sell', ['departure' => $dep['id']]) }}" class="btn btn-success btn-block mt-3"><i class="mdi mdi-ticket"></i> {{ trans('lang.trs_sell') }}</a>@endif
                </div></div>
                @if ($own && $st === 'scheduled')
                    <div class="card border-danger" id="tr_cancel_box">
                        <div class="card-header"><h4 class="mb-0 text-danger">{{ trans('lang.trs_cancel_departure') }}</h4></div>
                        <div class="card-body">
                            <p class="small text-muted">{{ trans('lang.trs_cancel_departure_help') }}</p>
                            <form method="POST" action="{{ route('tr.departures.cancel', $dep['id']) }}" onsubmit="return confirm({{ json_encode(trans('lang.trs_cancel_departure_confirm')) }})">
                                @csrf
                                <div class="form-group"><label for="tr_cancel_reason">{{ trans('lang.trs_cancel_reason') }}</label>
                                    <input type="text" class="form-control" id="tr_cancel_reason" name="reason" maxlength="300" required></div>
                                <button type="submit" class="btn btn-danger btn-block">{{ trans('lang.trs_cancel_departure') }}</button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">{{ trans('lang.trs_passenger_list') }}</h4>
                        <span><input type="search" class="form-control form-control-sm d-inline-block" style="width:200px" id="tr_manifest_search" placeholder="{{ trans('lang.trs_search_passenger') }}">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="mdi mdi-printer"></i> {{ trans('lang.trs_print') }}</button></span></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="tr_manifest">
                                <thead><tr><th>{{ trans('lang.trs_number') }}</th><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.phone') }}</th><th>{{ trans('lang.trs_class') }}</th><th>{{ trans('lang.trs_ticket') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                                <tbody>
                                @php $any = false; @endphp
                                @foreach ($manifest as $code => $b)
                                    @php $bs = Travel::state($b); @endphp
                                    @foreach ((array)($b['passengers'] ?? []) as $p)
                                        @php $any = true; @endphp
                                        <tr class="{{ $bs === 'boarded' ? 'table-success' : '' }}"><td><strong>{{ $p['number'] ?? '' }}</strong></td><td>{{ $p['name'] ?? '' }}</td><td>{{ $p['phone'] ?? '' }}</td><td>{{ $p['className'] ?? '' }}</td>
                                            <td><a href="{{ route('tr.bookings.show', $code) }}">{{ $code }}</a> <span class="small text-muted">{{ trans('lang.trs_channel_' . (in_array($b['channel'] ?? '', ['app', 'website', 'counter'], true) ? $b['channel'] : 'app')) }}</span></td>
                                            <td><span class="badge {{ Travel::badge($bs) }}">{{ trans('lang.trs_booking_' . $bs) }}</span></td></tr>
                                    @endforeach
                                @endforeach
                                @if (!$any)<tr><td colspan="6" class="text-muted">{{ trans('lang.trs_no_passengers') }}</td></tr>@endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $('#tr_manifest_search').on('input', function () {
        var q = $(this).val().toLowerCase().replace(/\s+/g, '');
        $('#tr_manifest tbody tr').each(function () { $(this).toggle(!q || $(this).text().toLowerCase().replace(/\s+/g, '').indexOf(q) !== -1); });
    });
</script>
@endsection
