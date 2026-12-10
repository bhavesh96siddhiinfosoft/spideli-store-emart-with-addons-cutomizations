@extends('layouts.app')
{{-- Real Estate RE5 (client's answers 10 Dec): the leases of an agency or of a property owner, open ones first, with the
     rents to follow. Shared: $rp = route prefix (re. / reo.), $top = the header view. An owner also sees, read-only, the
     leases an agency made on the properties it manages for them. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateLease as L;
    $badge = ['pending' => 'badge-warning', 'active' => 'badge-success', 'refused' => 'badge-danger', 'ended' => 'badge-secondary', 'cancelled' => 'badge-light'];
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rel_menu')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex align-items-center" style="gap:8px;flex-wrap:wrap">
                <p class="mb-0 text-muted small" style="max-width:760px">{{ trans('lang.rel_help') }}</p>
                <a href="{{ route($rp . 'leases.create') }}" class="btn btn-primary ml-auto" id="rel_add"><i class="fa fa-plus"></i> {{ trans('lang.rel_add') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="rel_rows">
                        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.rel_tenant') }}</th><th>{{ trans('lang.rel_monthly') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.rel_rents') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $l)
                            @php $st = L::leaseState($l); $cur = (string)($l['currency'] ?? ''); @endphp
                            <tr id="rel_{{ $id }}">
                                <td>{{ $l['propertyTitle'] ?? '' }}@if (!$l['mine'])<div class="small text-muted">{{ trans('lang.rel_by_agency') }}</div>@endif</td>
                                <td>{{ $l['tenantName'] ?? '' }}</td>
                                <td>{{ RA::amount((float)($l['rent'] ?? 0) + (float)($l['charges'] ?? 0), $cur) }}<div class="small text-muted">{{ trans('lang.rel_due_day', ['day' => max(1, min(28, (int)($l['dueDay'] ?? 1)))]) }}</div></td>
                                <td><span class="badge {{ $badge[$st] }}">{{ trans('lang.rel_status_' . $st) }}</span></td>
                                <td>@if ($l['late'])<span class="badge badge-danger">{{ $l['late'] }} {{ trans('lang.rel_rent_late') }}</span>@endif
                                    @if ($l['declared'])<span class="badge badge-info">{{ $l['declared'] }} {{ trans('lang.rel_rent_declared') }}</span>@endif
                                    @if (!$l['late'] && !$l['declared'] && $l['unpaid'])<span class="badge badge-warning">{{ $l['unpaid'] }} {{ trans('lang.rel_rent_due') }}</span>@endif</td>
                                <td><a href="{{ route($rp . 'leases.show', $id) }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.rel_open') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted" id="rel_none">{{ trans('lang.rel_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
