@extends('layouts.app')
{{-- Real Estate agency > Owners' properties (RE4, client's answers 10 Dec), for the agency's owner: owners ask the agency to
     manage a property at its fee; accept (the property becomes the agency's to manage: requests, rent) or refuse; give
     notice on a property it manages (it goes back to the owner after the region's notice period). --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateMandate as M;
    $badge = ['requested' => 'badge-warning', 'active' => 'badge-success', 'ending' => 'badge-info', 'ended' => 'badge-secondary', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
    $waiting = count(array_filter($rows, function ($m) { return M::state($m) === 'requested'; }));
@endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.rem_menu_agency')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-1">{{ trans('lang.rem_menu_agency') }} @if ($waiting)<span class="badge badge-warning" id="rem_waiting">{{ $waiting }} {{ trans('lang.rem_status_requested') }}</span>@endif</h4>
                <p class="mb-0 text-muted small">{{ trans('lang.rem_agency_help', ['days' => $notice]) }}
                    @if (M::agencyFee($reAgency) === null)<br><span class="text-danger" id="rem_fee_missing">{{ trans('lang.rem_fee_missing') }} <a href="{{ route('re.profile') }}#rp_management">{{ trans('lang.re_agency_profile') }}</a></span>
                    @else<br>{{ trans('lang.rem_your_fee', ['fee' => M::pct(M::agencyFee($reAgency))]) }}@endif</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="rem_rows">
                        <thead><tr><th>{{ trans('lang.rem_property') }}</th><th>{{ trans('lang.re_owner') }}</th><th>{{ trans('lang.rem_fee') }}</th><th>{{ trans('lang.status') }}</th><th style="width:280px"></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $m)
                            @php $st = M::state($m); $o = $owners[$m['ownerId'] ?? ''] ?? []; @endphp
                            <tr id="rem_{{ $id }}">
                                <td>{{ $m['propertyTitle'] ?? '' }}@if ($st === 'requested')<div class="small text-muted">{{ trans('lang.rem_asked_on', ['date' => RA::display($m['requestedAt'] ?? ($m['createdAt'] ?? null))]) }}</div>@endif</td>
                                <td>{{ trim(($o['firstName'] ?? '') . ' ' . ($o['lastName'] ?? '')) }}</td>
                                <td>{{ M::pct($m['feePercent'] ?? null) }}</td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.rem_status_' . $st) }}</span>
                                    @if ($st === 'ending' && ($m['endsAt'] ?? null) instanceof DateTimeInterface)<div class="small text-muted">{{ trans('lang.rem_back_on', ['date' => RA::display($m['endsAt'])]) }}</div>@endif
                                    @if (in_array($st, ['ending', 'ended'], true) && !empty($m['endReason']))<div class="small text-muted" style="white-space:pre-line">{{ $m['endReason'] }}</div>@endif</td>
                                <td>
                                    @if ($st === 'requested')
                                        <form method="POST" action="{{ route('re.mandates.accept', $id) }}" class="d-inline rem-accept" onsubmit="return confirm({{ json_encode(trans('lang.rem_accept_confirm')) }})">@csrf
                                            <button type="submit" class="btn btn-sm btn-success">{{ trans('lang.rem_accept_btn') }}</button></form>
                                        <form method="POST" action="{{ route('re.mandates.refuse', $id) }}" class="mt-2 rem-refuse">@csrf
                                            <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="300" placeholder="{{ trans('lang.rem_reason_optional') }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.rem_refuse_btn') }}</button></form>
                                    @elseif ($st === 'active')
                                        <form method="POST" action="{{ route('re.mandates.notice', $id) }}" class="rem-notice" onsubmit="return confirm({{ json_encode(trans('lang.rem_notice_confirm', ['days' => $notice])) }})">@csrf
                                            <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="300" placeholder="{{ trans('lang.rem_reason_optional') }}">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ trans('lang.rem_notice_btn') }}</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">{{ trans('lang.rem_none_agency') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
