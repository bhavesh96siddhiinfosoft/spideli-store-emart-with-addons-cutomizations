@extends('layouts.app')
{{-- F11 phase 3: the finance company's own securities, IPOs or stock collections (the admin's content kinds; the fields
     come from the admin's schema). Published ones show in the app at once. --}}
@section('content')
@php use App\Services\PartnerFinance as PF; @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pf_kind_' . $kind)])
    <div class="container-fluid">
        <div class="card"><div class="card-header d-flex justify-content-between align-items-center">
            <div><h4 class="mb-1">{{ trans('lang.pf_kind_' . $kind) }}</h4><p class="mb-0 text-muted small">{{ trans('lang.pf_kind_help_' . $kind) }}</p></div>
            <a href="{{ route('partner.finance.content.create', $kind) }}" class="btn btn-primary" id="pf_new_content"><i class="fa fa-plus"></i> {{ trans('lang.pf_add') }}</a>
        </div><div class="card-body"><div class="table-responsive">
            @if ($schema)
            <table class="table table-bordered mb-0" id="pf_content">
                <thead><tr>@foreach ($schema['columns'] as $c)<th>{{ \Illuminate\Support\Facades\Lang::has('lang.pf_f_' . $c) ? trans('lang.pf_f_' . $c) : ($schema['fields'][$c][1] ?? $c) }}</th>@endforeach<th>{{ trans('lang.pi_published') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $id => $r)
                    <tr>@foreach ($schema['columns'] as $c)<td>{{ ($schema['fields'][$c][0] ?? '') === 'select' ? ($schema['fields'][$c]['options'][$r[$c] ?? ''] ?? PF::show($r[$c] ?? '')) : PF::show($r[$c] ?? '') }}</td>@endforeach
                        <td>{{ !empty($r['published']) ? '✓' : '' }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('partner.finance.content.edit', [$kind, $id]) }}">{{ trans('lang.pi_edit') }}</a></td></tr>
                @empty
                    <tr><td colspan="{{ count($schema['columns']) + 2 }}" class="text-muted">{{ trans('lang.pf_no_content') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            @endif
        </div></div></div>
    </div>
</div>
@endsection
