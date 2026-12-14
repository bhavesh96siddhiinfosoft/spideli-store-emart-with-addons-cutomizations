@extends('layouts.app')
{{-- F11 phase 3: the PDF reports the finance company sent to its holders (added on each fund's page). --}}
@section('content')
@php extract(\App\Services\PartnerFinance::viewHelpers()); @endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pf_reports')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            <p class="text-muted small">{{ trans('lang.pf_reports_help') }}</p>
            <div class="table-responsive"><table class="table table-bordered mb-0" id="pf_reports">
                <thead><tr><th>{{ trans('lang.date') }}</th><th>{{ trans('lang.pi_customer') }}</th><th>{{ trans('lang.pf_fund') }}</th><th>{{ trans('lang.pi_doc_title') }}</th><th>{{ trans('lang.pf_period') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($rows as $id => $r)
                    <tr><td>{{ $piDay($r['createdAt'] ?? null) }}</td><td>{{ $names[$r['userId'] ?? ''] ?? '' }}</td><td>{{ $funds[$r['fundId'] ?? '']['name'] ?? '' }}</td>
                        <td>{{ $r['title'] ?? '' }}</td><td>{{ $r['period'] ?? '' }}</td>
                        <td><a href="{{ route('partner.finance.reports.file', $id) }}" target="_blank" rel="noopener">{{ trans('lang.view') }}</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ trans('lang.pf_no_reports') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
@endsection
