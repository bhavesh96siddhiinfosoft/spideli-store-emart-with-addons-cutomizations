@extends('layouts.app')
{{-- Car Rental: the company's vehicles (owner). Each new vehicle, and each change of its car, photos or documents, is checked
     by Spideli before customers see it (R3); prices and the description change at once. The owner can pause a vehicle (on
     offer / paused) or delete one with no open booking. --}}
@section('content')
@php use App\Services\Rental; use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => trans('lang.rms_vehicles')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs align-items-end card-header-tabs w-100">
                    <li class="nav-item active"><a class="nav-link" href="{{ route('rm.listings') }}"><i class="fa fa-list mr-2"></i>{{ trans('lang.rms_vehicles') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('rm.listings.create') }}" id="rm_vehicle_add"><i class="fa fa-plus mr-2"></i>{{ trans('lang.rms_vehicle_add') }}</a></li>
                </ul>
            </div>
            <div class="card-body">
                <p class="text-muted">{{ trans('lang.rms_vehicles_help') }}</p>
                <div class="table-responsive">
                    <table class="display table table-hover table-striped table-bordered" id="rm_vehicles" width="100%">
                        <thead><tr><th>{{ trans('lang.rms_vehicle') }}</th><th>{{ trans('lang.rms_vehicle_type') }}</th><th>{{ trans('lang.rms_price_day') }}</th>
                            <th>{{ trans('lang.rms_insurance_until') }}</th><th>{{ trans('lang.rms_check') }}</th><th>{{ trans('lang.rms_on_offer') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $l)
                            @php $st = Rental::status($l); $on = ($l['active'] ?? true) !== false; $cur = (string)($l['currency'] ?? ''); $end = $l['documents']['insurance']['expiresAt'] ?? null; @endphp
                            <tr id="vehicle_{{ $id }}">
                                <td><div class="d-flex align-items-center">@if (!empty($l['photos'][0]))<img src="{{ $l['photos'][0] }}" alt="" style="width:56px;height:42px;object-fit:cover;border-radius:4px" class="mr-2">@endif
                                    <div><a href="{{ route('rm.listings.edit', $id) }}">{{ Rental::vehicleName($l) }}</a><div class="small text-muted">{{ $l['plate'] ?? '' }} · {{ $l['location']['city'] ?? '' }}</div></div></div></td>
                                <td>{{ $types[$l['vehicleTypeId'] ?? ''] ?? '' }}</td>
                                <td>@if (!empty($l['withoutDriver'])){{ RA::amount($l['prices']['dayNoDriver'] ?? null, $cur) }}@endif
                                    @if (!empty($l['withDriver']))<div class="small">{{ trans('lang.rms_with_driver') }}: {{ RA::amount($l['prices']['dayWithDriver'] ?? null, $cur) }}</div>@endif</td>
                                <td data-order="{{ $end instanceof DateTimeInterface ? $end->getTimestamp() : 0 }}" class="{{ $end instanceof DateTimeInterface && $end < now() ? 'text-danger' : '' }}">{{ Rental::display($end, null, 'd M Y') ?: '-' }}</td>
                                <td><span class="badge {{ Rental::badge($st) }}">{{ trans('lang.rms_listing_' . $st) }}</span>
                                    @if (in_array($st, ['refused', 'hidden'], true) && (!empty($l['review']['reason']) || ($l['hiddenReason'] ?? '') === 'insurance_expired'))<div class="small text-danger">{{ ($l['hiddenReason'] ?? '') === 'insurance_expired' ? trans('lang.rms_hidden_insurance') : $l['review']['reason'] }}</div>@endif</td>
                                <td><form method="POST" action="{{ route('rm.listings.active', $id) }}" class="d-inline">@csrf<input type="hidden" name="active" value="{{ $on ? '0' : '1' }}">
                                    <button type="submit" class="btn btn-sm {{ $on ? 'btn-success' : 'btn-secondary' }}">{{ $on ? trans('lang.rms_on_offer') : trans('lang.rms_paused') }}</button></form></td>
                                <td><a href="{{ route('rm.listings.edit', $id) }}" title="{{ trans('lang.edit') }}"><i class="mdi mdi-lead-pencil"></i></a>
                                    <a href="{{ route('rm.calendar', ['vehicle' => $id]) }}" title="{{ trans('lang.rms_calendar') }}"><i class="mdi mdi-calendar-blank"></i></a>
                                    <form method="POST" action="{{ route('rm.listings.delete', $id) }}" class="d-inline" onsubmit="return confirm({{ json_encode(trans('lang.rms_vehicle_delete_confirm')) }})">@csrf
                                        <button type="submit" class="btn btn-link p-0 text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></button></form></td>
                            </tr>
                        @empty
                            <tr class="tr-empty"><td colspan="7" class="text-muted">{{ trans('lang.rms_no_vehicles') }}</td></tr>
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
@include('rental._datatable')
<script>$(function () { trDataTable('#rm_vehicles', { order: [[0, 'asc']] }); });</script>
@endsection
