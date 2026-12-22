@extends('layouts.app')
{{-- Spideli Travel: the company's routes (owner; T4 direct only): classes with price and seats (T16), repeating times (T5).
     Departures are made from them for the days ahead (the region's setting) once the company is approved.
     User, 22 Dec: a DataTable as the store's other lists: filters (on sale, from, to), tick boxes with "Delete all", the
     on-sale switch, and the actions (edit, its departures, delete; a route with tickets still to honour is kept). --}}
@section('content')
@php
    use App\Services\Travel; use App\Services\RealEstateAgency as RA;
    $dayName = function ($d) { return trans('lang.trs_day_' . $d); };
    $fromCities = []; $toCities = [];
    foreach ($routes as $r) {
        if (($c = trim((string)($r['from']['city'] ?? ''))) !== '') { $fromCities[mb_strtolower($c)] = $c; }
        if (($c = trim((string)($r['to']['city'] ?? ''))) !== '') { $toCities[mb_strtolower($c)] = $c; }
    }
    ksort($fromCities); ksort($toCities);
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_routes')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs align-items-end card-header-tabs w-100">
                    <li class="nav-item active"><a class="nav-link" href="{{ route('tr.routes') }}"><i class="fa fa-list mr-2"></i>{{ trans('lang.trs_routes') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('tr.routes.create') }}" id="tr_route_add"><i class="fa fa-plus mr-2"></i>{{ trans('lang.trs_route_add') }}</a></li>
                </ul>
            </div>
            <div class="card-body">
                <p class="text-muted">{{ trans('lang.trs_routes_help') }}</p>
                <div class="tr-dt-filters" id="tr_routes_filters">
                    <select class="form-control" id="trf_status" aria-label="{{ trans('lang.status') }}">
                        <option value="">{{ trans('lang.status') }}: {{ trans('lang.all') }}</option>
                        <option value="on">{{ trans('lang.trs_route_on') }}</option>
                        <option value="off">{{ trans('lang.trs_route_off') }}</option>
                    </select>
                    <select class="form-control" id="trf_from" aria-label="{{ trans('lang.trs_from_city') }}">
                        <option value="">{{ trans('lang.trs_from_city') }}: {{ trans('lang.all') }}</option>
                        @foreach ($fromCities as $k => $c)<option value="{{ $k }}">{{ $c }}</option>@endforeach
                    </select>
                    <select class="form-control" id="trf_to" aria-label="{{ trans('lang.trs_to_city') }}">
                        <option value="">{{ trans('lang.trs_to_city') }}: {{ trans('lang.all') }}</option>
                        @foreach ($toCities as $k => $c)<option value="{{ $k }}">{{ $c }}</option>@endforeach
                    </select>
                </div>
                <div class="table-responsive m-t-10">
                    <table class="display table table-hover table-striped table-bordered" id="tr_routes" width="100%">
                        <thead><tr>
                            <th class="delete-all no-sort"><input type="checkbox" class="checkbox_is_check" id="tr_routes_all"><label class="col-3 control-label" for="tr_routes_all">
                                <a id="tr_routes_delete" class="do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete"></i> {{ trans('lang.all') }}</a></label></th>
                            <th>{{ trans('lang.trs_route') }}</th><th class="no-sort">{{ trans('lang.trs_classes') }}</th><th class="no-sort">{{ trans('lang.trs_times') }}</th>
                            <th>{{ trans('lang.trs_duration') }}</th><th>{{ trans('lang.status') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($routes as $id => $r)
                            @php
                                $on = ($r['active'] ?? false) === true;
                                $cur = $r['currency'] ?? $currency;
                                $groups = [];
                                foreach ((array)($r['times'] ?? []) as $t) {
                                    $days = array_values(array_intersect(Travel::DAYS, (array)($t['days'] ?? [])));
                                    $label = (!$days || count($days) === 7) ? trans('lang.trs_every_day') : implode(', ', array_map($dayName, $days));
                                    $groups[$label][] = (string)($t['time'] ?? '');
                                }
                                $min = (int)($r['durationMin'] ?? 0);
                            @endphp
                            <tr data-status="{{ $on ? 'on' : 'off' }}" data-from="{{ mb_strtolower(trim((string)($r['from']['city'] ?? ''))) }}" data-to="{{ mb_strtolower(trim((string)($r['to']['city'] ?? ''))) }}">
                                <td class="delete-all"><input type="checkbox" id="tr_rt_{{ $id }}" class="tr-tick checkbox_is_check" value="{{ $id }}"><label class="col-3 control-label" for="tr_rt_{{ $id }}"></label></td>
                                <td class="tr-route-cell" data-order="{{ Travel::place($r['from'] ?? []) }} {{ Travel::place($r['to'] ?? []) }}">
                                    @foreach (['from' => 'text-success', 'to' => 'text-danger'] as $side => $color)
                                        <div class="tr-end"><i class="mdi mdi-map-marker {{ $color }}"></i>
                                            <div><a href="{{ route('tr.routes.edit', $id) }}"><strong>{{ $r[$side]['city'] ?? '' }}</strong></a>
                                                @if (!empty($r[$side]['place']))<small>{{ $r[$side]['place'] }}</small>@endif</div></div>
                                    @endforeach
                                </td>
                                <td>@foreach ((array)($r['classes'] ?? []) as $c)
                                        <div class="tr-class-line"><span class="tr-class-name">{{ $c['name'] ?? '' }}</span> · {{ RA::amount($c['price'] ?? 0, $cur) }} · <span class="text-muted">{{ trans('lang.trs_n_seats', ['n' => (int)($c['seats'] ?? 0)]) }}</span></div>
                                    @endforeach</td>
                                <td>@foreach ($groups as $label => $list)
                                        <div>@foreach ($list as $tm)<span class="tr-time-chip">{{ $tm }}</span>@endforeach<span class="tr-time-days">{{ $label }}</span></div>
                                    @endforeach</td>
                                <td class="tr-duration" data-order="{{ $min }}">@if ($min > 0)<i class="mdi mdi-clock-outline text-muted"></i> {{ intdiv($min, 60) }} h{{ $min % 60 ? ' ' . ($min % 60) . ' min' : '' }}@else — @endif</td>
                                <td data-order="{{ $on ? 1 : 0 }}">
                                    <label class="switch mb-0" data-toggle="tooltip" title="{{ $on ? trans('lang.trs_route_take_off') : trans('lang.trs_route_put_on') }}">
                                        <input type="checkbox" class="tr-route-toggle" {{ $on ? 'checked' : '' }} data-url="{{ route('tr.routes.active', $id) }}"
                                            data-confirm="{{ $on ? trans('lang.trs_route_off_confirm') : trans('lang.trs_route_on_confirm') }}" aria-label="{{ trans('lang.status') }}">
                                        <span class="slider round"></span></label>
                                    <div class="small {{ $on ? 'text-success' : 'text-muted' }}">{{ $on ? trans('lang.trs_route_on') : trans('lang.trs_route_off') }}</div>
                                </td>
                                <td><span class="action-btn">
                                    <a href="{{ route('tr.routes.edit', $id) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="fa fa-edit"></i></a>
                                    <a href="{{ route('tr.departures', ['route' => $id]) }}" data-toggle="tooltip" title="{{ trans('lang.trs_departures') }}"><i class="mdi mdi-calendar-clock"></i></a>
                                    <a href="javascript:void(0)" class="do_not_delete tr-route-delete" data-id="{{ $id }}" data-toggle="tooltip" title="{{ trans('lang.delete') }}"><i class="fa fa-trash"></i></a>
                                </span></td>
                            </tr>
                        @empty
                            <tr class="tr-empty"><td colspan="7" class="text-muted">{{ trans('lang.trs_no_routes_yet') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<form method="POST" action="{{ route('tr.routes.delete') }}" id="tr_routes_delete_form" class="d-none">@csrf</form>
<form method="POST" action="" id="tr_route_active_form" class="d-none">@csrf<input type="hidden" name="active" value=""></form>
@endsection
@section('scripts')
@include('travel._datatable')
<script>
    $(function () {
        $.fn.dataTable.ext.search.push(function (settings, data, index) {
            if (settings.nTable.id !== 'tr_routes') { return true; }
            var row = $(settings.aoData[index].nTr), s = $('#trf_status').val(), f = $('#trf_from').val(), t = $('#trf_to').val();
            return (!s || row.data('status') === s) && (!f || String(row.data('from')) === f) && (!t || String(row.data('to')) === t);
        });
        var dt = trDataTable('#tr_routes', { order: [[1, 'asc']], tick: { all: '#tr_routes_all', link: '#tr_routes_delete', form: '#tr_routes_delete_form',
            none: {!! json_encode(trans('lang.please_select_any_one_record')) !!}, confirm: {!! json_encode(trans('lang.trs_routes_delete_confirm')) !!} } });
        $('#tr_routes_filters select').on('change', function () { if (dt) { dt.draw(); } });
        $(document).on('click', '.tr-route-delete', function () {
            if (confirm({!! json_encode(trans('lang.trs_route_delete_confirm')) !!})) { trPostIds('#tr_routes_delete_form', [$(this).data('id')]); }
        });
        $(document).on('change', '.tr-route-toggle', function () {
            var $c = $(this);
            if (!confirm($c.data('confirm'))) { $c.prop('checked', !$c.prop('checked')); return; }
            var $f = $('#tr_route_active_form');
            $f.attr('action', $c.data('url')).find('input[name=active]').val($c.prop('checked') ? '1' : '0');
            $f[0].submit();
        });
    });
</script>
@endsection
