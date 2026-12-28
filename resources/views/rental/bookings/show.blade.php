@extends('layouts.app')
{{-- Car Rental: one booking (owner and staff). What the customer asked (dates, with / without driver, by the day or the hour,
     purpose and destination R7, delivery address, driving licence for self-drive), the money (Spideli holds it; the company's
     share is paid after the return, minus the commission, R10). The steps, each checked on the server: accept or refuse a paid
     request in time (R8), cancel before pick-up (R12: full refund to the customer), pick-up and return with photos, fuel and km
     (R9), extras at the vehicle's prices (R14), damage within the region's window, at most the deposit (R11). --}}
@section('content')
@php
    use App\Services\Rental; use App\Services\RealEstateAgency as RA;
    $st = Rental::state($b);
    $cur = (string)($b['currency'] ?? '');
    $act = function ($a) use ($b) { return route('rm.bookings.action', [$b['id'], $a]); };
    $hand = function ($k) use ($b) { return is_array($b[$k] ?? null) ? $b[$k] : []; };
    $showContact = in_array($st, ['accepted', 'picked_up', 'returned', 'disputed', 'completed'], true);
    $ret = $b['returnedAt'] ?? null;
    $damageOpen = $st === 'returned' && (float)($b['deposit'] ?? 0) > 0 && ($b['depositStatus'] ?? '') === 'held' && empty($b['damage']['reported'])
        && $ret instanceof DateTimeInterface && now()->getTimestamp() <= $ret->getTimestamp() + 3600 * (int)$settings['damageHours'];
    $prices = is_array($l['prices'] ?? null) ? $l['prices'] : [];
    $fuelSel = function ($name) { return '<select class="form-control" name="' . $name . '">' . implode('', array_map(function ($f) { return '<option value="' . $f . '">' . e(trans('lang.rms_fuel_level_' . $f)) . '</option>'; }, Rental::FUEL_LEVELS)) . '</select>'; };
@endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => trans('lang.rms_booking') . ' ' . ($b['code'] ?? $b['id']), 'crumbs' => [trans('lang.rms_bookings') => route('rm.bookings')]])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-7">
                <div class="card"><div class="card-body">
                    <h4>{{ $b['code'] ?? $b['id'] }} <span class="badge {{ Rental::badge($st) }}" id="rb_status">{{ trans('lang.rms_booking_' . $st) }}</span></h4>
                    <ul class="list-unstyled tr-info-list" id="rb_info">
                        <li class="d-flex"><label>{{ trans('lang.rms_vehicle') }}</label><span>{{ $l ? Rental::vehicleName($l) . ' · ' . ($l['plate'] ?? '') : '' }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_pickup') }}</label><span>{{ Rental::display($b['startAt'] ?? null, $zone) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_return') }}</label><span>{{ Rental::display($b['endAt'] ?? null, $zone) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_rental') }}</label><span>{{ trans(!empty($b['withDriver']) ? 'lang.rms_with_driver' : 'lang.rms_without_driver') }} · {{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rms_n_hours' : 'lang.rms_n_days', ['n' => (int)($b['units'] ?? 0)]) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_purpose') }}</label><span id="rb_purpose">{{ in_array($b['purpose'] ?? '', Rental::PURPOSES, true) ? trans('lang.rms_purpose_' . $b['purpose']) : ($b['purpose'] ?? '-') }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_destination') }}</label><span id="rb_destination">{{ $b['destination'] ?? '-' }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_delivery') }}</label><span>{{ !empty($b['delivery']['address']) ? $b['delivery']['address'] : trans('lang.rms_at_your_place') }}</span></li>
                        @if (empty($b['withDriver']))<li class="d-flex"><label>{{ trans('lang.rms_licence') }}</label><span>@if (!empty($b['licence']['url']) && preg_match('#^https://#i', $b['licence']['url']))<a href="{{ $b['licence']['url'] }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a>@else - @endif</span></li>@endif
                        <li class="d-flex"><label>{{ trans('lang.rms_customer') }}</label><span id="rb_customer">{{ $customer ? trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '')) : '-' }}@if ($showContact && $customer) · {{ trim(($customer['countryCode'] ?? '') . ' ' . ($customer['phoneNumber'] ?? '')) }}@endif</span></li>
                        @if ($st === 'requested')<li class="d-flex"><label>{{ trans('lang.rms_answer_by') }}</label><span class="text-danger">{{ Rental::display($b['acceptBy'] ?? null, $zone) }}</span></li>@endif
                        @if (!empty($b['refuseReason']) || !empty($b['cancelReason']))<li class="d-flex"><label>{{ trans('lang.rms_reason') }}</label><span>{{ $b['refuseReason'] ?? $b['cancelReason'] }}</span></li>@endif
                    </ul>
                </div></div>
                @foreach (['pickup' => 'rms_pickup', 'return' => 'rms_return'] as $k => $label)
                    @php $h = $hand($k); @endphp
                    @if ($h)
                        <div class="card" id="rb_{{ $k }}"><div class="card-body">
                            <h5>{{ trans('lang.' . $label) }}: {{ Rental::display($h['at'] ?? null, $zone) }} · {{ $h['by'] ?? '' }}</h5>
                            <p class="mb-2">{{ trans('lang.rms_fuel_level') }}: {{ !empty($h['fuel']) ? trans('lang.rms_fuel_level_' . $h['fuel']) : '-' }} · {{ trans('lang.rms_km') }}: {{ $h['km'] ?? '-' }}{{ !empty($h['note']) ? ' · ' . $h['note'] : '' }}</p>
                            <div class="d-flex flex-wrap" style="gap:8px">@foreach ((array)($h['photos'] ?? []) as $ph)@if (is_string($ph))<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:6px"></a>@endif @endforeach</div>
                        </div></div>
                    @endif
                @endforeach
                @if (!empty($b['extras']))
                    <div class="card" id="rb_extras"><div class="card-body"><h5>{{ trans('lang.rms_extras') }}</h5>
                        <table class="table table-bordered mb-0"><tbody>
                        @foreach ((array)$b['extras'] as $x)
                            <tr><td>{{ trans(($x['kind'] ?? '') === 'km' ? 'lang.rms_extra_km' : 'lang.rms_extra_hour') }} × {{ $x['qty'] ?? '' }}</td><td>{{ RA::amount($x['amount'] ?? null, $cur) }}</td>
                                <td>{{ !empty($x['settled']) ? trans('lang.rms_extra_paid_out') : (!empty($x['paid']) ? trans('lang.rms_extra_paid') : trans('lang.rms_extra_to_pay')) }}</td></tr>
                        @endforeach
                        </tbody></table></div></div>
                @endif
                @if (!empty($b['damage']['reported']))
                    <div class="card" id="rb_damage"><div class="card-body"><h5>{{ trans('lang.rms_damage') }}</h5>
                        <p class="mb-1">{{ Rental::display($b['damage']['reportedAt'] ?? null, $zone) }} · {{ trans('lang.rms_damage_claimed') }} {{ RA::amount($b['damage']['claimed'] ?? 0, $cur) }}</p>
                        <p style="white-space:pre-line">{{ $b['damage']['note'] ?? '' }}</p>
                        @if (!empty($b['damage']['decision']))<div class="alert alert-info mb-0">{{ trans('lang.rms_damage_decided', ['owner' => RA::amount($b['damage']['decision']['toOwner'] ?? 0, $cur)]) }} {{ $b['damage']['decision']['note'] ?? '' }}</div>
                        @else<p class="text-muted small mb-0">{{ trans('lang.rms_damage_waiting') }}</p>@endif
                    </div></div>
                @endif
            </div>
            <div class="col-lg-5">
                <div class="card" id="rb_money"><div class="card-body">
                    <h5>{{ trans('lang.rms_money') }}</h5>
                    <ul class="list-unstyled tr-info-list mb-2">
                        <li class="d-flex"><label>{{ trans('lang.rms_price') }}</label><span>{{ trans(($b['unit'] ?? '') === 'hour' ? 'lang.rms_n_hours' : 'lang.rms_n_days', ['n' => (int)($b['units'] ?? 0)]) }} × {{ RA::amount($b['unitPrice'] ?? null, $cur) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_delivery_fee') }}</label><span>{{ RA::amount($b['deliveryFee'] ?? 0, $cur) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_total') }}</label><span class="font-weight-bold">{{ RA::amount($b['total'] ?? null, $cur) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_deposit') }}</label><span>{{ RA::amount($b['deposit'] ?? 0, $cur) }}</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_commission') }}</label><span>{{ isset($b['commissionPercent']) ? RA::num($b['commissionPercent']) : $percent }} %</span></li>
                        <li class="d-flex"><label>{{ trans('lang.rms_your_share') }}</label><span id="rb_share">{{ isset($b['ownerEarning']) ? RA::amount($b['ownerEarning'], $cur) . ' · ' . trans('lang.rms_paid_to_wallet') : trans('lang.rms_share_after_return') }}</span></li>
                    </ul>
                    <p class="small text-muted mb-0">{{ trans('lang.rms_money_help') }}</p>
                </div></div>

                @if ($st === 'requested' && ($b['paymentStatus'] ?? '') === 'paid')
                    <div class="card" id="rb_answer"><div class="card-body">
                        <h5>{{ trans('lang.rms_answer') }}</h5>
                        <form method="POST" action="{{ $act('accept') }}" class="d-inline">@csrf<button type="submit" class="btn btn-success" id="rb_accept"><i class="mdi mdi-check"></i> {{ trans('lang.rms_accept') }}</button></form>
                        <form method="POST" action="{{ $act('refuse') }}" class="mt-2">@csrf
                            <input type="text" class="form-control mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.rms_reason') }}">
                            <button type="submit" class="btn btn-danger" id="rb_refuse"><i class="mdi mdi-close"></i> {{ trans('lang.rms_refuse') }}</button></form>
                    </div></div>
                @elseif ($st === 'requested')
                    <div class="alert alert-light">{{ trans('lang.rms_not_paid_yet') }}</div>
                @endif

                @if (in_array($st, ['accepted', 'picked_up'], true))
                    @php $step = $st === 'accepted' ? 'pickup' : 'return'; @endphp
                    <div class="card" id="rb_handover"><div class="card-body">
                        <h5>{{ trans('lang.rms_record_' . $step) }}</h5>
                        <p class="small text-muted">{{ trans('lang.rms_handover_help') }}</p>
                        <form method="POST" action="{{ $act($step) }}" id="rb_handover_form">@csrf
                            <div class="rb-photos d-flex flex-wrap mb-2" style="gap:8px"></div>
                            <input type="file" class="form-control mb-1 rb-photo-files" accept="image/*" multiple data-kind="{{ $step }}">
                            <div class="small text-muted rb-photo-state mb-2"></div>
                            <div class="form-row">
                                <div class="col"><label class="small mb-0">{{ trans('lang.rms_fuel_level') }}</label>{!! $fuelSel('fuel') !!}</div>
                                <div class="col"><label class="small mb-0" for="rb_km">{{ trans('lang.rms_km') }}</label><input type="number" class="form-control" id="rb_km" name="km" min="0" max="5000000"></div>
                            </div>
                            <input type="text" class="form-control mt-2" name="note" maxlength="500" placeholder="{{ trans('lang.rms_note') }}">
                            <button type="submit" class="btn btn-primary mt-2 rb-save" id="rb_{{ $step }}_save">{{ trans('lang.rms_record_' . $step) }}</button>
                        </form>
                    </div></div>
                @endif

                @if ($st === 'accepted')
                    <div class="card" id="rb_cancel"><div class="card-body">
                        <h5>{{ trans('lang.rms_cancel_booking') }}</h5>
                        <p class="small text-muted">{{ trans('lang.rms_cancel_help') }}</p>
                        <form method="POST" action="{{ $act('cancel') }}" onsubmit="return confirm({{ json_encode(trans('lang.rms_cancel_confirm')) }})">@csrf
                            <input type="text" class="form-control mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.rms_reason') }}">
                            <button type="submit" class="btn btn-outline-danger">{{ trans('lang.rms_cancel_booking') }}</button></form>
                    </div></div>
                @endif

                @if (in_array($st, ['returned', 'disputed'], true))
                    <div class="card" id="rb_extra"><div class="card-body">
                        <h5>{{ trans('lang.rms_add_extra') }}</h5>
                        <p class="small text-muted">{{ trans('lang.rms_extra_help', ['hour' => RA::amount($prices['extraHour'] ?? 0, $cur), 'km' => RA::amount($prices['extraKm'] ?? 0, $cur)]) }}</p>
                        <form method="POST" action="{{ $act('extra') }}" class="form-inline" style="gap:6px">@csrf
                            <select class="form-control" name="kind"><option value="hour">{{ trans('lang.rms_extra_hour') }}</option><option value="km">{{ trans('lang.rms_extra_km') }}</option></select>
                            <input type="number" class="form-control" name="qty" min="1" max="100000" required style="width:110px" aria-label="{{ trans('lang.rms_quantity') }}">
                            <button type="submit" class="btn btn-primary">{{ trans('lang.rms_add') }}</button></form>
                    </div></div>
                @endif

                @if ($damageOpen)
                    <div class="card" id="rb_damage_form"><div class="card-body">
                        <h5>{{ trans('lang.rms_report_damage') }}</h5>
                        <p class="small text-muted">{{ trans('lang.rms_damage_help', ['h' => $settings['damageHours'], 'max' => RA::amount($b['deposit'] ?? 0, $cur)]) }}</p>
                        <form method="POST" action="{{ $act('damage') }}" id="rb_damage_post">@csrf
                            <div class="rb-photos d-flex flex-wrap mb-2" style="gap:8px"></div>
                            <input type="file" class="form-control mb-1 rb-photo-files" accept="image/*" multiple data-kind="damage">
                            <div class="small text-muted rb-photo-state mb-2"></div>
                            <input type="number" class="form-control mb-2" name="claimed" min="1" max="{{ (float)($b['deposit'] ?? 0) }}" step="0.01" required placeholder="{{ trans('lang.rms_damage_amount') }}">
                            <textarea class="form-control mb-2" name="note" maxlength="1000" rows="3" required placeholder="{{ trans('lang.rms_damage_note') }}"></textarea>
                            <button type="submit" class="btn btn-danger rb-save">{{ trans('lang.rms_report_damage') }}</button></form>
                    </div></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    var RB = { folder: {!! json_encode($rmCompany['id'] . '/' . $b['id']) !!}, max: {{ Rental::MAX_PHOTOS }},
        t: {!! json_encode(['uploading' => trans('lang.re_uploading'), 'failed' => trans('lang.re_upload_failed'), 'imageOnly' => trans('lang.re_upload_image_only'),
            'done' => trans('lang.re_uploaded_save'), 'wait' => trans('lang.re_wait_upload'), 'need' => trans('lang.rms_err_photos')]) !!} };
    var rbUploads = 0;
    function rbBusy(n) { rbUploads += n; $('.rb-save').prop('disabled', rbUploads > 0); }
    /* Photos of the hand-over or the damage: Firebase Storage (a private folder), their links sent with the form. */
    $('.rb-photo-files').on('change', async function () {
        var $form = $(this).closest('form'), kind = $(this).data('kind'), files = Array.prototype.slice.call(this.files || []);
        var $st = $form.find('.rb-photo-state');
        this.value = '';
        for (var i = 0; i < files.length; i++) {
            var f = files[i];
            if ($form.find('.rb-photos img').length >= RB.max) { break; }
            if (!/^image\//.test(f.type) || f.size > 8 * 1024 * 1024) { $st.text(RB.t.imageOnly); continue; }
            $st.text(RB.t.uploading); rbBusy(1);
            try {
                var snap = await firebase.storage().ref('rental_private/' + RB.folder + '/' + kind + '_' + Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_')).put(f, { contentType: f.type });
                var url = await snap.ref.getDownloadURL();
                $form.find('.rb-photos').append($('<div></div>').append($('<img alt="" style="width:90px;height:68px;object-fit:cover;border-radius:6px">').attr('src', url))
                    .append($('<input type="hidden" name="photos[]">').val(url)));
                $st.text(RB.t.done);
            } catch (e) { $st.text(RB.t.failed); }
            rbBusy(-1);
        }
    });
    $('#rb_handover_form, #rb_damage_post').on('submit', function (e) {
        if (rbUploads > 0) { e.preventDefault(); alert(RB.t.wait); return; }
        if (!$(this).find('input[name="photos[]"]').length) { e.preventDefault(); alert(RB.t.need); }
    });
</script>
@endsection
