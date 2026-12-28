@extends('layouts.app')
{{-- Car Rental: the company's dashboard (owner and staff): requests waiting for an answer, pick-ups in the next 3 days,
     vehicles out, the month's bookings, the vehicles (published / to check), the documents and the wallet (owner). --}}
@section('content')
@php use App\Services\Rental; use App\Services\RealEstateAgency as RA; $own = Rental::isOwner($rmUser); @endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => $rmCompany['name'] ?? trans('lang.dashboard')])
    <div class="container-fluid">
        <div class="row" id="rm_stats">
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fef7e0"><div>{{ trans('lang.rms_requests_waiting') }}</div><h4>{{ $c['requests'] }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e8f0fe"><div>{{ trans('lang.rms_pickups_soon') }}</div><h4>{{ $c['pickups'] }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#e6f4ea"><div>{{ trans('lang.rms_vehicles_out') }}</div><h4>{{ $c['out'] }}</h4></div></div>
            <div class="col-md-3 mb-3"><div class="tr-stat" style="background:#fce8e6"><div>{{ trans('lang.rms_bookings_month') }}</div><h4>{{ $c['month'] }}</h4></div></div>
        </div>
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">{{ trans('lang.rms_to_answer') }}</h4>
                        <a href="{{ route('rm.bookings') }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.rms_bookings') }}</a></div>
                    <div class="card-body">
                        <table class="table table-bordered mb-0" id="rm_requests">
                            <thead><tr><th>{{ trans('lang.rms_booking') }}</th><th>{{ trans('lang.rms_dates') }}</th><th>{{ trans('lang.rms_answer_by') }}</th></tr></thead>
                            <tbody>
                            @forelse ($requests as $id => $b)
                                <tr><td><a href="{{ route('rm.bookings.show', $id) }}">{{ $b['code'] ?? $id }}</a></td>
                                    <td>{{ Rental::display($b['startAt'] ?? null, $zone) }} → {{ Rental::display($b['endAt'] ?? null, $zone) }}</td>
                                    <td class="text-danger">{{ Rental::display($b['acceptBy'] ?? null, $zone) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">{{ trans('lang.rms_no_requests') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @if ($soon)
                            <h5 class="mt-4">{{ trans('lang.rms_pickups_soon') }}</h5>
                            <ul class="list-unstyled mb-0" id="rm_soon">@foreach ($soon as $id => $b)<li><a href="{{ route('rm.bookings.show', $id) }}">{{ $b['code'] ?? $id }}</a> · {{ Rental::display($b['startAt'] ?? null, $zone) }}</li>@endforeach</ul>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @if ($own)
                    <div class="card"><div class="card-body">
                        <div class="text-muted">{{ trans('lang.re_wallet_balance') }}</div>
                        <h4 id="rm_balance" class="{{ ($balance ?? 0) < 0 ? 'text-danger' : '' }}">{{ RA::amount($balance ?? 0, $currency) ?: '0' }}</h4>
                        <a href="{{ route('rm.wallet') }}">{{ trans('lang.re_wallet') }}</a>
                    </div></div>
                    <div class="card">
                        <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_documents') }}</h4></div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-2">
                                @forelse ($docs['rows'] as $d)<li class="mb-1">{{ $d['title'] }} <span class="badge {{ Rental::badge(['missing' => 'missing', 'uploaded' => 'pending', 'approved' => 'approved', 'rejected' => 'refused'][$d['status']] ?? 'missing') }}">{{ trans('lang.reo_doc_' . $d['status']) }}</span></li>
                                @empty<li class="text-muted">{{ trans('lang.re_no_docs_asked') }}</li>@endforelse
                            </ul>
                            <a href="{{ route('rm.documents') }}">{{ trans('lang.rms_send_documents') }}</a>
                        </div>
                    </div>
                @endif
                <div class="card"><div class="card-body"><div class="text-muted">{{ trans('lang.rms_vehicles_published') }}</div><h4>{{ $c['published'] }} / {{ $c['listings'] }}</h4>
                    @if ($c['toCheck'])<div class="small text-warning">{{ trans('lang.rms_vehicles_to_check', ['n' => $c['toCheck']]) }}</div>@endif
                    @if ($own)<a href="{{ route('rm.listings.create') }}" class="btn btn-sm btn-primary mt-2"><i class="mdi mdi-plus"></i> {{ trans('lang.rms_vehicle_add') }}</a>@endif</div></div>
            </div>
        </div>
    </div>
</div>
@endsection
