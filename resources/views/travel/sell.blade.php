@extends('layouts.app')
{{-- Spideli Travel: the counter (T7: paid to the company at its counter, no Spideli commission). Choose a departure to come
     (default: today and the next 6 days), then the class and the passengers (up to 10, each gets the next number, T16). --}}
@section('content')
@php use App\Services\Travel; use App\Services\RealEstateAgency as RA; $pax = array_values((array)old('passengers', [['name' => '', 'phone' => '']])); @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_counter')])
    <div class="container-fluid">
        @if ($dep)
            <div class="card" id="tr_sell_box"><div class="card-body">
                <h4 class="mb-1">{{ Travel::place($dep['from'] ?? []) }} → {{ Travel::place($dep['to'] ?? []) }}</h4>
                <p class="text-muted">{{ $dep['date'] ?? '' }} <strong>{{ $dep['time'] ?? '' }}</strong> · <a href="{{ route('tr.sell', ['from' => $from, 'to' => $to]) }}">{{ trans('lang.trs_other_departure') }}</a></p>
                <form method="POST" action="{{ route('tr.sell.save') }}" id="tr_sell_form">
                    @csrf
                    <input type="hidden" name="departureId" value="{{ $dep['id'] }}">
                    <div class="form-group"><label>{{ trans('lang.trs_class') }}</label><div>
                        @foreach ((array)($dep['classes'] ?? []) as $i => $c)
                            @php $left = Travel::classOf($dep, $c['key'] ?? '')[1]; @endphp
                            <span class="mr-3" style="white-space:nowrap"><input type="radio" name="classKey" id="sc_{{ $c['key'] }}" value="{{ $c['key'] }}" data-price="{{ $c['price'] }}" {{ $left < 1 ? 'disabled' : '' }} {{ old('classKey', $i === 0 ? ($c['key'] ?? '') : '') === ($c['key'] ?? '') && $left > 0 ? 'checked' : '' }}>
                                <label for="sc_{{ $c['key'] }}">{{ $c['name'] ?? '' }} · {{ RA::amount($c['price'] ?? 0, $dep['currency'] ?? '') }} · {{ trans('lang.trs_n_left', ['n' => $left]) }}</label></span>
                        @endforeach
                    </div></div>
                    <table class="table table-bordered mb-2" id="tr_pax">
                        <thead><tr><th>{{ trans('lang.trs_passenger_name') }}</th><th style="width:240px">{{ trans('lang.phone') }}</th><th style="width:50px"></th></tr></thead>
                        <tbody>
                        @foreach ($pax as $i => $p)
                            <tr><td><input type="text" class="form-control" name="passengers[{{ $i }}][name]" maxlength="80" value="{{ $p['name'] ?? '' }}" {{ $i === 0 ? 'required autofocus' : '' }}></td>
                                <td><input type="text" class="form-control" name="passengers[{{ $i }}][phone]" maxlength="20" value="{{ $p['phone'] ?? '' }}"></td>
                                <td><a href="javascript:void(0)" class="tr-row-remove text-danger"><i class="mdi mdi-delete"></i></a></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="tr_pax_add"><i class="mdi mdi-account-plus"></i> {{ trans('lang.trs_passenger_add') }}</button>
                    <div class="d-flex align-items-center" style="gap:16px">
                        <button type="submit" class="btn btn-success"><i class="mdi mdi-ticket"></i> {{ trans('lang.trs_sell_confirm') }}</button>
                        <span class="h5 mb-0">{{ trans('lang.trs_to_pay') }}: <span id="tr_total"></span> {{ $dep['currency'] ?? '' }}</span>
                    </div>
                    <p class="small text-muted mt-2 mb-0">{{ trans('lang.trs_counter_help') }}</p>
                </form>
            </div></div>
        @endif
        <div class="card"><div class="card-body">
            <form method="GET" action="{{ route('tr.sell') }}" class="form-inline mb-3" style="gap:8px">
                <label for="sf_from">{{ trans('lang.trs_from_date') }}</label><input type="date" class="form-control" id="sf_from" name="from" value="{{ $from }}">
                <label for="sf_to">{{ trans('lang.trs_to_date') }}</label><input type="date" class="form-control" id="sf_to" name="to" value="{{ $to }}">
                <button type="submit" class="btn btn-primary">{{ trans('lang.trs_show') }}</button>
            </form>
            <div class="table-responsive">
                <table class="display table table-hover table-striped table-bordered mb-0" id="tr_sell_departures" width="100%">
                    <thead><tr><th>{{ trans('lang.trs_departure') }}</th><th>{{ trans('lang.trs_route') }}</th><th class="no-sort">{{ trans('lang.trs_seats_left') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $id => $d)
                        <tr class="{{ $dep && $dep['id'] === $id ? 'table-active' : '' }}"><td>{{ $d['date'] ?? '' }} <strong>{{ $d['time'] ?? '' }}</strong></td><td>{{ Travel::place($d['from'] ?? []) }} → {{ Travel::place($d['to'] ?? []) }}</td>
                            <td class="tr-seats">@foreach ((array)($d['classes'] ?? []) as $c)<span>{{ $c['name'] ?? '' }}: {{ Travel::classOf($d, $c['key'] ?? '')[1] }}</span>@endforeach</td>
                            <td><a href="{{ route('tr.sell', ['departure' => $id, 'from' => $from, 'to' => $to]) }}" class="btn btn-sm btn-success">{{ trans('lang.trs_sell') }}</a></td></tr>
                    @empty
                        <tr class="tr-empty"><td colspan="4" class="text-muted">{{ trans('lang.trs_no_departures') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
@include('travel._datatable')
<script>$(function () { trDataTable('#tr_sell_departures', { order: [[0, 'asc']] }); });</script>
<script>
    (function () {
        var max = {{ Travel::MAX_PASSENGERS }};
        function total() {
            var price = parseFloat($('input[name=classKey]:checked').data('price')) || 0;
            var n = $('#tr_pax tbody tr').filter(function () { return $(this).find('input[type=text]:first').val().trim() !== ''; }).length;
            $('#tr_total').text((price * n).toLocaleString());
        }
        $('#tr_pax_add').on('click', function () {
            if ($('#tr_pax tbody tr').length >= max) { return; }
            var i = Date.now();
            $('#tr_pax tbody').append('<tr><td><input type="text" class="form-control" name="passengers[' + i + '][name]" maxlength="80"></td><td><input type="text" class="form-control" name="passengers[' + i + '][phone]" maxlength="20"></td>'
                + '<td><a href="javascript:void(0)" class="tr-row-remove text-danger"><i class="mdi mdi-delete"></i></a></td></tr>');
            $('#tr_pax tbody tr:last input:first').focus();
        });
        $(document).on('click', '.tr-row-remove', function () { if ($('#tr_pax tbody tr').length > 1) { $(this).closest('tr').remove(); total(); } });
        $(document).on('input change', '#tr_sell_form input', total);
        total();
    })();
</script>
@endsection
