@extends('layouts.app')
{{-- Real Estate property owner > Agency management (RE4, client's answers 10 Dec): hand a property to an approved agency of
     the region, accepting its management fee; withdraw the request while the agency has not answered; take a property back
     (it comes back after the region's notice period). App\Services\RealEstateMandate. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateMandate as M;
    $badge = ['requested' => 'badge-warning', 'active' => 'badge-success', 'ending' => 'badge-info', 'ended' => 'badge-secondary', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
@endphp
<div class="page-wrapper">
    @include('realestate.owner._top', ['pageTitle' => trans('lang.rem_menu_owner')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="card" id="rem_ask_box">
                    <div class="card-header"><h4 class="mb-1">{{ trans('lang.rem_ask_title') }}</h4><p class="mb-0 text-muted small">{{ trans('lang.rem_ask_help', ['days' => $notice]) }}</p></div>
                    <div class="card-body">
                        @if (!$handable)
                            <p class="text-muted mb-0" id="rem_no_property">{{ trans('lang.rem_no_property') }}</p>
                        @elseif (!$agencies)
                            <p class="text-muted mb-0" id="rem_no_agency">{{ trans('lang.rem_no_agency') }}</p>
                        @else
                            <form method="POST" action="{{ route('reo.mandates.ask') }}" id="rem_ask_form">
                                @csrf
                                <div class="form-group"><label for="rem_property">{{ trans('lang.rem_property') }}</label>
                                    <select class="form-control" id="rem_property" name="propertyId" required>
                                        @foreach ($handable as $pid => $p)<option value="{{ $pid }}" {{ old('propertyId') === $pid ? 'selected' : '' }}>{{ $p['title'] ?? $pid }}</option>@endforeach
                                    </select></div>
                                <div class="form-group"><label for="rem_agency">{{ trans('lang.rem_agency') }}</label>
                                    <select class="form-control" id="rem_agency" name="agencyId" required>
                                        @foreach ($agencies as $aid => $a)<option value="{{ $aid }}" data-fee="{{ M::pct($a['fee']) }}" {{ old('agencyId') === $aid ? 'selected' : '' }}>{{ $a['name'] }}{{ $a['city'] !== '' ? ' (' . $a['city'] . ')' : '' }} · {{ M::pct($a['fee']) }}</option>@endforeach
                                    </select></div>
                                <div class="form-check width-100 mb-3">
                                    {{-- the theme draws a checkbox only for "input + label" --}}
                                    <input type="checkbox" id="rem_accept" name="acceptFee" value="1" required><label for="rem_accept" class="control-label">{!! trans('lang.rem_accept_fee', ['fee' => '<strong id="rem_fee_shown">' . e(M::pct(reset($agencies)['fee'])) . '</strong>']) !!}</label>
                                </div>
                                <button type="submit" class="btn btn-primary" id="rem_ask_btn">{{ trans('lang.rem_ask_btn') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7 mb-3">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rem_my_mandates') }}</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="rem_rows">
                                <thead><tr><th>{{ trans('lang.rem_property') }}</th><th>{{ trans('lang.rem_agency') }}</th><th>{{ trans('lang.rem_fee') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($rows as $id => $m)
                                    @php $st = M::state($m); @endphp
                                    <tr id="rem_{{ $id }}">
                                        <td>{{ $m['propertyTitle'] ?? '' }}</td>
                                        <td>{{ $m['agencyName'] ?? '' }}</td>
                                        <td>{{ M::pct($m['feePercent'] ?? null) }}</td>
                                        <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.rem_status_' . $st) }}</span>
                                            @if ($st === 'active' && ($m['startedAt'] ?? null) instanceof DateTimeInterface)<div class="small text-muted">{{ trans('lang.rem_since', ['date' => RA::display($m['startedAt'])]) }}</div>@endif
                                            @if ($st === 'ending' && ($m['endsAt'] ?? null) instanceof DateTimeInterface)<div class="small text-muted">{{ trans('lang.rem_back_on', ['date' => RA::display($m['endsAt'])]) }}</div>@endif
                                            @if ($st === 'refused' && !empty($m['refuseReason']))<div class="small text-muted" style="white-space:pre-line">{{ $m['refuseReason'] }}</div>@endif</td>
                                        <td>
                                            @if ($st === 'requested')
                                                <form method="POST" action="{{ route('reo.mandates.cancel', $id) }}" onsubmit="return confirm({{ json_encode(trans('lang.rem_cancel_confirm')) }})">@csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ trans('lang.rem_cancel_btn') }}</button></form>
                                            @elseif ($st === 'active')
                                                <form method="POST" action="{{ route('reo.mandates.takeback', $id) }}" class="rem-takeback" onsubmit="return confirm({{ json_encode(trans('lang.rem_takeback_confirm', ['days' => $notice])) }})">@csrf
                                                    <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="300" placeholder="{{ trans('lang.rem_reason_optional') }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans('lang.rem_takeback_btn') }}</button></form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">{{ trans('lang.rem_none_owner') }}</td></tr>
                                @endforelse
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
    (function () {
        var sel = document.getElementById('rem_agency'), shown = document.getElementById('rem_fee_shown'), box = document.getElementById('rem_accept');
        if (!sel || !shown) { return; }
        sel.addEventListener('change', function () {   // another agency: its fee, to accept again
            shown.textContent = sel.options[sel.selectedIndex].getAttribute('data-fee') || '';
            if (box) { box.checked = false; }
        });
    })();
</script>
@endsection
