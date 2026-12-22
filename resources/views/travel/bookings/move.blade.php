@extends('layouts.app')
{{-- Spideli Travel: move a counter ticket to another departure of the same route within its validity (T10 rebook, T12
     reschedule; T17: a dearer class price pays the difference, a cheaper one gives nothing back). The cost is paid at the counter. --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; $cur = (string)($b['currency'] ?? ''); @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_move_title', ['code' => $b['id']]), 'crumbs' => [trans('lang.trs_bookings') => route('tr.bookings'), $b['id'] => route('tr.bookings.show', $b['id'])]])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <p class="mb-1">{{ Travel::place($b['from'] ?? []) }} → {{ Travel::place($b['to'] ?? []) }} · {{ $b['className'] ?? '' }} · {{ trans('lang.trs_n_passengers', ['n' => count((array)($b['passengers'] ?? []))]) }}</p>
            <p class="text-muted small mb-3">{{ trans('lang.trs_move_help', ['date' => RA::display($b['validUntil'] ?? null)]) }}</p>
            <div class="table-responsive">
                <table class="table table-bordered mb-0" id="tr_move_options">
                    <thead><tr><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_seats_left') }}</th><th class="text-right">{{ trans('lang.trs_fee') }}</th><th class="text-right">{{ trans('lang.trs_difference') }}</th><th class="text-right">{{ trans('lang.trs_to_pay') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($options as $id => $o)
                        <tr><td>{{ $o['dep']['date'] ?? '' }} <strong>{{ $o['dep']['time'] ?? '' }}</strong></td><td>{{ $o['left'] }}</td>
                            <td class="text-right">{{ RA::amount($o['cost']['fee'], $cur) }}</td><td class="text-right">{{ RA::amount($o['cost']['diff'], $cur) }}</td>
                            <td class="text-right"><strong>{{ RA::amount((float)$o['cost']['fee'] + (float)$o['cost']['diff'], $cur) }}</strong></td>
                            <td><form method="POST" action="{{ route('tr.bookings.move.save', $b['id']) }}" onsubmit="return confirm({{ json_encode(trans('lang.trs_move_confirm')) }})">@csrf
                                <input type="hidden" name="departureId" value="{{ $id }}"><button type="submit" class="btn btn-sm btn-primary">{{ trans('lang.trs_move_here') }}</button></form></td></tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ trans('lang.trs_no_move_options') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
