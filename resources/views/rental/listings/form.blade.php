@extends('layouts.app')
{{-- Car Rental: add or change a vehicle (owner; R1, R3, R4, R7, R9, R14). The car (type from the admin's list, make, model,
     year, plate, seats, gearbox, fuel, the admin's features), photos (Firebase Storage), with / without driver and their
     prices per day, the price per hour and its minimum, delivery and its fee, the deposit (without driver only), extra hour,
     daily km limit and extra km, the pick-up place (Google suggestions), instant booking, and the documents: registration card,
     insurance with its end date, technical inspection (required when the region asks). --}}
@section('content')
@php
    use App\Services\Rental; use App\Services\RealEstateAgency as RA;
    $v = function ($k, $d = '') use ($l) { return old($k, $l[$k] ?? $d); };
    $p = is_array($l['prices'] ?? null) ? $l['prices'] : [];
    $pv = function ($k) use ($p) { return old($k, $p[$k] ?? ''); };
    $loc = is_array($l['location'] ?? null) ? $l['location'] : [];
    $docs = is_array($l['documents'] ?? null) ? $l['documents'] : [];
    $photos = array_values(array_filter((array)old('photos', $l['photos'] ?? []), 'is_string'));
    $feat = array_map('strval', (array)old('features', $l['features'] ?? []));
    $chk = function ($k, $def = false) use ($l) { return old('_token') ? (bool)old($k) : (bool)($l[$k] ?? $def); };
    $step = in_array($currency, RA::ZERO_DECIMAL, true) ? '1' : '0.01';
    $docExp = function ($k) use ($docs, $zone) { $e = $docs[$k]['expiresAt'] ?? null; return old('doc_' . $k . '_expires', $e instanceof DateTimeInterface ? Rental::display($e, $zone, 'Y-m-d') : ''); };
    $folder = $rmCompany['id'] . '/' . ($l['id'] ?? 'new');
    $st = $l ? Rental::status($l) : '';
@endphp
<div class="page-wrapper">
    @include('rental._top', ['pageTitle' => $l ? Rental::vehicleName($l) : trans('lang.rms_vehicle_add'), 'crumbs' => [trans('lang.rms_vehicles') => route('rm.listings')]])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                @if ($l)<p>{{ trans('lang.rms_check') }}: <span class="badge {{ Rental::badge($st) }}" id="rm_vehicle_status">{{ trans('lang.rms_listing_' . $st) }}</span>
                    @if (in_array($st, ['refused', 'hidden'], true) && !empty($l['review']['reason'])) <span class="text-danger small">{{ $l['review']['reason'] }}</span>@endif</p>@endif
                <p class="text-muted">{{ trans('lang.rms_vehicle_check_help') }}</p>
                <form method="POST" action="{{ $l ? route('rm.listings.update', $l['id']) : route('rm.listings.store') }}" id="rm_vehicle_form" autocomplete="off">
                    @csrf
                    <div class="row vendor_payout_create"><div class="vendor_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.rms_the_vehicle') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_type">{{ trans('lang.rms_vehicle_type') }}</label>
                                <div class="col-7"><select class="form-control" id="vf_type" name="vehicleTypeId" required><option value="">{{ trans('lang.rms_choose') }}</option>
                                    @foreach ($types as $id => $n)<option value="{{ $id }}" {{ $v('vehicleTypeId') === $id ? 'selected' : '' }}>{{ $n }}</option>@endforeach</select></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_make">{{ trans('lang.rms_make') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_make" name="makeName" maxlength="60" required list="vf_makes" value="{{ $v('makeName') }}">
                                    <datalist id="vf_makes">@foreach ($makes as $m)<option value="{{ $m }}">@endforeach</datalist></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_model">{{ trans('lang.rms_model') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_model" name="modelName" maxlength="60" required value="{{ $v('modelName') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_year">{{ trans('lang.rms_year') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_year" name="year" min="1950" max="{{ (int)date('Y') + 1 }}" required value="{{ $v('year') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_plate">{{ trans('lang.rms_plate') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_plate" name="plate" maxlength="20" required value="{{ $v('plate') }}">
                                    <div class="form-text text-muted">{{ trans('lang.rms_plate_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_color">{{ trans('lang.rms_color') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_color" name="color" maxlength="40" value="{{ $v('color') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_seats">{{ trans('lang.rms_seats') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_seats" name="seats" min="1" max="60" required value="{{ $v('seats', 5) }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_gearbox">{{ trans('lang.rms_gearbox') }}</label>
                                <div class="col-7"><select class="form-control" id="vf_gearbox" name="gearbox">@foreach (Rental::GEARBOXES as $g)<option value="{{ $g }}" {{ $v('gearbox') === $g ? 'selected' : '' }}>{{ trans('lang.rms_gearbox_' . $g) }}</option>@endforeach</select></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_fuel">{{ trans('lang.rms_fuel') }}</label>
                                <div class="col-7"><select class="form-control" id="vf_fuel" name="fuel">@foreach (Rental::FUELS as $g)<option value="{{ $g }}" {{ $v('fuel') === $g ? 'selected' : '' }}>{{ trans('lang.rms_fuel_' . $g) }}</option>@endforeach</select></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.rms_features') }}</label>
                                <div class="col-7" style="display:flex;gap:18px;flex-wrap:wrap" id="vf_features">
                                    @forelse ($features as $id => $n)
                                        <div class="form-check"><input type="checkbox" class="form-check-input" id="vf_f_{{ $id }}" name="features[]" value="{{ $id }}" {{ in_array($id, $feat, true) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="vf_f_{{ $id }}">{{ $n }}</label></div>
                                    @empty<span class="text-muted small">{{ trans('lang.rms_no_features') }}</span>@endforelse
                                </div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label" for="vf_desc">{{ trans('lang.description') }}</label>
                                <div class="col-7"><textarea class="form-control" id="vf_desc" name="description" rows="3" maxlength="2000">{{ $v('description') }}</textarea></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rms_photos') }} ({{ trans('lang.rms_photos_max', ['n' => Rental::MAX_PHOTOS]) }})</legend>
                            <div id="vf_photos" style="display:flex;gap:10px;flex-wrap:wrap" class="mb-2">
                                @foreach ($photos as $u)
                                    <div class="re-photo" style="position:relative"><img src="{{ $u }}" alt="" style="width:120px;height:90px;object-fit:cover;border-radius:6px"><input type="hidden" name="photos[]" value="{{ $u }}">
                                        <button type="button" class="btn btn-sm btn-danger re-photo-remove" style="position:absolute;top:2px;right:2px;padding:0 6px" aria-label="{{ trans('lang.re_remove') }}">×</button></div>
                                @endforeach
                            </div>
                            <input type="file" class="form-control" id="vf_photo_files" accept="image/*" multiple><div class="small text-muted re-photo-state"></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rms_offer_prices') }} ({{ $currency }})</legend>
                            <div class="form-group row width-50"><div class="form-check width-100"><input type="checkbox" id="vf_without" name="withoutDriver" value="1" {{ $chk('withoutDriver', true) ? 'checked' : '' }}>
                                <label class="control-label" for="vf_without">{{ trans('lang.rms_without_driver') }}</label></div></div>
                            <div class="form-group row width-50 vf-without"><label class="col-3 control-label" for="vf_day">{{ trans('lang.rms_price_day') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_day" name="dayNoDriver" min="0" step="{{ $step }}" value="{{ $pv('dayNoDriver') }}"></div></div>
                            <div class="form-group row width-50"><div class="form-check width-100"><input type="checkbox" id="vf_with" name="withDriver" value="1" {{ $chk('withDriver') ? 'checked' : '' }}>
                                <label class="control-label" for="vf_with">{{ trans('lang.rms_with_driver') }}</label></div></div>
                            <div class="form-group row width-50 vf-with"><label class="col-3 control-label" for="vf_dayd">{{ trans('lang.rms_price_day_driver') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_dayd" name="dayWithDriver" min="0" step="{{ $step }}" value="{{ $pv('dayWithDriver') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_hour">{{ trans('lang.rms_price_hour') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_hour" name="hour" min="0" step="{{ $step }}" value="{{ $pv('hour') }}">
                                    <div class="form-text text-muted">{{ trans('lang.rms_price_hour_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_hourmin">{{ trans('lang.rms_hour_min') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_hourmin" name="hourMin" min="{{ $settings['hourMin'] }}" max="24" value="{{ $pv('hourMin') }}" placeholder="{{ $settings['hourMin'] }}">
                                    <div class="form-text text-muted">{{ trans('lang.rms_hour_min_help', ['n' => $settings['hourMin']]) }}</div></div></div>
                            <div class="form-group row width-50 vf-without"><label class="col-3 control-label" for="vf_deposit">{{ trans('lang.rms_deposit') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_deposit" name="deposit" min="0" step="{{ $step }}" value="{{ $pv('deposit') }}">
                                    <div class="form-text text-muted">{{ trans('lang.rms_deposit_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_xh">{{ trans('lang.rms_extra_hour') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_xh" name="extraHour" min="0" step="{{ $step }}" value="{{ $pv('extraHour') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_km">{{ trans('lang.rms_km_per_day') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_km" name="kmPerDay" min="1" max="5000" value="{{ $pv('kmPerDay') }}">
                                    <div class="form-text text-muted">{{ trans('lang.rms_km_per_day_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_xkm">{{ trans('lang.rms_extra_km') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_xkm" name="extraKm" min="0" step="{{ $step }}" value="{{ $pv('extraKm') }}"></div></div>
                            <div class="form-group row width-50"><div class="form-check width-100"><input type="checkbox" id="vf_instant" name="instantBooking" value="1" {{ $chk('instantBooking') ? 'checked' : '' }}>
                                <label class="control-label" for="vf_instant">{{ trans('lang.rms_instant_booking') }}</label></div>
                                <div class="form-text text-muted col-12">{{ trans('lang.rms_instant_booking_help', ['n' => $settings['acceptMinutes']]) }}</div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rms_place') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_address">{{ trans('lang.address') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_address" name="address" maxlength="300" required value="{{ old('address', $loc['address'] ?? '') }}">
                                    <input type="hidden" id="vf_lat" name="latitude" value="{{ old('latitude', $loc['latitude'] ?? '') }}"><input type="hidden" id="vf_lng" name="longitude" value="{{ old('longitude', $loc['longitude'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="vf_city">{{ trans('lang.rms_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="vf_city" name="city" maxlength="80" required value="{{ old('city', $loc['city'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><div class="form-check width-100"><input type="checkbox" id="vf_delivery" name="delivery" value="1" {{ $chk('delivery') ? 'checked' : '' }}>
                                <label class="control-label" for="vf_delivery">{{ trans('lang.rms_delivery') }}</label></div></div>
                            <div class="form-group row width-50 vf-delivery"><label class="col-3 control-label" for="vf_dfee">{{ trans('lang.rms_delivery_fee') }}</label>
                                <div class="col-7"><input type="number" class="form-control" id="vf_dfee" name="deliveryFee" min="0" step="{{ $step }}" value="{{ $pv('deliveryFee') }}"></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.rms_vehicle_documents') }}</legend>
                            <p class="text-muted small">{{ trans('lang.rms_vehicle_documents_help') }}</p>
                            @foreach (['registration', 'insurance', 'inspection'] as $k)
                                @php $url = old('doc_' . $k, $docs[$k]['url'] ?? ''); $need = $k !== 'inspection' || $settings['inspectionRequired']; @endphp
                                <div class="form-group row width-100" id="vf_doc_{{ $k }}"><label class="col-3 control-label">{{ trans('lang.rms_doc_' . $k) }}@if ($need) <span class="text-danger">*</span>@endif</label>
                                    <div class="col-7">
                                        <input type="file" class="form-control vf-doc-file" data-doc="{{ $k }}" accept="image/*,application/pdf">
                                        <input type="hidden" name="doc_{{ $k }}" id="vf_doc_{{ $k }}_url" value="{{ $url }}">
                                        <div class="small text-muted vf-doc-state" id="vf_doc_{{ $k }}_state">@if ($url)<a href="{{ $url }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a>@endif</div>
                                        @if ($k !== 'registration')
                                            <label class="small mt-1 mb-0" for="vf_doc_{{ $k }}_expires">{{ trans('lang.rms_valid_until') }}</label>
                                            <input type="date" class="form-control" id="vf_doc_{{ $k }}_expires" name="doc_{{ $k }}_expires" value="{{ $docExp($k) }}" style="max-width:220px" {{ $k === 'insurance' ? 'required' : '' }}>
                                        @endif
                                    </div></div>
                            @endforeach
                        </fieldset>
                    </div></div>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary re-save-btn" id="vf_save"><i class="fa fa-save"></i> {{ $l ? trans('lang.update') : trans('lang.save') }}</button>
                        <a href="{{ route('rm.listings') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate._address_autocomplete')
<script>
    var VF = {
        max: {{ Rental::MAX_PHOTOS }}, folder: {!! json_encode((string)$folder) !!},
        t: {!! json_encode(['uploading' => trans('lang.re_uploading'), 'failed' => trans('lang.re_upload_failed'), 'imageOnly' => trans('lang.re_upload_image_only'),
            'docOnly' => trans('lang.re_upload_doc_only'), 'max' => trans('lang.rms_photos_max', ['n' => Rental::MAX_PHOTOS]), 'done' => trans('lang.re_uploaded_save'),
            'remove' => trans('lang.re_remove'), 'wait' => trans('lang.re_wait_upload')]) !!}
    };
    /* the fields that belong to an offer show with it */
    function vfModes() {
        $('.vf-without').toggle($('#vf_without').is(':checked'));
        $('.vf-with').toggle($('#vf_with').is(':checked'));
        $('.vf-delivery').toggle($('#vf_delivery').is(':checked'));
    }
    $('#vf_without, #vf_with, #vf_delivery').on('change', vfModes);
    vfModes();
    $(function () { reAddressAutocomplete({ input: '#vf_address', lat: '#vf_lat', lng: '#vf_lng', city: '#vf_city', zip: '#vf_zip',
        country: function () { return {!! json_encode((string)($country ?? '')) !!}; } }); });
    var vfUploads = 0;
    function vfBusy(n) { vfUploads += n; $('.re-save-btn').prop('disabled', vfUploads > 0); }
    function vfSafeName(f) { return Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'); }
    /* Photos: each one goes to Firebase Storage, then shows here with its link (saved with the form). */
    $('#vf_photo_files').on('change', async function () {
        var files = Array.prototype.slice.call(this.files || []);
        var $st = $('.re-photo-state');
        this.value = '';
        for (var i = 0; i < files.length; i++) {
            var f = files[i];
            if ($('#vf_photos .re-photo').length >= VF.max) { $st.text(VF.t.max); break; }
            if (!/^image\//.test(f.type) || f.size > 5 * 1024 * 1024) { $st.text(VF.t.imageOnly); continue; }
            $st.text(VF.t.uploading); vfBusy(1);
            try {
                var snap = await firebase.storage().ref('rental/' + VF.folder + '/photos/' + vfSafeName(f)).put(f, { contentType: f.type });
                var url = await snap.ref.getDownloadURL();
                var $box = $('<div class="re-photo" style="position:relative"></div>')
                    .append($('<img alt="" style="width:120px;height:90px;object-fit:cover;border-radius:6px">').attr('src', url))
                    .append($('<input type="hidden" name="photos[]">').val(url))
                    .append($('<button type="button" class="btn btn-sm btn-danger re-photo-remove" style="position:absolute;top:2px;right:2px;padding:0 6px">×</button>').attr('aria-label', VF.t.remove));
                $('#vf_photos').append($box);
                $st.text(VF.t.done);
            } catch (e) { $st.text(VF.t.failed); }
            vfBusy(-1);
        }
    });
    $(document).on('click', '.re-photo-remove', function () { $(this).closest('.re-photo').remove(); });
    /* The vehicle's documents: a private folder; the link is saved with the form. */
    $('.vf-doc-file').on('change', async function () {
        var f = this.files && this.files[0], k = $(this).data('doc');
        var $st = $('#vf_doc_' + k + '_state');
        this.value = '';
        if (!f) { return; }
        if (!/^(image\/|application\/pdf$)/.test(f.type) || f.size > 10 * 1024 * 1024) { $st.text(VF.t.docOnly); return; }
        $st.text(VF.t.uploading); vfBusy(1);
        try {
            var snap = await firebase.storage().ref('rental_private/' + VF.folder + '/' + k + '_' + vfSafeName(f)).put(f, { contentType: f.type });
            $('#vf_doc_' + k + '_url').val(await snap.ref.getDownloadURL());
            $st.text(VF.t.done);
        } catch (e) { $st.text(VF.t.failed); }
        vfBusy(-1);
    });
    $('#rm_vehicle_form').on('submit', function (e) { if (vfUploads > 0) { e.preventDefault(); alert(VF.t.wait); } });
</script>
@endsection
