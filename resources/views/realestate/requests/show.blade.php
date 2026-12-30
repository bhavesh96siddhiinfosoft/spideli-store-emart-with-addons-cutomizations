@extends('layouts.app')
{{-- Real Estate (Store panel part 2, user 9 Dec): one client request and its answer (status, text, visit date, estimate
     range). The client: first name and initial, and the phone (user, 9 Dec), not once the client has cancelled. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    $st = (string)($r['status'] ?? 'new');
    $cur = (string)($r['currency'] ?? ($p['currency'] ?? ''));
    $ans = is_array($r['answer'] ?? null) ? $r['answer'] : [];
    $tz = new DateTimeZone(config('app.timezone'));
    $est = is_array($r['estimateOf'] ?? null) ? $r['estimateOf'] : [];
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.re_kind_' . ($r['kind'] ?? 'visit')) . (!empty($p['title']) ? ' - ' . $p['title'] : '')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_request') }}</h4></div>
                    <div class="card-body">
                        <ul class="list-unstyled re-info-list mb-0" id="re_request_info">
                            <li class="d-flex"><label>{{ trans('lang.status') }}</label><span><span class="badge {{ RA::badge($st) }}">{{ trans('lang.re_rstatus_' . $st) }}</span></span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_kind') }}</label><span>{{ trans('lang.re_kind_' . ($r['kind'] ?? 'visit')) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_date') }}</label><span>{{ RA::display($r['createdAt'] ?? null) }}</span></li>
                            <li class="d-flex"><label>{{ trans('lang.re_client') }}</label><span>{{ $client }}</span></li>
                            @if ($phone !== '')<li class="d-flex"><label>{{ trans('lang.phone') }}</label><span><a href="tel:{{ str_replace(' ', '', $phone) }}" id="re_client_phone">{{ $phone }}</a></span></li>@endif
                            @if ($p)
                                <li class="d-flex"><label>{{ trans('lang.re_property') }}</label><span>{{ $p['title'] ?? '' }} <span class="text-muted small">· {{ RA::typeName($types[$p['typeId'] ?? ''] ?? null) }} · {{ $p['city'] ?? '' }}</span>
                                    <a href="{{ route($rp . 'properties.edit', $r['propertyId']) }}" class="small ml-1">{{ trans('lang.view') }}</a></span></li>
                            @endif
                            @if (!empty($r['preferredSlots']) && is_array($r['preferredSlots']))
                                <li class="d-flex"><label>{{ trans('lang.re_preferred_slots') }}</label><span>
                                    @foreach ($r['preferredSlots'] as $sl)@if (is_array($sl))<div>{{ (string)($sl['date'] ?? '') }} {{ (string)($sl['time'] ?? '') }}</div>@endif @endforeach</span></li>
                            @endif
                            @if (isset($r['offeredPrice']) && is_numeric($r['offeredPrice']))
                                <li class="d-flex"><label>{{ trans('lang.re_offered_price') }}</label><span>{{ RA::amount($r['offeredPrice'], $cur) }}</span></li>
                            @endif
                            @if (($r['kind'] ?? '') === 'estimate')
                                <li class="d-flex"><label>{{ trans('lang.re_estimate_of') }}</label><span>{{ trim(($est['address'] ?? '') . ' ' . ($est['city'] ?? '')) }} @if (!empty($est['area'])) · {{ $est['area'] }} m²@endif @if (!empty($est['bedrooms'])) · {{ $est['bedrooms'] }} {{ trans('lang.re_f_bedrooms') }}@endif</span></li>
                                {{-- estimate photos (user, 9 Dec): uploaded by the client on the website --}}
                                @php $estPhotos = array_values(array_filter((array)($est['photos'] ?? []), function ($u) { return is_string($u) && strpos($u, 'https://firebasestorage.googleapis.com/') === 0; })); @endphp
                                @if ($estPhotos)<li class="d-flex"><label>{{ trans('lang.re_f_photos') }}</label><span class="d-flex flex-wrap" id="re_est_photos" style="gap:8px">@foreach ($estPhotos as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:110px;height:82px;object-fit:cover;border-radius:6px"></a>@endforeach</span></li>@endif
                                <li class="d-flex"><label>{{ trans('lang.re_payment') }}</label><span>{{ RA::amount($r['price'] ?? null, $cur) }} <span class="badge {{ RA::badge($r['paymentStatus'] ?? 'unpaid') }}">{{ trans('lang.re_pay_' . ($r['paymentStatus'] ?? 'unpaid')) }}</span></span></li>
                                @if (is_numeric($r['agencyEarning'] ?? null))<li class="d-flex"><label>{{ trans('lang.re_your_share') }}</label><span id="re_your_share">{{ RA::amount($r['agencyEarning'], $cur) }}</span></li>@endif
                                @if (($r['answerBy'] ?? null) instanceof DateTimeInterface && ($r['paymentStatus'] ?? '') === 'paid')<li class="d-flex"><label>{{ trans('lang.re_answer_by') }}</label><span id="re_answer_by">{{ RA::display($r['answerBy']) }}</span></li>@endif
                            @endif
                            @if (!empty($r['message']) && is_string($r['message']))
                                <li class="d-flex"><label>{{ trans('lang.re_message') }}</label><span style="white-space:pre-line">{{ $r['message'] }}</span></li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_answer') }}</h4></div>
                    <div class="card-body">
                        @if ($ans)
                            <div class="mb-3 p-2" style="background:#f5f7fb;border-radius:8px" id="re_answer_current">
                                @if (!empty($ans['text']))<div style="white-space:pre-line">{{ $ans['text'] }}</div>@endif
                                @if (($ans['visitAt'] ?? null) instanceof DateTimeInterface)<div class="small">{{ trans('lang.re_visit_at') }}: {{ \DateTimeImmutable::createFromInterface($ans['visitAt'])->setTimezone($tz)->format('d M Y, H:i') }}</div>@endif
                                @if (isset($ans['estimateMin'], $ans['estimateMax']))<div class="small">{{ trans('lang.re_estimate_range') }}: {{ RA::amount($ans['estimateMin'], $cur) }} - {{ RA::amount($ans['estimateMax'], $cur) }}</div>@endif
                                <div class="small text-muted">{{ RA::display($r['answeredAt'] ?? null) }}</div>
                            </div>
                        @endif
                        @if ($next)
                            <form method="POST" action="{{ route($rp . 'requests.answer', $r['id']) }}" id="re_answer_form">
                                @csrf
                                @if (($r['kind'] ?? '') === 'estimate')<div class="alert alert-info small" id="re_estimate_money_note">{{ trans('lang.re_estimate_money_note') }}</div>@endif
                                <div class="form-group"><label for="ra_status">{{ trans('lang.re_new_status') }}</label>
                                    <select class="form-control" id="ra_status" name="status">
                                        @foreach ($next as $ns)<option value="{{ $ns }}" {{ old('status') === $ns ? 'selected' : '' }}>{{ trans('lang.re_rstatus_' . $ns) }}</option>@endforeach
                                    </select></div>
                                <div class="form-group ra-visit"><label for="ra_visit">{{ trans('lang.re_visit_at') }}</label>
                                    <input type="datetime-local" class="form-control" id="ra_visit" name="visitAt" value="{{ old('visitAt') }}">
                                    @if (($r['kind'] ?? '') === 'visit' && is_numeric($p['visitFee'] ?? null) && $p['visitFee'] > 0)<div class="form-text text-info small" id="re_visit_fee_planned_note">{{ trans('lang.re_visit_fee_planned_note', ['amount' => RA::amount($p['visitFee'], (string)($p['currency'] ?? $cur))]) }}</div>@endif</div>
                                @if (($r['kind'] ?? '') === 'estimate')
                                    <div class="form-group ra-estimate" style="display:flex;gap:8px"><div style="flex:1"><label for="ra_min">{{ trans('lang.re_estimate_min') }} ({{ $cur }})</label><input type="number" class="form-control" id="ra_min" name="estimateMin" min="0" value="{{ old('estimateMin') }}"></div>
                                        <div style="flex:1"><label for="ra_max">{{ trans('lang.re_estimate_max') }} ({{ $cur }})</label><input type="number" class="form-control" id="ra_max" name="estimateMax" min="0" value="{{ old('estimateMax') }}"></div></div>
                                @endif
                                <div class="form-group"><label for="ra_text">{{ trans('lang.re_answer_text') }}</label>
                                    <textarea class="form-control" id="ra_text" name="text" rows="4" maxlength="2000">{{ old('text') }}</textarea>
                                    <div class="form-text text-muted">{{ trans('lang.re_answer_text_help') }}</div></div>
                                <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> {{ trans('lang.re_send_answer') }}</button>
                            </form>
                        @else
                            <p class="text-muted mb-0" id="re_no_action">{{ ($r['kind'] ?? '') === 'estimate' && ($r['paymentStatus'] ?? 'unpaid') !== 'paid' && !in_array($st, ['done', 'refused', 'cancelled'], true) ? trans('lang.re_estimate_not_paid') : trans('lang.re_request_closed') }}</p>
                        @endif
                    </div>
                </div>
                @php
                    $vf = is_array($r['visitFee'] ?? null) ? $r['visitFee'] : null;
                    $vp = is_array($r['visitPayment'] ?? null) ? $r['visitPayment'] : [];
                    $vps = in_array($vp['status'] ?? 'unpaid', ['unpaid', 'paid', 'proof_sent', 'paid_outside', 'refunded'], true) ? ($vp['status'] ?? 'unpaid') : 'unpaid';
                    $vcur = (string)($vf['currency'] ?? $cur);
                @endphp
                @if (($r['kind'] ?? '') === 'visit' && $vf && is_numeric($vf['amount'] ?? null) && $vf['amount'] > 0)
                    {{-- F100: the visit fee of this planned visit: paid? a proof to accept or refuse --}}
                    <div class="card" id="re_visit_fee_card">
                        <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_visit_fee') }}
                            <span class="badge {{ ['paid' => 'badge-success', 'paid_outside' => 'badge-success', 'proof_sent' => 'badge-info', 'refunded' => 'badge-secondary'][$vps] ?? 'badge-warning' }}" id="re_visit_pay_status">{{ trans('lang.re_visit_pay_' . $vps) }}</span></h4></div>
                        <div class="card-body">
                            <ul class="list-unstyled re-info-list mb-2">
                                <li class="d-flex"><label>{{ trans('lang.re_visit_fee') }}</label><span>{{ RA::amount($vf['amount'], $vcur) }}</span></li>
                                @if (is_numeric($vf['commission'] ?? null) && $vf['commission'] > 0)<li class="d-flex"><label>{{ trans('lang.re_visit_your_share') }}</label><span id="re_visit_share">{{ RA::amount(round($vf['amount'] - $vf['commission'], 2), $vcur) }} <span class="text-muted small">({{ trans('lang.re_visit_commission_of', ['amount' => RA::amount($vf['commission'], $vcur)]) }})</span></span></li>@endif
                                @if ($vps === 'unpaid' && ($vp['payBy'] ?? null) instanceof DateTimeInterface && $st === 'visit_planned')<li class="d-flex"><label>{{ trans('lang.re_visit_pay_by') }}</label><span id="re_visit_pay_by">{{ \DateTimeImmutable::createFromInterface($vp['payBy'])->setTimezone($tz)->format('d M Y, H:i') }}</span></li>@endif
                                @if (($vp['paidAt'] ?? null) instanceof DateTimeInterface)<li class="d-flex"><label>{{ trans('lang.re_paid_at') }}</label><span>{{ \DateTimeImmutable::createFromInterface($vp['paidAt'])->setTimezone($tz)->format('d M Y, H:i') }}</span></li>@endif
                                @if (is_array($vp['proof'] ?? null) && !empty($vp['proof']['url']))<li class="d-flex"><label>{{ trans('lang.re_visit_proof') }}</label><span><a href="{{ $vp['proof']['url'] }}" target="_blank" rel="noopener" id="re_visit_proof_link">{{ trans('lang.re_visit_proof_open') }}</a>@if (!empty($vp['proof']['note'])) · {{ $vp['proof']['note'] }}@endif @if (!empty($vp['proof']['refusedReason']))<span class="text-danger small"> · {{ trans('lang.re_visit_proof_refused') }}: {{ $vp['proof']['refusedReason'] }}</span>@endif</span></li>@endif
                                @if ($vps === 'paid_outside' && ($vp['commissionStatus'] ?? '') === 'owed')<li class="d-flex"><label>{{ trans('lang.re_visit_commission_label') }}</label><span id="re_visit_commission_owed">{{ RA::amount($vp['commissionOwed'] ?? 0, $vcur) }}</span></li>@endif
                            </ul>
                            @if ($vps === 'unpaid' && $st === 'visit_planned')<p class="text-muted small mb-0" id="re_visit_wait_note">{{ trans('lang.re_visit_wait_note') }}</p>@endif
                            @if ($vps === 'paid' && $st === 'visit_planned')<p class="text-muted small mb-0" id="re_visit_refund_note">{{ trans('lang.re_visit_refund_note') }}</p>@endif
                            @if ($vps === 'proof_sent' && $st === 'visit_planned')
                                <form method="POST" action="{{ route($rp . 'requests.proof', $r['id']) }}" id="re_visit_proof_form" class="mt-2">@csrf
                                    <p class="small mb-2">{{ trans('lang.re_visit_proof_question') }}</p>
                                    <input type="text" class="form-control mb-2" name="reason" maxlength="300" placeholder="{{ trans('lang.re_visit_proof_reason_ph') }}">
                                    <button type="submit" name="decision" value="accept" class="btn btn-success btn-sm">{{ trans('lang.re_visit_proof_accept') }}</button>
                                    <button type="submit" name="decision" value="refuse" class="btn btn-outline-danger btn-sm">{{ trans('lang.re_visit_proof_refuse') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
                <a href="{{ route($rp . 'requests') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.re_back') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* The visit date for "Visit planned", the estimate range for "Done" on an estimate. */
    function raFields() {
        var s = $('#ra_status').val();
        $('.ra-visit').toggle(s === 'visit_planned');
        $('.ra-estimate').toggle(s === 'done');
    }
    $('#ra_status').on('change', raFields);
    raFields();
</script>
@endsection
