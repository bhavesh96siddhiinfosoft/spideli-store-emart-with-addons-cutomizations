@extends('layouts.app')
{{-- Real Estate RE5 repairs (D26-D29): one repair: what, cost, invoice, who paid, the report it answers, its state and what was
     taken from which rents; for the property's owner, while it waits: Approve / Refuse (reason). --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateRepair as RR;
    $st = RR::repairState($r);
    $cur = (string)($r['currency'] ?? '');
    $rb = ['waiting_owner' => 'badge-warning', 'approved' => 'badge-info', 'refused' => 'badge-danger', 'settled' => 'badge-success', 'recorded' => 'badge-light'];
    $paidBy = in_array($r['paidBy'] ?? '', RR::PAID_BY, true) ? $r['paidBy'] : 'owner';
    $isOwner = $who['kind'] === 'owner' && (string)($r['ownerId'] ?? '') === App\Services\RealEstateLease::whoId($who);
    $day = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone(config('app.timezone')))->format('d M Y') : ''; };
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rrp_repair')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="mb-0">{{ $r['title'] ?? '' }}</h4>
                        <span class="badge {{ $rb[$st] }}" id="rrp_rstatus">{{ trans('lang.rrp_rst_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <dl class="row small mb-0" id="rrp_info">
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.re_property') }}</dt><dd class="col-7">{{ $r['propertyTitle'] ?? '' }}</dd>
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rrp_cost') }}</dt><dd class="col-7 font-weight-bold" id="rrp_cost_v">{{ RA::amount($r['cost'] ?? 0, $cur) }}</dd>
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rrp_paid_by') }}</dt><dd class="col-7">{{ trans('lang.rrp_by_' . $paidBy) }}</dd>
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rrp_done_on') }}</dt><dd class="col-7">{{ $r['doneOn'] ?? '' }}</dd>
                            @if ($st === 'approved')<dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rrp_still') }}</dt><dd class="col-7" id="rrp_remaining">{{ RA::amount($r['remaining'] ?? 0, $cur) }}</dd>@endif
                        </dl>
                        @if (!empty($r['description']))<p class="small mt-2 mb-0" style="white-space:pre-line">{{ $r['description'] }}</p>@endif
                        <div class="mt-3">
                            @if (!empty($r['invoice']['url']) && preg_match(RR::STORAGE, (string)$r['invoice']['url']))<a href="{{ $r['invoice']['url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" id="rrp_invoice_link"><i class="fa fa-paperclip"></i> {{ trans('lang.rrp_invoice') }}</a>@endif
                            @if (preg_match(RA::ID, (string)($r['ticketId'] ?? '')))<a href="{{ route($rp . 'repairs.ticket', $r['ticketId']) }}" class="btn btn-sm btn-outline-secondary">{{ trans('lang.rrp_see_report') }}</a>@endif
                        </div>
                        <p class="small text-muted mt-3 mb-0" id="rrp_rule_text">{{ trans('lang.rrp_state_' . $st) }}</p>
                        @if (!empty($r['ownerAnswer']) && is_array($r['ownerAnswer']))<p class="small mt-2 mb-0" id="rrp_owner_answer">{{ trans('lang.rrp_owner_answered', ['date' => $day($r['ownerAnswer']['at'] ?? null)]) }}@if (!empty($r['ownerAnswer']['note'])): <span style="white-space:pre-line">{{ $r['ownerAnswer']['note'] }}</span>@endif</p>@endif
                        @if ($isOwner && $st === 'waiting_owner')
                            <div class="mt-3 p-3 border rounded" id="rrp_approve_box">
                                <p class="small mb-2">{{ trans('lang.rrp_approve_help', ['amount' => RA::amount($r['cost'] ?? 0, $cur)]) }}</p>
                                <form method="POST" action="{{ route('reo.repairs.owner', $r['id']) }}" id="rrp_owner_form">@csrf
                                    <input type="text" class="form-control form-control-sm mb-2" name="note" maxlength="300" placeholder="{{ trans('lang.rrp_note_ph') }}">
                                    <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success" onclick="return confirm({{ json_encode(trans('lang.rrp_approve_confirm')) }})">{{ trans('lang.rrp_approve') }}</button>
                                    <button type="submit" name="decision" value="refuse" class="btn btn-sm btn-outline-danger">{{ trans('lang.rrp_refuse') }}</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rrp_taken') }}</h4></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0" id="rrp_deductions">
                            <thead><tr><th>{{ trans('lang.rel_month') }}</th><th>{{ trans('lang.rel_amount') }}</th><th>{{ trans('lang.rrp_how') }}</th><th>{{ trans('lang.rrp_on') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($r['deductions'] ?? []) as $d)
                                <tr><td>{{ $d['period'] ?? '' }}</td><td>{{ RA::amount($d['amount'] ?? 0, $cur) }}</td><td>{{ trans(($d['via'] ?? '') === 'outside' ? 'lang.rrp_via_outside' : 'lang.rrp_via_spideli') }}</td><td class="small">{{ $day($d['at'] ?? null) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.rrp_nothing_taken') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <a href="{{ route($rp . 'repairs', ['tab' => 'repairs']) }}" class="btn btn-outline-secondary mb-4">{{ trans('lang.rrp_back') }}</a>
    </div>
</div>
@endsection
