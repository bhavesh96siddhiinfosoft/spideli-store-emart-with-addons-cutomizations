@extends('layouts.app')
{{-- Real Estate RE5 repairs (R11; D26-D29): the tenants' reports and the repairs, for an agency or a property owner. Shared:
     $rp = route prefix (re. / reo.), $top = the header view. An owner also sees, read-only, the agency's ones on their
     properties, and the agency's repairs waiting for their approval come first. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateRepair as RR;
    $tb = ['open' => 'badge-warning', 'in_progress' => 'badge-info', 'solved' => 'badge-success', 'closed' => 'badge-secondary'];
    $rb = ['waiting_owner' => 'badge-warning', 'approved' => 'badge-info', 'refused' => 'badge-danger', 'settled' => 'badge-success', 'recorded' => 'badge-light'];
    $openCount = count(array_filter($tickets, function ($t) { return $t['mine'] && in_array(RR::ticketState($t), RR::TICKET_OPEN, true); }));
    $toApprove = $who['kind'] === 'owner' ? count(array_filter($repairs, function ($r) { return RR::repairState($r) === 'waiting_owner'; })) : 0;
    $day = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone(config('app.timezone')))->format('d M Y') : ''; };
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rrp_menu')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center flex-wrap" style="gap:8px">
                    <p class="mb-0 text-muted small" style="max-width:760px">{{ trans('lang.rrp_help_' . $who['kind']) }}</p>
                    <a href="{{ route($rp . 'repairs.create') }}" class="btn btn-primary ml-auto" id="rrp_add"><i class="fa fa-plus"></i> {{ trans('lang.rrp_add') }}</a>
                </div>
                <ul class="nav nav-tabs mt-3" id="rrp_tabs">
                    <li class="nav-item"><a class="nav-link {{ $tab === 'tickets' ? 'active' : '' }}" href="{{ route($rp . 'repairs') }}">{{ trans('lang.rrp_reports') }} @if ($openCount)<span class="badge badge-warning">{{ $openCount }}</span>@endif</a></li>
                    <li class="nav-item"><a class="nav-link {{ $tab === 'repairs' ? 'active' : '' }}" href="{{ route($rp . 'repairs', ['tab' => 'repairs']) }}">{{ trans('lang.rrp_repairs') }} @if ($toApprove)<span class="badge badge-warning" id="rrp_to_approve">{{ $toApprove }} {{ trans('lang.rrp_to_approve') }}</span>@endif</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                @if ($tab === 'tickets')
                    <table class="table table-bordered table-hover mb-0" id="rrp_tickets">
                        <thead><tr><th>{{ trans('lang.rrp_subject') }}</th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.rel_tenant') }}</th><th>{{ trans('lang.status') }}</th><th>{{ trans('lang.rrp_reported') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($tickets as $id => $t)
                            @php $st = RR::ticketState($t); @endphp
                            <tr id="rtk_{{ $id }}">
                                <td><strong>{{ $t['title'] ?? '' }}</strong><div class="small text-muted">{{ trans('lang.rrp_kind_' . (($t['kind'] ?? '') === 'complaint' ? 'complaint' : 'repair')) }}@if (($t['urgency'] ?? '') === 'urgent') · <span class="text-danger font-weight-bold">{{ trans('lang.rrp_urgent') }}</span>@endif</div>
                                    @if (!$t['mine'])<div class="small text-muted">{{ trans('lang.rel_by_agency') }}</div>@endif</td>
                                <td>{{ $t['propertyTitle'] ?? '' }}</td>
                                <td>{{ $t['tenantName'] ?? '' }}</td>
                                <td><span class="badge {{ $tb[$st] }}">{{ trans('lang.rrp_st_' . $st) }}</span></td>
                                <td class="small">{{ $day($t['createdAt'] ?? null) }}<div class="text-muted">{{ trans('lang.rrp_n_messages', ['n' => count((array)($t['messages'] ?? []))]) }}</div></td>
                                <td><a href="{{ route($rp . 'repairs.ticket', $id) }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.rel_open') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted" id="rrp_no_tickets">{{ trans('lang.rrp_no_tickets') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @else
                    <table class="table table-bordered table-hover mb-0" id="rrp_repairs">
                        <thead><tr><th>{{ trans('lang.rrp_repair') }}</th><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.rrp_cost') }}</th><th>{{ trans('lang.rrp_paid_by') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($repairs as $id => $r)
                            @php $st = RR::repairState($r); $cur = (string)($r['currency'] ?? ''); @endphp
                            <tr id="rrp_{{ $id }}">
                                <td><strong>{{ $r['title'] ?? '' }}</strong><div class="small text-muted">{{ $r['doneOn'] ?? '' }}</div>@if (!$r['mine'])<div class="small text-muted">{{ trans('lang.rrp_by_your_agency') }}</div>@endif</td>
                                <td>{{ $r['propertyTitle'] ?? '' }}</td>
                                <td>{{ RA::amount($r['cost'] ?? 0, $cur) }}@if ($st === 'approved')<div class="small text-muted">{{ trans('lang.rrp_left', ['amount' => RA::amount($r['remaining'] ?? 0, $cur)]) }}</div>@endif</td>
                                <td>{{ trans('lang.rrp_by_' . (in_array($r['paidBy'] ?? '', RR::PAID_BY, true) ? $r['paidBy'] : 'owner')) }}</td>
                                <td><span class="badge {{ $rb[$st] }}">{{ trans('lang.rrp_rst_' . $st) }}</span></td>
                                <td><a href="{{ route($rp . 'repairs.show', $id) }}" class="btn btn-sm {{ $who['kind'] === 'owner' && $st === 'waiting_owner' ? 'btn-warning' : 'btn-outline-primary' }}">{{ $who['kind'] === 'owner' && $st === 'waiting_owner' ? trans('lang.rrp_review') : trans('lang.rel_open') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted" id="rrp_no_repairs">{{ trans('lang.rrp_no_repairs') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
