@extends('layouts.app')
{{-- Spideli Travel: the company's dashboard (owner and operators): today's departures and seats, passengers to board, the
     month's tickets (counter / online), the next departures, the documents (owner) and the wallet (owner). --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; $own = Travel::isOwner($trUser); @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => $trCompany['name'] ?? trans('lang.dashboard')])
    <div class="container-fluid">
        <div class="row" id="tr_stats">
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e8f0fe"><div>{{ trans('lang.trs_departures_today') }}</div><h4>{{ count($today) }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e6f4ea"><div>{{ trans('lang.trs_seats_today') }}</div><h4>{{ $c['soldToday'] }} / {{ $c['seatsToday'] }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fef7e0"><div>{{ trans('lang.trs_to_board_today') }}</div><h4>{{ $c['toBoard'] }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fce8e6"><div>{{ trans('lang.trs_tickets_month') }}</div><h4>{{ $c['ticketsMonth'] }}</h4>
                <div class="small">{{ trans('lang.trs_channel_counter') }} {{ $c['counterMonth'] }} · {{ trans('lang.trs_online') }} {{ $c['onlineMonth'] }}</div></div></div>
        </div>
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">{{ trans('lang.trs_next_departures') }}</h4>
                        <span><a href="{{ route('tr.sell') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-ticket"></i> {{ trans('lang.trs_counter') }}</a>
                        <a href="{{ route('tr.boarding') }}" class="btn btn-sm btn-outline-primary"><i class="mdi mdi-qrcode-scan"></i> {{ trans('lang.trs_boarding') }}</a></span></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="tr_next">
                                <thead><tr><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_route') }}</th><th>{{ trans('lang.trs_seats_left') }}</th></tr></thead>
                                <tbody>
                                @forelse ($next as $id => $d)
                                    <tr><td><a href="{{ route('tr.departures.show', $id) }}">{{ $d['date'] ?? '' }} {{ $d['time'] ?? '' }}</a></td>
                                        <td>{{ Travel::place($d['from'] ?? []) }} → {{ Travel::place($d['to'] ?? []) }}</td>
                                        <td class="tr-seats">@foreach ((array)($d['classes'] ?? []) as $cl)<span>{{ $cl['name'] ?? '' }}: {{ Travel::classOf($d, $cl['key'] ?? '')[1] }}</span>@endforeach</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted">{{ $c['routes'] ? trans('lang.trs_no_departures') : trans('lang.trs_no_routes_yet') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @if ($own)
                    <div class="card"><div class="card-body">
                        <div class="text-muted">{{ trans('lang.re_wallet_balance') }}</div>
                        <h4 id="tr_balance" class="{{ ($balance ?? 0) < 0 ? 'text-danger' : '' }}">{{ RA::amount($balance ?? 0, $currency) ?: '0' }}</h4>
                        <a href="{{ route('tr.wallet') }}">{{ trans('lang.re_wallet') }}</a>
                    </div></div>
                    <div class="card">
                        <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_documents') }}</h4></div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-2">
                                @forelse ($docs['rows'] as $d)<li class="mb-1">{{ $d['title'] }} <span class="badge {{ Travel::badge(['missing' => 'missing', 'uploaded' => 'pending', 'approved' => 'approved', 'rejected' => 'refused'][$d['status']] ?? 'missing') }}">{{ trans('lang.reo_doc_' . $d['status']) }}</span></li>@empty<li class="text-muted small">{{ trans('lang.re_no_docs_asked') }}</li>@endforelse
                            </ul>
                            <a href="{{ route('tr.documents') }}">{{ trans('lang.trs_send_documents') }}</a>
                        </div>
                    </div>
                @endif
                <div class="card"><div class="card-body"><div class="text-muted">{{ trans('lang.trs_routes_active') }}</div><h4>{{ $c['routes'] }}</h4>
                    <div class="text-muted mt-2">{{ trans('lang.trs_departures_open') }}</div><h4>{{ $c['departures'] }}</h4></div></div>
            </div>
        </div>
    </div>
</div>
@endsection
