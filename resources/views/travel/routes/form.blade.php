@extends('layouts.app')
{{-- Spideli Travel: a route (owner). From / to (a city and the place of departure or arrival), the duration, its classes (T16:
     a name, a price and a number of seats), its departure times (T5: a time and the days it runs, none ticked = every day).
     Saving makes the departures of the days ahead; departures already sold keep their times, prices and seats. --}}
@section('content')
@php
    use App\Services\Travel; use App\Services\RealEstateAgency as RA;
    $r = $route ?? [];
    $classes = array_values((array)old('classes', $r['classes'] ?? [['key' => '', 'name' => 'Standard', 'price' => '', 'seats' => ''], ['key' => '', 'name' => 'VIP', 'price' => '', 'seats' => '']]));
    $times = array_values((array)old('times', $r['times'] ?? [['time' => '', 'days' => []]]));
    $dur = (int)($r['durationMin'] ?? 0);
    $step = in_array($currency, RA::ZERO_DECIMAL, true) ? '1' : '0.01';
    $action = $route ? route('tr.routes.update', $route['id']) : route('tr.routes.store');
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => $route ? trans('lang.trs_route_edit') : trans('lang.trs_route_add'), 'crumbs' => [trans('lang.trs_routes') => route('tr.routes')]])
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ $action }}" id="tr_route_form">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.trs_route') }}</legend>
                            @foreach (['from', 'to'] as $side)
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tr_{{ $side }}_place">{{ trans('lang.trs_' . $side . '_place') }} <span class="text-danger">*</span></label>
                                <div class="col-7"><input type="text" class="form-control tr-place" id="tr_{{ $side }}_place" name="{{ $side }}Place" maxlength="120" required autocomplete="off"
                                        placeholder="{{ trans('lang.trs_place_search') }}" value="{{ old($side . 'Place', $r[$side]['place'] ?? '') }}">
                                    <input type="hidden" id="tr_{{ $side }}_lat" name="{{ $side }}Lat" value="{{ old($side . 'Lat', $r[$side]['lat'] ?? '') }}">
                                    <input type="hidden" id="tr_{{ $side }}_lng" name="{{ $side }}Lng" value="{{ old($side . 'Lng', $r[$side]['lng'] ?? '') }}">
                                    <input type="hidden" id="tr_{{ $side }}_address" name="{{ $side }}Address" value="{{ old($side . 'Address', $r[$side]['address'] ?? '') }}">
                                    <div class="form-text text-muted" id="tr_{{ $side }}_address_text">{{ old($side . 'Address', $r[$side]['address'] ?? '') ?: trans('lang.trs_place_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tr_{{ $side }}_city">{{ trans('lang.trs_' . $side . '_city') }} <span class="text-danger">*</span></label>
                                <div class="col-7"><input type="text" class="form-control" id="tr_{{ $side }}_city" name="{{ $side }}City" maxlength="80" required value="{{ old($side . 'City', $r[$side]['city'] ?? '') }}">
                                    <div class="form-text text-muted">{{ trans('lang.trs_city_help') }}</div></div></div>
                            @endforeach
                            <div class="form-group row width-50"><label class="col-3 control-label" for="tr_dur_h">{{ trans('lang.trs_duration') }}</label>
                                <div class="col-7"><div style="display:flex;gap:8px;align-items:center">
                                    <input type="number" class="form-control" id="tr_dur_h" name="durationHours" min="0" max="72" value="{{ old('durationHours', intdiv($dur, 60) ?: '') }}" style="flex:0 0 90px;width:90px"> h
                                    <input type="number" class="form-control" name="durationMinutes" min="0" max="59" value="{{ old('durationMinutes', $dur % 60 ?: '') }}" style="flex:0 0 90px;width:90px" aria-label="min"> min</div></div></div>
                            <div class="form-group row width-50"><div class="col-12">
                                <input type="checkbox" id="tr_active" name="active" value="1" {{ old('active', ($r['active'] ?? true) ? '1' : '') ? 'checked' : '' }}>
                                <label for="tr_active">{{ trans('lang.trs_route_active') }}</label>
                                <div class="form-text text-muted">{{ trans('lang.trs_route_active_help') }}</div></div></div>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.trs_classes') }}</legend>
                            <p class="text-muted small">{{ trans('lang.trs_classes_help') }}</p>
                            <table class="table table-bordered mb-2" id="tr_classes">
                                <thead><tr><th>{{ trans('lang.trs_class') }}</th><th style="width:190px">{{ trans('lang.trs_price') }} {{ $currency ? '(' . $currency . ')' : '' }}</th><th style="width:150px">{{ trans('lang.trs_seats') }}</th><th style="width:50px"></th></tr></thead>
                                <tbody>
                                @foreach ($classes as $i => $c)
                                    <tr><td><input type="hidden" name="classes[{{ $i }}][key]" value="{{ $c['key'] ?? '' }}"><input type="text" class="form-control" name="classes[{{ $i }}][name]" maxlength="40" value="{{ $c['name'] ?? '' }}"></td>
                                        <td><input type="number" class="form-control" name="classes[{{ $i }}][price]" min="0" step="{{ $step }}" value="{{ $c['price'] ?? '' }}"></td>
                                        <td><input type="number" class="form-control" name="classes[{{ $i }}][seats]" min="1" max="500" step="1" value="{{ $c['seats'] ?? '' }}"></td>
                                        <td><a href="javascript:void(0)" class="tr-row-remove text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a></td></tr>
                                @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="tr_class_add"><i class="mdi mdi-plus"></i> {{ trans('lang.trs_class_add') }}</button>
                        </fieldset>
                        <fieldset>
                            <legend>{{ trans('lang.trs_times') }}</legend>
                            <p class="text-muted small">{{ trans('lang.trs_times_help') }}</p>
                            <table class="table table-bordered mb-2" id="tr_times">
                                <thead><tr><th style="width:150px">{{ trans('lang.trs_time') }}</th><th>{{ trans('lang.trs_days') }}</th><th style="width:50px"></th></tr></thead>
                                <tbody>
                                @foreach ($times as $i => $t)
                                    <tr><td><input type="time" class="form-control" name="times[{{ $i }}][time]" value="{{ $t['time'] ?? '' }}"></td>
                                        <td>@foreach (Travel::DAYS as $d)<span class="mr-2" style="white-space:nowrap"><input type="checkbox" id="tt_{{ $i }}_{{ $d }}" name="times[{{ $i }}][days][]" value="{{ $d }}" {{ in_array($d, (array)($t['days'] ?? []), true) ? 'checked' : '' }}><label for="tt_{{ $i }}_{{ $d }}">{{ trans('lang.trs_day_' . $d) }}</label></span>@endforeach</td>
                                        <td><a href="javascript:void(0)" class="tr-row-remove text-danger" title="{{ trans('lang.delete') }}"><i class="mdi mdi-delete"></i></a></td></tr>
                                @endforeach
                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="tr_time_add"><i class="mdi mdi-plus"></i> {{ trans('lang.trs_time_add') }}</button>
                        </fieldset>
                    </div></div>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary save-form-btn" id="tr_route_submit"><i class="fa fa-save"></i> {{ $route ? trans('lang.update') : trans('lang.save') }}</button>
                        <a href="{{ route('tr.routes') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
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
    /* User, 22 Dec: the departure and arrival places come from Google's suggestions (the company region's country); choosing one
       keeps its latitude / longitude and full address, and fills the city. Typed without a choice: refused while Maps works. */
    $(function () {
        var COUNTRY = {!! json_encode($countryIso) !!};
        ['from', 'to'].forEach(function (side) {
            var o = { input: '#tr_' + side + '_place', lat: '#tr_' + side + '_lat', lng: '#tr_' + side + '_lng', city: '#tr_' + side + '_city', zip: null,
                address: '#tr_' + side + '_address', useName: true, country: function () { return COUNTRY; },
                onPick: function () { $('#tr_' + side + '_address_text').text($('#tr_' + side + '_address').val() || ''); } };
            reAddressAutocomplete(o);
        });
        $('#tr_route_form').on('submit', function (e) {
            if (!reMapsReady) { return true; }
            var missing = ['from', 'to'].filter(function (side) { return $.trim($('#tr_' + side + '_place').val()) !== '' && !$('#tr_' + side + '_lat').val(); });
            if (missing.length) {
                e.preventDefault();
                alert({!! json_encode(trans('lang.trs_place_pick')) !!});
                $('#tr_' + missing[0] + '_place').focus();
                return false;
            }
        });
    });
    (function () {
        var DAYS = {!! json_encode(array_combine(Travel::DAYS, array_map(function ($d) { return trans('lang.trs_day_' . $d); }, Travel::DAYS))) !!};
        var DEL = '<a href="javascript:void(0)" class="tr-row-remove text-danger"><i class="mdi mdi-delete"></i></a>';
        $('#tr_class_add').on('click', function () {
            var i = Date.now();
            $('#tr_classes tbody').append('<tr><td><input type="hidden" name="classes[' + i + '][key]" value=""><input type="text" class="form-control" name="classes[' + i + '][name]" maxlength="40"></td>'
                + '<td><input type="number" class="form-control" name="classes[' + i + '][price]" min="0" step="{{ $step }}"></td>'
                + '<td><input type="number" class="form-control" name="classes[' + i + '][seats]" min="1" max="500" step="1"></td><td>' + DEL + '</td></tr>');
            $('#tr_classes tbody tr:last input[type=text]').focus();
        });
        $('#tr_time_add').on('click', function () {
            var i = Date.now(), days = '';
            Object.keys(DAYS).forEach(function (d) {
                days += '<span class="mr-2" style="white-space:nowrap"><input type="checkbox" id="tt_' + i + '_' + d + '" name="times[' + i + '][days][]" value="' + d + '"><label for="tt_' + i + '_' + d + '">' + $('<div>').text(DAYS[d]).html() + '</label></span>';
            });
            $('#tr_times tbody').append('<tr><td><input type="time" class="form-control" name="times[' + i + '][time]"></td><td>' + days + '</td><td>' + DEL + '</td></tr>');
        });
        $(document).on('click', '.tr-row-remove', function () { $(this).closest('tr').remove(); });
    })();
</script>
@endsection
