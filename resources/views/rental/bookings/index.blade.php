@extends('layouts.app')
{{-- Car Rental: the company's bookings (owner and staff), made on spideli.com and in the app: requests to answer (R8), pick-ups,
     vehicles out, returns. Filter by status. --}}
@section('content')
@php use App\Services\Rental; use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => trans('lang.rms_bookings')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('rm.bookings') }}" class="form-inline mb-3" style="gap:8px">
                    <select class="form-control" name="status" onchange="this.form.submit()" aria-label="{{ trans('lang.status') }}">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        @foreach (Rental::BOOKING_STATUSES as $s)<option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ trans('lang.rms_booking_' . $s) }}</option>@endforeach
                    </select>
                </form>
                <div class="table-responsive">
                    <table class="display table table-hover table-striped table-bordered" id="rm_bookings" width="100%">
                        <thead><tr><th>{{ trans('lang.rms_booking') }}</th><th>{{ trans('lang.rms_vehicle') }}</th><th>{{ trans('lang.rms_dates') }}</th><th>{{ trans('lang.rms_rental') }}</th>
                            <th>{{ trans('lang.amount') }}</th><th>{{ trans('lang.status') }}</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $b)
                            @php $st = Rental::state($b); $l = $listings[$b['listingId'] ?? ''] ?? null; @endphp
                            <tr id="booking_{{ $id }}">
                                <td><a href="{{ route('rm.bookings.show', $id) }}">{{ $b['code'] ?? $id }}</a></td>
                                <td>{{ $l ? Rental::vehicleName($l) : '' }}</td>
                                <td data-order="{{ ($b['startAt'] ?? null) instanceof DateTimeInterface ? $b['startAt']->getTimestamp() : 0 }}">{{ Rental::display($b['startAt'] ?? null, $zone) }}<div class="small text-muted">→ {{ Rental::display($b['endAt'] ?? null, $zone) }}</div></td>
                                <td>{{ trans(!empty($b['withDriver']) ? 'lang.rms_with_driver' : 'lang.rms_without_driver') }}<div class="small text-muted">{{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rms_n_hours' : 'lang.rms_n_days', ['n' => (int)($b['units'] ?? 0)]) }}</div></td>
                                <td>{{ RA::amount($b['total'] ?? null, $b['currency'] ?? '') }}</td>
                                <td><span class="badge {{ Rental::badge($st) }}">{{ trans('lang.rms_booking_' . $st) }}</span>
                                    @if ($st === 'requested' && ($b['paymentStatus'] ?? '') !== 'paid')<div class="small text-muted">{{ trans('lang.rms_not_paid_yet') }}</div>@endif</td>
                            </tr>
                        @empty
                            <tr class="tr-empty"><td colspan="6" class="text-muted">{{ trans('lang.rms_no_bookings') }}</td></tr>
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
<script>$(function () { trDataTable('#rm_bookings', { order: [[2, 'desc']] }); });</script>
@endsection
