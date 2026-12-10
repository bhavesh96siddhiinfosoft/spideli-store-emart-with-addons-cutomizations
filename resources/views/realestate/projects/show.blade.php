@extends('layouts.app')
{{-- Real Estate RE6 (D18 / D19; D33-D36): one project. The owner of an agency's project accepts or refuses it while it waits,
     and sees everything read-only (the budget and the spending too). The manager: the status; the stages (add one, post an
     update: progress %, note, photos); the spending (with invoices); the pre-sale units (add one, mark sold) and the clients'
     reservations from spideli.com (confirm with the deposit paid outside Spideli, refuse, cancel). --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateProjects as P;
    $st = P::state($p); $os = P::ownerState($p); $cur = (string)($p['currency'] ?? ''); $mine = $p['mine'];
    $active = $st === 'active';
    $photos = function ($list) { return array_values(array_filter((array)$list, function ($u) { return is_string($u) && preg_match(P::STORAGE, $u); })); };
    $sb = ['active' => 'badge-success', 'completed' => 'badge-primary', 'cancelled' => 'badge-secondary'];
    $ub = ['available' => 'badge-success', 'reserved' => 'badge-warning', 'sold' => 'badge-secondary'];
    $rb = ['requested' => 'badge-warning', 'confirmed' => 'badge-success', 'refused' => 'badge-danger', 'cancelled' => 'badge-light'];
    $left = is_numeric($p['budget'] ?? null) ? (float)$p['budget'] - $p['spent'] : null;
    $stageNames = array_column((array)($p['stages'] ?? []), 'title', 'id');
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rpj_project')])
    <div class="container-fluid">
        @if ($who['kind'] === 'owner' && $os === 'pending')
            <div class="alert alert-warning d-flex flex-wrap align-items-center" id="rpj_answer_box" style="gap:8px">
                <span>{{ trans('lang.rpj_answer_help') }}</span>
                <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'answer']) }}" class="ml-auto">@csrf
                    <button type="submit" name="decision" value="accept" class="btn btn-sm btn-success">{{ trans('lang.rpj_accept') }}</button>
                    <button type="submit" name="decision" value="refuse" class="btn btn-sm btn-outline-danger" onclick="return confirm({{ json_encode(trans('lang.rpj_refuse_confirm')) }})">{{ trans('lang.rpj_refuse') }}</button>
                </form>
            </div>
        @endif
        <div class="row">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="mb-0">{{ $p['title'] ?? '' }}</h4>
                        <span class="badge {{ $sb[$st] }}" id="rpj_status">{{ trans('lang.rpj_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">{{ trim(($p['address'] ?? '') . ', ' . ($p['city'] ?? ''), ', ') }}@if ($os !== '') · {{ trans('lang.rpj_owner_' . $os) }}@endif</p>
                        <div class="progress mb-1" style="height:10px"><div class="progress-bar" style="width:{{ (int)($p['progress'] ?? 0) }}%"></div></div>
                        <p class="small mb-2" id="rpj_progress">{{ (int)($p['progress'] ?? 0) }} %@if (!empty($p['expectedEnd'])) · {{ trans('lang.rpj_expected', ['date' => $p['expectedEnd']]) }}@endif</p>
                        @if (!empty($p['description']))<p style="white-space:pre-line">{{ $p['description'] }}</p>@endif
                        @if ($photos($p['photos'] ?? []))<div class="d-flex flex-wrap mb-2" style="gap:6px">@foreach ($photos($p['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                        <dl class="row small mb-0" id="rpj_money">
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rpj_budget') }}</dt><dd class="col-7">{{ is_numeric($p['budget'] ?? null) ? RA::amount($p['budget'], $cur) : '-' }}</dd>
                            <dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rpj_spent') }}</dt><dd class="col-7">{{ RA::amount($p['spent'], $cur) }}</dd>
                            @if ($left !== null)<dt class="col-5 font-weight-normal text-muted">{{ trans('lang.rpj_left') }}</dt><dd class="col-7 {{ $left < 0 ? 'text-danger' : '' }}">{{ RA::amount($left, $cur) }}</dd>@endif
                        </dl>
                        @if (!empty($p['hidden']))<p class="small text-danger mt-2 mb-0" id="rpj_hidden">{{ trans('lang.rpj_hidden_by_admin', ['reason' => $p['hidden']['reason'] ?? '']) }}</p>@endif
                        @if (!$mine)<p class="small text-muted mt-2 mb-0" id="rpj_readonly">{{ trans('lang.rpj_read_only') }}</p>@endif
                        @if ($mine)
                            <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'status']) }}" class="mt-3 form-inline" id="rpj_status_form" style="gap:6px">@csrf
                                <select name="status" class="form-control form-control-sm">@foreach (P::STATUSES as $s)<option value="{{ $s }}" {{ $s === $st ? 'selected' : '' }}>{{ trans('lang.rpj_status_' . $s) }}</option>@endforeach</select>
                                <input type="text" name="reason" class="form-control form-control-sm" maxlength="300" placeholder="{{ trans('lang.rpj_reason_cancel') }}">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ trans('lang.rpj_set_status') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rpj_expenses') }}</h4></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered" id="rpj_expenses">
                            <tbody>
                            @forelse ($p['expenses'] as $x)
                                <tr><td class="small">{{ $x['date'] ?? '' }}</td><td>{{ $x['title'] ?? '' }}@if (!empty($x['stageId']) && isset($stageNames[$x['stageId']]))<div class="small text-muted">{{ $stageNames[$x['stageId']] }}</div>@endif
                                    @if (!empty($x['invoice']['url']) && preg_match(P::STORAGE, (string)$x['invoice']['url']))<a href="{{ $x['invoice']['url'] }}" target="_blank" rel="noopener" class="small"> {{ trans('lang.rrp_invoice') }}</a>@endif</td><td class="text-right">{{ RA::amount($x['amount'] ?? 0, $cur) }}</td></tr>
                            @empty
                                <tr><td class="text-muted">{{ trans('lang.rpj_no_expenses') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @if ($mine && $active)
                            <details {{ $openTab === 'expense' ? 'open' : '' }}><summary class="text-primary" style="cursor:pointer">{{ trans('lang.rpj_add_expense') }}</summary>
                                <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'expense']) }}" class="mt-2" id="rpj_expense_form">@csrf
                                    <input type="text" class="form-control form-control-sm mb-1" name="title" maxlength="120" required placeholder="{{ trans('lang.rpj_expense_what') }}" value="{{ $openTab === 'expense' ? old('title') : '' }}">
                                    <div class="form-row"><div class="col-6 mb-1"><input type="number" class="form-control form-control-sm" name="amount" min="0" step="any" required placeholder="{{ trans('lang.rel_amount') }} ({{ $cur }})"></div>
                                        <div class="col-6 mb-1"><input type="date" class="form-control form-control-sm" name="date" required max="{{ now('UTC')->format('Y-m-d') }}" aria-label="{{ trans('lang.rpj_expense_date') }}"></div></div>
                                    <select name="stageId" class="form-control form-control-sm mb-1"><option value="">{{ trans('lang.rpj_no_stage') }}</option>@foreach ($stageNames as $sid => $sname)<option value="{{ $sid }}">{{ $sname }}</option>@endforeach</select>
                                    <div class="rrp-one mb-1"><input type="hidden" name="invoice" class="rrp-one-url"><div class="small" style="display:none"><a href="#" target="_blank" rel="noopener" class="rrp-one-link">{{ trans('lang.rrp_file_ok') }}</a></div>
                                        <input type="file" class="form-control form-control-sm rrp-one-file" accept="image/jpeg,image/png,image/webp,application/pdf" aria-label="{{ trans('lang.rrp_invoice') }}"><div class="small text-muted">{{ trans('lang.rpj_invoice_help') }}</div><div class="small rrp-state"></div></div>
                                    <button type="submit" class="btn btn-sm btn-primary">{{ trans('lang.rpj_record') }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rpj_stages') }}</h4></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered" id="rpj_stages">
                            <thead><tr><th>{{ trans('lang.rpj_stage') }}</th><th>{{ trans('lang.rpj_planned_end') }}</th><th>{{ trans('lang.rpj_done_on') }}</th><th style="width:150px">{{ trans('lang.rpj_progress') }}</th></tr></thead>
                            <tbody>
                            @forelse ((array)($p['stages'] ?? []) as $s)
                                <tr><td>{{ $s['title'] ?? '' }}@if (!empty($s['note']))<div class="small text-muted" style="white-space:pre-line">{{ $s['note'] }}</div>@endif</td><td class="small">{{ $s['plannedEnd'] ?? '' }}</td><td class="small">{{ $s['doneOn'] ?? '' }}</td>
                                    <td><div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ (int)($s['progress'] ?? 0) }}%"></div></div><span class="small">{{ (int)($s['progress'] ?? 0) }} %</span></td></tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">{{ trans('lang.rpj_no_stages') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @if ($mine && $active)
                            <details class="mb-2" {{ $openTab === 'update' ? 'open' : '' }}><summary class="text-primary" style="cursor:pointer">{{ trans('lang.rpj_post_update') }}</summary>
                                <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'update']) }}" class="mt-2" id="rpj_update_form">@csrf
                                    <div class="form-row"><div class="col-md-7 mb-1"><select name="stageId" class="form-control form-control-sm"><option value="">{{ trans('lang.rpj_whole_project') }}</option>@foreach ($stageNames as $sid => $sname)<option value="{{ $sid }}">{{ $sname }}</option>@endforeach</select></div>
                                        <div class="col-md-5 mb-1"><input type="number" class="form-control form-control-sm" name="progress" min="0" max="100" step="1" placeholder="{{ trans('lang.rpj_progress_ph') }}"></div></div>
                                    <textarea class="form-control form-control-sm mb-1" name="text" rows="2" maxlength="2000" placeholder="{{ trans('lang.rpj_update_text') }}"></textarea>
                                    <div class="rrp-photos mb-1" data-max="{{ P::UPDATE_PHOTOS }}"><div class="d-flex flex-wrap mb-1 rrp-list" style="gap:6px"></div>
                                        <input type="file" class="form-control form-control-sm rrp-file" accept="image/jpeg,image/png,image/webp" multiple aria-label="{{ trans('lang.rpj_photos') }}"><div class="small rrp-state"></div></div>
                                    <button type="submit" class="btn btn-sm btn-primary">{{ trans('lang.rpj_post') }}</button>
                                </form>
                            </details>
                            <details class="mb-2" {{ $openTab === 'stage' ? 'open' : '' }}><summary class="text-primary" style="cursor:pointer">{{ trans('lang.rpj_add_stage') }}</summary>
                                <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'stage']) }}" class="form-inline mt-2" id="rpj_stage_form" style="gap:6px">@csrf
                                    <input type="text" class="form-control form-control-sm" name="title" maxlength="80" required placeholder="{{ trans('lang.rpj_stage') }}">
                                    <input type="date" class="form-control form-control-sm" name="plannedEnd" aria-label="{{ trans('lang.rpj_planned_end') }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">{{ trans('lang.rpj_add') }}</button>
                                </form>
                            </details>
                        @endif
                        <h6 class="font-weight-bold mt-3">{{ trans('lang.rpj_updates') }}</h6>
                        <div id="rpj_updates">
                            @forelse ($p['updates'] as $u)
                                <div class="border rounded p-2 mb-2 rpj-update"><div class="small text-muted">{{ RA::display($u['at'] ?? null) }}@if (!empty($u['stageId']) && isset($stageNames[$u['stageId']])) · {{ $stageNames[$u['stageId']] }}@endif @if (isset($u['progress']) && $u['progress'] !== null) · {{ (int)$u['progress'] }} %@endif</div>
                                    @if (!empty($u['text']))<div style="white-space:pre-line">{{ $u['text'] }}</div>@endif
                                    @if ($photos($u['photos'] ?? []))<div class="d-flex flex-wrap mt-1" style="gap:6px">@foreach ($photos($u['photos']) as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif</div>
                            @empty
                                <p class="text-muted small" id="rpj_no_updates">{{ trans('lang.rpj_no_updates') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rpj_presale') }}</h4><p class="small text-muted mb-0">{{ trans('lang.rpj_presale_help') }}</p></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered" id="rpj_units">
                            <thead><tr><th>{{ trans('lang.rpj_unit') }}</th><th>{{ trans('lang.re_f_type') }}</th><th>{{ trans('lang.rpj_area') }}</th><th>{{ trans('lang.re_price') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($p['units'] as $uid => $u)
                                @php $us = in_array($u['status'] ?? '', P::UNIT_STATUSES, true) ? $u['status'] : 'available'; @endphp
                                <tr id="rpn_{{ $uid }}"><td>{{ $u['title'] ?? '' }}@if (!empty($u['bedrooms']))<div class="small text-muted">{{ trans('lang.rpj_bedrooms_n', ['n' => $u['bedrooms']]) }}</div>@endif</td><td>{{ RA::typeName($types[$u['typeId'] ?? ''] ?? null) }}</td>
                                    <td>{{ is_numeric($u['area'] ?? null) ? $u['area'] . ' m²' : '' }}</td><td>{{ RA::amount($u['price'] ?? 0, $u['currency'] ?? $cur) }}</td><td><span class="badge {{ $ub[$us] }}">{{ trans('lang.rpj_unit_' . $us) }}</span></td>
                                    <td>@if ($mine && $us === 'reserved')<form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'sold']) }}" onsubmit="return confirm({{ json_encode(trans('lang.rpj_sold_confirm')) }})">@csrf<input type="hidden" name="unitId" value="{{ $uid }}"><button type="submit" class="btn btn-sm btn-outline-secondary">{{ trans('lang.rpj_mark_sold') }}</button></form>@endif</td></tr>
                            @empty
                                <tr><td colspan="6" class="text-muted">{{ trans('lang.rpj_no_units') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        @if ($mine && $active)
                            <details class="mb-3" {{ $openTab === 'unit' ? 'open' : '' }}><summary class="text-primary" style="cursor:pointer">{{ trans('lang.rpj_add_unit') }}</summary>
                                <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'unit']) }}" class="mt-2" id="rpj_unit_form">@csrf
                                    <div class="form-row">
                                        <div class="col-md-4 mb-1"><input type="text" class="form-control form-control-sm" name="title" maxlength="80" required placeholder="{{ trans('lang.rpj_unit_title_ph') }}"></div>
                                        <div class="col-md-4 mb-1"><select name="typeId" class="form-control form-control-sm" required><option value="">{{ trans('lang.re_f_type') }}</option>@foreach ($types as $tid => $t)<option value="{{ $tid }}">{{ RA::typeName($t) }}</option>@endforeach</select></div>
                                        <div class="col-md-4 mb-1"><input type="number" class="form-control form-control-sm" name="price" min="0" step="any" required placeholder="{{ trans('lang.re_price') }} ({{ $cur }})"></div>
                                        <div class="col-md-4 mb-1"><input type="number" class="form-control form-control-sm" name="area" min="0" step="any" placeholder="{{ trans('lang.rpj_area') }} (m²)"></div>
                                        <div class="col-md-4 mb-1"><input type="number" class="form-control form-control-sm" name="bedrooms" min="0" step="1" placeholder="{{ trans('lang.rpj_bedrooms') }}"></div>
                                        <div class="col-md-4 mb-1"><button type="submit" class="btn btn-sm btn-primary btn-block">{{ trans('lang.rpj_add_unit_btn') }}</button></div>
                                    </div>
                                </form>
                            </details>
                        @endif
                        <h6 class="font-weight-bold">{{ trans('lang.rpj_reservations') }}</h6>
                        <div id="rpj_reservations">
                            @forelse ($p['reservations'] as $rid => $r)
                                @php $rs = in_array($r['status'] ?? '', P::RESERVATION_STATUSES, true) ? $r['status'] : 'requested'; $u = $p['units'][$r['unitId'] ?? ''] ?? []; @endphp
                                <div class="border rounded p-2 mb-2 rpj-res" id="rsv_{{ $rid }}">
                                    <div class="d-flex flex-wrap" style="gap:6px"><strong>{{ $u['title'] ?? '' }}</strong> · {{ $r['clientName'] ?? '' }}@if (!empty($clients[$r['clientId'] ?? ''])) · {{ $clients[$r['clientId']] }}@endif
                                        <span class="badge {{ $rb[$rs] }} ml-auto">{{ trans('lang.rpj_res_' . $rs) }}</span></div>
                                    <div class="small text-muted">{{ RA::display($r['createdAt'] ?? null) }}</div>
                                    @if (!empty($r['message']))<div class="small" style="white-space:pre-line">{{ $r['message'] }}</div>@endif
                                    @if (!empty($r['deposit']['amount']))<div class="small">{{ trans('lang.rpj_deposit_line', ['amount' => RA::amount($r['deposit']['amount'], $u['currency'] ?? $cur), 'date' => $r['deposit']['paidOn'] ?? '']) }}@if (!empty($r['deposit']['method'])) · {{ $r['deposit']['method'] }}@endif</div>@endif
                                    @if (!empty($r['answer']) && $rs !== 'confirmed')<div class="small text-muted">{{ $r['answer'] }}</div>@endif
                                    @if ($mine && $rs === 'requested' && ($u['status'] ?? '') === 'available')
                                        <details class="mt-1"><summary class="text-primary small" style="cursor:pointer">{{ trans('lang.rpj_confirm_res') }}</summary>
                                            <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], 'confirm']) }}" class="mt-1 rpj-confirm">@csrf
                                                <input type="hidden" name="unitId" value="{{ $r['unitId'] ?? '' }}"><input type="hidden" name="reservationId" value="{{ $rid }}">
                                                <div class="form-row"><div class="col-6 mb-1"><input type="number" class="form-control form-control-sm" name="depositAmount" min="0" step="any" placeholder="{{ trans('lang.rpj_deposit') }} ({{ $u['currency'] ?? $cur }})"></div>
                                                    <div class="col-6 mb-1"><input type="date" class="form-control form-control-sm" name="depositPaidOn" max="{{ now('UTC')->format('Y-m-d') }}" aria-label="{{ trans('lang.rpj_deposit_paid_on') }}"></div>
                                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm" name="depositMethod" maxlength="60" placeholder="{{ trans('lang.rel_method_ph') }}"></div>
                                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm" name="depositReference" maxlength="100" placeholder="{{ trans('lang.rel_reference_ph') }}"></div></div>
                                                <div class="small text-muted mb-1">{{ trans('lang.rpj_deposit_help') }}</div>
                                                <button type="submit" class="btn btn-sm btn-success">{{ trans('lang.rpj_confirm') }}</button></form>
                                        </details>
                                    @endif
                                    @if ($mine && in_array($rs, ['requested', 'confirmed'], true))
                                        <form method="POST" action="{{ route($rp . 'projects.act', [$p['id'], $rs === 'requested' ? 'refuse' : 'cancel']) }}" class="form-inline mt-1" style="gap:6px">@csrf
                                            <input type="hidden" name="unitId" value="{{ $r['unitId'] ?? '' }}"><input type="hidden" name="reservationId" value="{{ $rid }}">
                                            <input type="text" class="form-control form-control-sm" name="note" maxlength="300" required placeholder="{{ trans('lang.rel_reason') }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans($rs === 'requested' ? 'lang.rpj_refuse_res' : 'lang.rpj_cancel_res') }}</button></form>
                                    @endif
                                </div>
                            @empty
                                <p class="text-muted small" id="rpj_no_res">{{ trans('lang.rpj_no_reservations') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <a href="{{ route($rp . 'projects') }}" class="btn btn-outline-secondary mb-4">{{ trans('lang.rpj_back') }}</a>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate.repairs._upload_script', ['folder' => $folder, 'sub' => 'projects'])
@endsection
