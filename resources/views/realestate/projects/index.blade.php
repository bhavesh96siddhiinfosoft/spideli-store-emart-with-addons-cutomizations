@extends('layouts.app')
{{-- Real Estate RE6 (D33-D36): the projects of an agency or of a property owner (an owner also sees the agencies' projects
     for them, and answers the ones waiting for them). Shared: $rp = route prefix (re. / reo.), $top = the header view. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateProjects as P;
    $sb = ['active' => 'badge-success', 'completed' => 'badge-primary', 'cancelled' => 'badge-secondary'];
    $ob = ['pending' => 'badge-warning', 'accepted' => 'badge-success', 'refused' => 'badge-danger'];
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rpj_menu')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header d-flex align-items-center" style="gap:8px;flex-wrap:wrap">
                <p class="mb-0 text-muted small" style="max-width:760px">{{ trans('lang.rpj_help_' . $who['kind']) }}</p>
                <a href="{{ route($rp . 'projects.create') }}" class="btn btn-primary ml-auto" id="rpj_add"><i class="fa fa-plus"></i> {{ trans('lang.rpj_add') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="rpj_rows">
                        <thead><tr><th>{{ trans('lang.rpj_project') }}</th><th>{{ trans('lang.rpj_progress') }}</th><th>{{ trans('lang.rpj_budget') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($rows as $id => $p)
                            @php $st = P::state($p); $os = P::ownerState($p); @endphp
                            <tr id="rpj_{{ $id }}">
                                <td><strong>{{ $p['title'] ?? '' }}</strong><div class="small text-muted">{{ $p['city'] ?? '' }}</div>
                                    @if (!$p['mine'])<div class="small text-muted">{{ trans('lang.rpj_by_agency') }}</div>@endif</td>
                                <td style="min-width:140px"><div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ (int)($p['progress'] ?? 0) }}%"></div></div><span class="small">{{ (int)($p['progress'] ?? 0) }} %@if (!empty($p['expectedEnd'])) · {{ trans('lang.rpj_expected', ['date' => $p['expectedEnd']]) }}@endif</span></td>
                                <td>{{ is_numeric($p['budget'] ?? null) ? RA::amount($p['budget'], $p['currency'] ?? '') : '-' }}</td>
                                <td><span class="badge {{ $sb[$st] }}">{{ trans('lang.rpj_status_' . $st) }}</span>
                                    @if ($os !== '' && $os !== 'accepted')<div><span class="badge {{ $ob[$os] }}">{{ trans(($who['kind'] === 'owner' && $os === 'pending') ? 'lang.rpj_waiting_you' : 'lang.rpj_owner_' . $os) }}</span></div>@endif</td>
                                <td><a href="{{ route($rp . 'projects.show', $id) }}" class="btn btn-sm {{ $who['kind'] === 'owner' && $os === 'pending' ? 'btn-warning' : 'btn-outline-primary' }}">{{ $who['kind'] === 'owner' && $os === 'pending' ? trans('lang.rpj_review') : trans('lang.rel_open') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted" id="rpj_none">{{ trans('lang.rpj_none') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
