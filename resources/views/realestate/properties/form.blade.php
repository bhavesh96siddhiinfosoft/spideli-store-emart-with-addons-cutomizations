@extends('layouts.app')
{{-- Real Estate (Store panel part 2, user 9 Dec): add / edit a property of an agency or a property owner (app spec RE
     §2.5). Photos and the proof of ownership go to Firebase Storage first (the proof in a private folder); their links are
     saved with the form. "Save as draft" or "Send for review": the admin checks it before it is published. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    $p = $p ?? [];
    $st = (string)($p['status'] ?? '');
    $v = function ($k, $d = '') use ($p) { return old($k, $p[$k] ?? $d); };
    $rent = is_array($p['rent'] ?? null) ? $p['rent'] : [];
    $sale = is_array($p['sale'] ?? null) ? $p['sale'] : [];
    $adr = is_array($p['address'] ?? null) ? $p['address'] : [];
    $loc = is_array($p['location'] ?? null) ? $p['location'] : [];
    $ft = is_array($p['features'] ?? null) ? $p['features'] : [];
    $photos = old('photos', is_array($p['photos'] ?? null) ? $p['photos'] : []);
    $photos = array_values(array_filter((array)$photos, 'is_string'));
    $avail = old('availableFrom', ($p['availableFrom'] ?? null) instanceof DateTimeInterface ? $p['availableFrom']->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d') : '');
    $purpose = old('purpose', $p['purpose'] ?? 'rent');
    $step = in_array($currency, RA::ZERO_DECIMAL, true) ? '1' : '0.01';
    $dis = $editable ? '' : 'disabled';
    $isNew = !$p;
    $title = $isNew ? trans('lang.re_add_property') : (string)($p['title'] ?? '');
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => $title])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger" id="re_form_errors"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="card mb-3"><div class="card-body py-3" id="re_property_state">
            @if (!$isNew)
                <span class="badge {{ RA::badge($st) }}" style="font-size:14px">{{ trans('lang.re_pstatus_' . ($st ?: 'draft')) }}</span>
                @if ($st === 'refused' && !empty($p['refusedReason']))<span class="text-danger ml-2">{{ $p['refusedReason'] }}</span>@endif
            @endif
            <span class="text-muted ml-1">{{ $settings['reviewProperties'] ? trans('lang.re_review_note') : trans('lang.re_no_review_note') }}</span>
            @if (!$approved)<div class="small text-warning mt-1">{{ trans('lang.re_not_approved_note') }}</div>@endif
            @if (!$editable)<div class="small text-muted mt-1" id="re_locked_note">{{ ($p['managedBy'] ?? '') === 'agency' && $rp === 'reo.' ? trans('lang.re_managed_note') : trans('lang.re_locked_note') }}@if (($p['managedBy'] ?? '') === 'agency' && $rp === 'reo.') <a href="{{ route('reo.mandates') }}" id="re_managed_link">{{ trans('lang.rem_menu_owner') }}</a>@endif</div>@endif
        </div></div>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ $isNew ? route($rp . 'properties.store') : route($rp . 'properties.update', $p['id']) }}" id="re_property_form">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.re_property') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_title">{{ trans('lang.re_f_title') }}<span class="required-field"></span></label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_title" name="title" maxlength="120" value="{{ $v('title') }}" {{ $dis }}>
                                    <div class="form-text text-muted">{{ trans('lang.re_f_title_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_type">{{ trans('lang.re_f_type') }}<span class="required-field"></span></label>
                                <div class="col-7"><select class="form-control" id="pf_type" name="typeId" {{ $dis }}>
                                    <option value="">{{ trans('lang.re_choose') }}</option>
                                    @foreach ($types as $tid => $t)<option value="{{ $tid }}" {{ (string)$v('typeId') === (string)$tid ? 'selected' : '' }}>{{ RA::typeName($t) }}</option>@endforeach
                                </select></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_purpose">{{ trans('lang.re_f_purpose') }}<span class="required-field"></span></label>
                                <div class="col-7"><select class="form-control" id="pf_purpose" name="purpose" {{ $dis }}>
                                    @foreach (RA::PURPOSES as $pu)<option value="{{ $pu }}" {{ $purpose === $pu ? 'selected' : '' }}>{{ trans('lang.re_purpose_' . $pu) }}</option>@endforeach
                                </select></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_avail">{{ trans('lang.re_f_available') }}</label>
                                <div class="col-7"><input type="date" class="form-control" id="pf_avail" name="availableFrom" value="{{ $avail }}" {{ $dis }}></div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label" for="pf_desc">{{ trans('lang.description') }}</label>
                                <div class="col-7"><textarea class="form-control" id="pf_desc" name="description" rows="4" maxlength="5000" {{ $dis }}>{{ $v('description') }}</textarea></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_price') }} {{ $currency ? '(' . $currency . ')' : '' }}</legend>
                            <div class="re-rent-box">
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_rent">{{ trans('lang.re_f_rent') }}<span class="required-field"></span></label>
                                    <div class="col-7"><input type="number" class="form-control" id="pf_rent" name="rentAmount" min="0" step="{{ $step }}" value="{{ old('rentAmount', $rent['amount'] ?? '') }}" {{ $dis }}>
                                        <div class="form-text text-muted">{{ trans('lang.re_f_rent_help') }}</div></div></div>
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_deposit">{{ trans('lang.re_f_deposit') }}</label>
                                    <div class="col-7"><input type="number" class="form-control" id="pf_deposit" name="depositMonths" min="0" max="24" step="1" value="{{ old('depositMonths', $rent['depositMonths'] ?? '') }}" {{ $dis }}></div></div>
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_charges">{{ trans('lang.re_f_charges') }}</label>
                                    <div class="col-7"><input type="number" class="form-control" id="pf_charges" name="charges" min="0" step="{{ $step }}" value="{{ old('charges', $rent['charges'] ?? '') }}" {{ $dis }}></div></div>
                            </div>
                            <div class="re-sale-box">
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_price">{{ trans('lang.re_f_price') }}</label>
                                    <div class="col-7"><input type="number" class="form-control" id="pf_price" name="salePrice" min="0" step="{{ $step }}" value="{{ old('salePrice', $sale['price'] ?? '') }}" {{ $dis }}>
                                        <div class="form-check mt-1"><input type="checkbox" class="form-check-input" id="pf_onrequest" name="onRequest" value="1" {{ old('onRequest', !empty($sale['onRequest'])) ? 'checked' : '' }} {{ $dis }}>
                                            <label class="form-check-label" for="pf_onrequest">{{ trans('lang.re_on_request') }}</label></div></div></div>
                            </div>
                            {{-- F100 (V1): the visit fee the client pays to confirm a planned visit; empty or 0 = a free visit --}}
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_visit_fee">{{ trans('lang.re_f_visit_fee') }} ({{ $currency }})</label>
                                <div class="col-7"><input type="number" class="form-control" id="pf_visit_fee" name="visitFee" min="0" step="{{ $step }}" value="{{ old('visitFee', !empty($p['visitFee']) ? $p['visitFee'] : '') }}" {{ $dis }}>
                                    <div class="form-text text-muted">{{ trans('lang.re_f_visit_fee_help') }}</div></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.address') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_address">{{ trans('lang.address') }}<span class="required-field"></span></label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_address" name="address" maxlength="300" autocomplete="off" value="{{ old('address', $adr['address'] ?? '') }}" placeholder="{{ trans('lang.re_address_placeholder') }}" {{ $dis }}>
                                    <input type="hidden" name="latitude" id="pf_lat" value="{{ old('latitude', $loc['latitude'] ?? '') }}"><input type="hidden" name="longitude" id="pf_lng" value="{{ old('longitude', $loc['longitude'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.re_f_address_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_district">{{ trans('lang.re_f_district') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_district" name="district" maxlength="120" value="{{ $v('district') }}" {{ $dis }}></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_city">{{ trans('lang.re_city') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_city" name="city" maxlength="80" value="{{ $v('city') }}" {{ $dis }}></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="pf_landmark">{{ trans('lang.re_f_landmark') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_landmark" name="landmark" maxlength="160" value="{{ old('landmark', $adr['landmark'] ?? '') }}" {{ $dis }}></div></div>
                            <input type="hidden" id="pf_zip">
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_features') }}</legend>
                            @foreach (App\Services\RealEstateListing::FEATURE_NUMBERS as $k)
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_{{ $k }}">{{ trans('lang.re_f_' . $k) }}</label>
                                    <div class="col-7"><input type="number" class="form-control" id="pf_{{ $k }}" name="{{ $k }}" min="0" step="{{ in_array($k, ['area', 'landArea'], true) ? '0.01' : '1' }}" value="{{ old($k, $ft[$k] ?? '') }}" {{ $dis }}></div></div>
                            @endforeach
                            <div class="form-group row width-100"><label class="col-3 control-label">{{ trans('lang.re_f_has') }}</label>
                                <div class="col-7" style="display:flex;gap:18px;flex-wrap:wrap">
                                    @foreach (App\Services\RealEstateListing::FEATURE_FLAGS as $k)
                                        <div class="form-check"><input type="checkbox" class="form-check-input" id="pf_{{ $k }}" name="{{ $k }}" value="1" {{ old($k, !empty($ft[$k])) ? 'checked' : '' }} {{ $dis }}>
                                            <label class="form-check-label" for="pf_{{ $k }}">{{ trans('lang.re_f_' . $k) }}</label></div>
                                    @endforeach
                                </div></div>
                            <div class="form-group row width-100"><label class="col-3 control-label" for="pf_other">{{ trans('lang.re_f_other') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="pf_other" name="otherFeatures" maxlength="1200" value="{{ old('otherFeatures', implode(', ', array_filter((array)($ft['other'] ?? []), 'is_string'))) }}" {{ $dis }}>
                                    <div class="form-text text-muted">{{ trans('lang.re_f_other_help') }}</div></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_f_photos') }} ({{ trans('lang.re_f_photos_max', ['n' => $settings['maxPhotos']]) }})</legend>
                            <div id="pf_photos" style="display:flex;gap:10px;flex-wrap:wrap" class="mb-2">
                                @foreach ($photos as $u)
                                    <div class="re-photo" style="position:relative"><img src="{{ $u }}" alt="" style="width:120px;height:90px;object-fit:cover;border-radius:6px"><input type="hidden" name="photos[]" value="{{ $u }}">
                                        @if ($editable)<button type="button" class="btn btn-sm btn-danger re-photo-remove" style="position:absolute;top:2px;right:2px;padding:0 6px" aria-label="{{ trans('lang.re_remove') }}">×</button>@endif</div>
                                @endforeach
                            </div>
                            @if ($editable)<input type="file" class="form-control" id="pf_photo_files" accept="image/*" multiple><div class="small text-muted re-photo-state"></div>@endif
                            <div class="form-group row width-50 mt-3"><label class="col-3 control-label" for="pf_video">{{ trans('lang.re_f_video') }}</label>
                                <div class="col-7"><input type="url" class="form-control" id="pf_video" name="videoUrl" maxlength="500" value="{{ $v('videoUrl') }}" placeholder="https://" {{ $dis }}></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.re_f_proof') }}</legend>
                            <p class="text-muted small">{{ trans('lang.re_f_proof_help') }}</p>
                            @if (!empty($proof['url']))<p id="pf_proof_current">{{ $proof['type'] ?? '' }} · <a href="{{ $proof['url'] }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a></p>@endif
                            @if ($editable)
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_proof_type">{{ trans('lang.re_f_proof_type') }}</label>
                                    <div class="col-7"><select class="form-control" id="pf_proof_type" name="proofType">
                                        @foreach ($settings['ownershipProofs'] as $pt)<option value="{{ $pt }}" {{ old('proofType', $proof['type'] ?? '') === $pt ? 'selected' : '' }}>{{ $pt }}</option>@endforeach
                                    </select></div></div>
                                <div class="form-group row width-50"><label class="col-3 control-label" for="pf_proof_file">{{ trans('lang.re_file') }}</label>
                                    <div class="col-7"><input type="file" class="form-control" id="pf_proof_file" accept="image/*,application/pdf"><input type="hidden" name="proofUrl" id="pf_proof_url" value="{{ old('proofUrl') }}">
                                        <div class="small text-muted re-proof-state">{{ old('proofUrl') ? trans('lang.re_uploaded_save') : '' }}</div></div></div>
                            @endif
                        </fieldset>
                    </div></div>
                    @if ($editable)
                        <div class="form-group col-12 text-center btm-btn">
                            @if (in_array($st, ['', 'draft'], true))
                                <button type="submit" name="action" value="draft" class="btn btn-default re-save-btn" id="pf_draft"><i class="fa fa-save"></i> {{ trans('lang.re_save_draft') }}</button>
                            @endif
                            <button type="submit" name="action" value="send" class="btn btn-primary re-save-btn" id="pf_send"><i class="fa fa-paper-plane"></i> {{ in_array($st, ['', 'draft'], true) ? trans('lang.re_send_review') : trans('lang.re_save_send_again') }}</button>
                            <a href="{{ route($rp . 'properties') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                        </div>
                    @else
                        <div class="form-group col-12 text-center btm-btn"><a href="{{ route($rp . 'properties') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.re_back') }}</a></div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate._address_autocomplete')
<script>
    var PF = {
        max: {{ (int)$settings['maxPhotos'] }}, folder: {!! json_encode((string)$folder) !!},
        t: {!! json_encode(['uploading' => trans('lang.re_uploading'), 'failed' => trans('lang.re_upload_failed'), 'imageOnly' => trans('lang.re_upload_image_only'),
            'docOnly' => trans('lang.re_upload_doc_only'), 'max' => trans('lang.re_err_photos_max', ['n' => $settings['maxPhotos']]), 'done' => trans('lang.re_uploaded_save'),
            'remove' => trans('lang.re_remove'), 'wait' => trans('lang.re_wait_upload')]) !!}
    };
    /* Rent and sale fields follow the purpose. */
    function pfPurpose() {
        var p = $('#pf_purpose').val();
        $('.re-rent-box').toggle(p === 'rent' || p === 'both');
        $('.re-sale-box').toggle(p === 'sale' || p === 'both');
    }
    $('#pf_purpose').on('change', pfPurpose);
    pfPurpose();
    /* Google address suggestions in the region's country. */
    $(function () { reAddressAutocomplete({ input: '#pf_address', lat: '#pf_lat', lng: '#pf_lng', city: '#pf_city', zip: '#pf_zip',
        country: function () { return {!! json_encode($country) !!}; } }); });
    var pfUploads = 0;
    function pfBusy(n) { pfUploads += n; $('.re-save-btn').prop('disabled', pfUploads > 0); }
    function pfSafeName(f) { return Date.now() + '_' + f.name.replace(/[^A-Za-z0-9._-]/g, '_'); }
    /* Photos: each one goes to Firebase Storage, then shows here with its link (saved with the form). */
    $('#pf_photo_files').on('change', async function () {
        var files = Array.prototype.slice.call(this.files || []);
        var $st = $('.re-photo-state');
        this.value = '';
        for (var i = 0; i < files.length; i++) {
            var f = files[i];
            if ($('#pf_photos .re-photo').length >= PF.max) { $st.text(PF.t.max); break; }
            if (!/^image\//.test(f.type) || f.size > 5 * 1024 * 1024) { $st.text(PF.t.imageOnly); continue; }
            $st.text(PF.t.uploading); pfBusy(1);
            try {
                var snap = await firebase.storage().ref('real_estate/' + PF.folder + '/photos/' + pfSafeName(f)).put(f, { contentType: f.type });
                var url = await snap.ref.getDownloadURL();
                var $box = $('<div class="re-photo" style="position:relative"></div>')
                    .append($('<img alt="" style="width:120px;height:90px;object-fit:cover;border-radius:6px">').attr('src', url))
                    .append($('<input type="hidden" name="photos[]">').val(url))
                    .append($('<button type="button" class="btn btn-sm btn-danger re-photo-remove" style="position:absolute;top:2px;right:2px;padding:0 6px">×</button>').attr('aria-label', PF.t.remove));
                $('#pf_photos').append($box);
                $st.text(PF.t.done);
            } catch (e) { $st.text(PF.t.failed); }
            pfBusy(-1);
        }
    });
    $(document).on('click', '.re-photo-remove', function () { $(this).closest('.re-photo').remove(); });
    /* The proof of ownership: a private folder; its link is saved with the form. */
    $('#pf_proof_file').on('change', async function () {
        var f = this.files && this.files[0];
        var $st = $('.re-proof-state');
        if (!f) { return; }
        if (!/^(image\/|application\/pdf$)/.test(f.type) || f.size > 10 * 1024 * 1024) { $st.text(PF.t.docOnly); return; }
        $st.text(PF.t.uploading); pfBusy(1);
        try {
            var snap = await firebase.storage().ref('real_estate_private/' + PF.folder + '/proof_' + pfSafeName(f)).put(f, { contentType: f.type });
            $('#pf_proof_url').val(await snap.ref.getDownloadURL());
            $st.text(PF.t.done);
        } catch (e) { $st.text(PF.t.failed); }
        pfBusy(-1);
    });
    $('#re_property_form').on('submit', function (e) { if (pfUploads > 0) { e.preventDefault(); alert(PF.t.wait); } });
</script>
@endsection
