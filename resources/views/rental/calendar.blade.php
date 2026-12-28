@extends('layouts.app')
{{-- Car Rental: a vehicle's calendar (R7; owner and staff). A month at a time: days taken by bookings (with their code), days
     the company blocked, free days. Tick free days and "Block", or blocked days and "Free them"; past days cannot change.
     Customers can never book a blocked or booked day. --}}
@section('content')
@php
    use App\Services\Rental;
    $first = $month->modify('first day of this month');
    $days = (int)$first->format('t');
    $lead = (int)$first->format('N') - 1;
    $prev = $first->modify('-1 month')->format('Y-m');
    $next = $first->modify('+1 month')->format('Y-m');
@endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => trans('lang.rms_calendar')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                @if (!$listings)
                    <p class="text-muted" id="rm_cal_none">{{ trans('lang.rms_no_vehicles') }}</p>
                @else
                <form method="GET" action="{{ route('rm.calendar') }}" class="form-inline mb-3" style="gap:8px">
                    <label for="rc_vehicle">{{ trans('lang.rms_vehicle') }}</label>
                    <select class="form-control" id="rc_vehicle" name="vehicle" onchange="this.form.submit()">
                        @foreach ($listings as $id => $x)<option value="{{ $id }}" {{ $lid === $id ? 'selected' : '' }}>{{ Rental::vehicleName($x) }}{{ !empty($x['plate']) ? ' · ' . $x['plate'] : '' }}</option>@endforeach
                    </select>
                    <input type="hidden" name="month" value="{{ $first->format('Y-m') }}">
                </form>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('rm.calendar', ['vehicle' => $lid, 'month' => $prev]) }}" id="rc_prev">&larr;</a>
                    <h4 class="mb-0" id="rc_month">{{ $first->format('F Y') }}</h4>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('rm.calendar', ['vehicle' => $lid, 'month' => $next]) }}" id="rc_next">&rarr;</a>
                </div>
                <form method="POST" action="{{ route('rm.calendar.save') }}" id="rc_form">
                    @csrf
                    <input type="hidden" name="vehicle" value="{{ $lid }}"><input type="hidden" name="month" value="{{ $first->format('Y-m') }}">
                    <table class="table table-bordered text-center" id="rc_grid" style="table-layout:fixed">
                        <thead><tr>@foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $d)<th>{{ trans('lang.rms_day_' . $d) }}</th>@endforeach</tr></thead>
                        <tbody><tr>
                            @for ($i = 0; $i < $lead; $i++)<td></td>@endfor
                            @for ($d = 1; $d <= $days; $d++)
                                @php $date = $first->format('Y-m-') . str_pad((string)$d, 2, '0', STR_PAD_LEFT); $isBooked = isset($booked[$date]); $isBlocked = isset($blocks[$date]); $past = $date < $today; @endphp
                                <td id="rc_{{ $date }}" style="background:{{ $isBooked ? '#e8f0fe' : ($isBlocked ? '#fce8e6' : ($past ? '#f5f5f5' : '#fff')) }}">
                                    <div class="font-weight-bold">{{ $d }}</div>
                                    @if ($isBooked)<div class="small">{{ $booked[$date] }}</div>
                                    @elseif (!$past)<label class="small mb-0"><input type="checkbox" name="dates[]" value="{{ $date }}"> {{ $isBlocked ? trans('lang.rms_blocked') : trans('lang.rms_free') }}</label>
                                    @elseif ($isBlocked)<div class="small">{{ trans('lang.rms_blocked') }}</div>@endif
                                </td>
                                @if (($lead + $d) % 7 === 0 && $d < $days)</tr><tr>@endif
                            @endfor
                            @for ($i = ($lead + $days) % 7; $i > 0 && $i < 7; $i++)<td></td>@endfor
                        </tr></tbody>
                    </table>
                    <p class="small text-muted"><span class="badge" style="background:#e8f0fe">&nbsp;&nbsp;</span> {{ trans('lang.rms_booked') }} · <span class="badge" style="background:#fce8e6">&nbsp;&nbsp;</span> {{ trans('lang.rms_blocked') }}</p>
                    <button type="submit" name="action" value="block" class="btn btn-danger" id="rc_block"><i class="mdi mdi-block-helper"></i> {{ trans('lang.rms_block_days') }}</button>
                    <button type="submit" name="action" value="free" class="btn btn-default" id="rc_free"><i class="mdi mdi-check"></i> {{ trans('lang.rms_free_days') }}</button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
