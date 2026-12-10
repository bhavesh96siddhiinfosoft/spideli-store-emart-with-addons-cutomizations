@extends('layouts.app')
{{-- Real Estate RE9 (D17; D30-D32): the agency's monthly report for its owner, any past month: its properties and how many are
     rented, the estimates answered, what it owes Spideli, the rents of its properties paid in the month and their parts, the
     rents still to pay. Print / PDF (the browser). --}}
@section('content')
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.rst_agency_menu')])
    <div class="container-fluid">
        <div class="card rst-no-print">
            <div class="card-body">
                <form method="GET" action="{{ route('re.reports') }}" class="form-inline" id="rst_filter" style="gap:8px">
                    <label class="mb-0" for="rst_month">{{ trans('lang.rel_month') }}</label>
                    <select name="month" id="rst_month" class="form-control" onchange="this.form.submit()">@foreach ($months as $m)<option value="{{ $m }}" {{ ($data['month'] ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
                    @if ($data)<button type="button" class="btn btn-outline-secondary" onclick="window.print()" id="rst_print"><i class="mdi mdi-printer"></i> {{ trans('lang.rst_print') }}</button>@endif
                </form>
            </div>
        </div>
        @if ($data)
            <div class="card" id="rst_statement">
                <div class="card-body">
                    <h4 class="mb-1">{{ trans('lang.rst_agency_title', ['name' => $name]) }}</h4>
                    <p class="text-muted mb-3">{{ trans('lang.rst_month_of', ['month' => $data['month']]) }} · {{ trans('lang.rst_basis') }}</p>
                    @include('realestate.statements._lines', ['data' => $data, 'kind' => 'agency'])
                </div>
            </div>
        @endif
    </div>
</div>
<style>@media print { .rst-no-print, .left-sidebar, .topbar, .page-titles, footer, .alert { display: none !important; } .page-wrapper { margin: 0 !important; padding-top: 0 !important; } #rst_statement { border: 0 !important; box-shadow: none !important; } }</style>
@endsection
