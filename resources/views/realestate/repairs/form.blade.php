@extends('layouts.app')
{{-- Real Estate RE5 repairs (D15, D26-D29): record a repair on a property the agency / owner manages: what, cost, done on, the
     invoice (photo or PDF, required), who paid it, optionally the tenant's report it answers. An agency's repair on an owner's
     property waits for the owner's approval, then it is taken from the owner's share of the next rents. --}}
@section('content')
@php
    use App\Services\RealEstateRepair as RR;
    $old = function ($k, $d = '') { return old($k, $d); };
    $inv = (string)$old('invoice');
    $inv = preg_match(RR::STORAGE, $inv) ? $inv : '';
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rrp_add')])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger" id="rrp_errors"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="card">
            <div class="card-body">
                @if (!$props)
                    <p class="text-muted" id="rrp_no_property">{{ trans('lang.rrp_no_property') }}</p>
                    <a href="{{ route($rp . 'repairs', ['tab' => 'repairs']) }}" class="btn btn-outline-secondary">{{ trans('lang.rrp_back') }}</a>
                @else
                <form method="POST" action="{{ route($rp . 'repairs.store') }}" id="rrp_form">@csrf
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="rrp_property">{{ trans('lang.re_property') }} <span class="text-danger">*</span></label>
                            <select class="form-control" id="rrp_property" name="propertyId" required>
                                @php $tp = $forTicket !== '' && isset($tickets[$forTicket]) ? (string)($tickets[$forTicket]['propertyId'] ?? '') : ''; @endphp
                                @foreach ($props as $pid => $p)<option value="{{ $pid }}" {{ (string)$old('propertyId', $tp) === (string)$pid ? 'selected' : '' }}>{{ $p['title'] ?? $pid }}@if (!empty($p['city'])) · {{ $p['city'] }}@endif</option>@endforeach
                            </select></div>
                        <div class="col-md-6 form-group"><label for="rrp_ticket">{{ trans('lang.rrp_for_report') }}</label>
                            <select class="form-control" id="rrp_ticket" name="ticketId">
                                <option value="">{{ trans('lang.rrp_no_report') }}</option>
                                @foreach ($tickets as $tid => $tk)<option value="{{ $tid }}" data-property="{{ $tk['propertyId'] ?? '' }}" {{ (string)$old('ticketId', $forTicket) === (string)$tid ? 'selected' : '' }}>{{ $tk['title'] ?? '' }} · {{ $tk['propertyTitle'] ?? '' }}</option>@endforeach
                            </select></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="rrp_title">{{ trans('lang.rrp_what') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rrp_title" name="title" maxlength="120" required value="{{ $old('title', $forTicket !== '' && isset($tickets[$forTicket]) ? ($tickets[$forTicket]['title'] ?? '') : '') }}"></div>
                        <div class="col-md-3 form-group"><label for="rrp_cost">{{ trans('lang.rrp_cost') }} ({{ $currency }}) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="rrp_cost" name="cost" min="0" step="any" required value="{{ $old('cost') }}"></div>
                        <div class="col-md-3 form-group"><label for="rrp_done">{{ trans('lang.rrp_done_on') }} <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="rrp_done" name="doneOn" required max="{{ now('UTC')->format('Y-m-d') }}" value="{{ $old('doneOn') }}"></div>
                    </div>
                    <div class="form-group"><label for="rrp_desc">{{ trans('lang.rrp_details') }}</label>
                        <textarea class="form-control" id="rrp_desc" name="description" rows="3" maxlength="2000">{{ $old('description') }}</textarea></div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>{{ trans('lang.rrp_paid_by') }} <span class="text-danger">*</span></label>
                            @foreach ($payers as $pb)
                                <div class="form-check"><input type="radio" class="form-check-input" name="paidBy" id="rrp_pb_{{ $pb }}" value="{{ $pb }}" {{ (string)$old('paidBy', $payers[0]) === $pb ? 'checked' : '' }}>
                                    <label class="form-check-label" for="rrp_pb_{{ $pb }}">{{ trans('lang.rrp_pay_' . $who['kind'] . '_' . $pb) }}</label></div>
                            @endforeach</div>
                        <div class="col-md-6 form-group rrp-one"><label for="rrp_invoice_file">{{ trans('lang.rrp_invoice') }} <span class="text-danger">*</span></label>
                            <input type="hidden" name="invoice" class="rrp-one-url" value="{{ $inv }}">
                            <div class="small mb-1" @if ($inv === '') style="display:none" @endif><a href="{{ $inv }}" target="_blank" rel="noopener" class="rrp-one-link"><i class="fa fa-paperclip"></i> {{ trans('lang.rrp_file_ok') }}</a></div>
                            <input type="file" class="form-control rrp-one-file" id="rrp_invoice_file" accept="image/jpeg,image/png,image/webp,application/pdf">
                            <div class="small text-muted">{{ trans('lang.rrp_invoice_help') }}</div>
                            <div class="small rrp-state"></div></div>
                    </div>
                    @if ($who['kind'] === 'agency')<p class="small text-muted" id="rrp_rule">{{ trans('lang.rrp_rule_agency') }}</p>@endif
                    <button type="submit" class="btn btn-primary" id="rrp_save">{{ trans('lang.rrp_save') }}</button>
                    <a href="{{ route($rp . 'repairs', ['tab' => 'repairs']) }}" class="btn btn-outline-secondary ml-2">{{ trans('lang.rrp_back') }}</a>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate.repairs._upload_script')
@endsection
