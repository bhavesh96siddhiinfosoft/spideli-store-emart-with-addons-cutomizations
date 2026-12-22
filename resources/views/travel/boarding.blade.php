@extends('layouts.app')
{{-- Spideli Travel: boarding (T11). The operator types the ticket code, or scans its QR code (a scanner types it like a keyboard),
     checks the passengers, then confirms: the ticket is used. A ticket for another day is shown with a warning. --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; $bs = $b ? Travel::state($b) : ''; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_boarding')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <form method="GET" action="{{ route('tr.boarding') }}" class="form-inline" id="tr_board_search" style="gap:8px">
                <input type="text" class="form-control form-control-lg" name="code" id="tr_board_code" value="{{ $b ? $b['id'] : $code }}" placeholder="TRV-XXXXXX" autofocus autocomplete="off" style="min-width:280px;text-transform:uppercase">
                <button type="submit" class="btn btn-primary btn-lg"><i class="mdi mdi-magnify"></i> {{ trans('lang.trs_check_ticket') }}</button>
            </form>
            <p class="small text-muted mt-2 mb-0">{{ trans('lang.trs_boarding_help') }}</p>
        </div></div>
        @if ($b)
            <div class="card {{ $bs === 'booked' ? 'border-success' : 'border-danger' }}" id="tr_board_ticket"><div class="card-body">
                <div class="d-flex justify-content-between"><h3>{{ $b['id'] }}</h3><span class="badge {{ Travel::badge($bs) }} px-3 py-2">{{ trans('lang.trs_booking_' . $bs) }}</span></div>
                <p class="mb-1">{{ Travel::place($b['from'] ?? []) }} → {{ Travel::place($b['to'] ?? []) }}</p>
                <p class="mb-2"><strong>{{ $b['departureDate'] ?? '' }} {{ $b['departureTime'] ?? '' }}</strong> · {{ $b['className'] ?? '' }}</p>
                @if ($bs === 'booked' && !$today)<div class="alert alert-warning" id="tr_not_today">{{ trans('lang.trs_not_today') }}</div>@endif
                @if ($bs === 'boarded')<div class="alert alert-danger">{{ trans('lang.trs_already_boarded', ['at' => RA::display($b['boardedAt'] ?? null)]) }}</div>@endif
                <table class="table table-bordered">
                    <thead><tr><th>{{ trans('lang.trs_number') }}</th><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.phone') }}</th></tr></thead>
                    <tbody>@foreach ((array)($b['passengers'] ?? []) as $p)<tr><td><strong>{{ $p['number'] ?? '' }}</strong></td><td>{{ $p['name'] ?? '' }}</td><td>{{ $p['phone'] ?? '' }}</td></tr>@endforeach</tbody>
                </table>
                @if ($bs === 'booked')
                    <form method="POST" action="{{ route('tr.board', $b['id']) }}">@csrf
                        <button type="submit" class="btn btn-success btn-lg btn-block" id="tr_board_confirm"><i class="mdi mdi-check"></i> {{ trans('lang.trs_confirm_boarding') }}</button></form>
                @endif
            </div></div>
        @endif
    </div>
</div>
@endsection
