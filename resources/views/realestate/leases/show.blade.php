@extends('layouts.app')
{{-- Real Estate RE5 (client's answers 10 Dec; user D21-D25): one lease. The terms, the tenant, the deposit (recorded only),
     Cancel (waiting) / End (running, reason); every month's rent: a rent the tenant declared paid outside (proof) is
     confirmed or rejected (reason); a due / late rent paid to the manager directly is recorded (how, date, reference, an
     optional receipt). On both, Spideli's commission on it is owed by the manager (shown). A rent paid through Spideli shows
     its split. Read-only for an owner whose property an agency manages. --}}
@section('content')
@php
    use App\Services\RealEstateAgency as RA;
    use App\Services\RealEstateLease as L;
    $st = L::leaseState($l);
    $cur = (string)($l['currency'] ?? '');
    $lb = ['pending' => 'badge-warning', 'active' => 'badge-success', 'refused' => 'badge-danger', 'ended' => 'badge-secondary', 'cancelled' => 'badge-light'];
    $rb = ['due' => 'badge-warning', 'late' => 'badge-danger', 'declared' => 'badge-info', 'paid' => 'badge-success'];
    $mine = $l['mine'];
    $openRent = (string)session('rel_open', '');
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rel_lease')])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger" id="rel_errors"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="row">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="mb-0">{{ $l['propertyTitle'] ?? '' }}</h4>
                        <span class="badge {{ $lb[$st] }}" id="rel_status">{{ trans('lang.rel_status_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <dl class="row small mb-0" id="rel_terms">
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_tenant') }}</dt><dd class="col-6">{{ $l['tenantName'] ?? '' }}@if ($tenantPhone !== '' && $mine)<div>{{ $tenantPhone }}</div>@endif</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_rent') }}</dt><dd class="col-6">{{ RA::amount($l['rent'] ?? 0, $cur) }}</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_charges') }}</dt><dd class="col-6">{{ RA::amount($l['charges'] ?? 0, $cur) }}</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_monthly') }}</dt><dd class="col-6 font-weight-bold">{{ RA::amount((float)($l['rent'] ?? 0) + (float)($l['charges'] ?? 0), $cur) }}</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_due_day_label') }}</dt><dd class="col-6">{{ max(1, min(28, (int)($l['dueDay'] ?? 1))) }}</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_deposit') }}</dt><dd class="col-6">{{ RA::amount($l['deposit'] ?? 0, $cur) }}<div class="text-muted">{{ trans('lang.rel_deposit_help') }}</div></dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_start') }}</dt><dd class="col-6">{{ L::day($l['startDate'] ?? null) }}</dd>
                            <dt class="col-6 font-weight-normal text-muted">{{ trans('lang.rel_end') }}</dt><dd class="col-6">{{ ($l['endDate'] ?? null) instanceof DateTimeInterface ? L::day($l['endDate']) : trans('lang.rel_no_end') }}</dd>
                        </dl>
                        @if (!empty($l['document']['url']) && preg_match(L::STORAGE, (string)$l['document']['url']))<a href="{{ $l['document']['url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary mt-3"><i class="fa fa-file-pdf-o"></i> {{ trans('lang.rel_document') }}</a>@endif
                        @if ($st === 'pending')<p class="small text-muted mt-3 mb-0" id="rel_waiting">{{ trans('lang.rel_waiting_tenant') }}</p>@endif
                        @if (in_array($st, ['ended', 'cancelled'], true) && !empty($l['endReason']))<p class="small mt-3 mb-0" style="white-space:pre-line">{{ $l['endReason'] }}</p>@endif
                        @if (!$mine)<p class="small text-muted mt-3 mb-0" id="rel_readonly">{{ trans('lang.rel_read_only') }}</p>@endif
                        @if ($mine && in_array($st, ['pending', 'active'], true))
                            <form method="POST" action="{{ route($rp . 'leases.close', $l['id']) }}" class="mt-3" id="rel_close_form" onsubmit="return confirm({{ json_encode(trans($st === 'pending' ? 'lang.rel_cancel_confirm' : 'lang.rel_end_confirm')) }})">@csrf
                                @if ($st === 'active')<input type="text" class="form-control form-control-sm mb-2" name="reason" maxlength="300" required placeholder="{{ trans('lang.rel_reason') }}">@endif
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ trans($st === 'pending' ? 'lang.rel_cancel' : 'lang.rel_end_lease') }}</button></form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rel_rents') }}</h4><p class="small text-muted mb-0">{{ trans('lang.rel_rents_help') }}</p></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="rel_rents">
                                <thead><tr><th>{{ trans('lang.rel_month') }}</th><th>{{ trans('lang.rel_due_on') }}</th><th>{{ trans('lang.rel_amount') }}</th><th>{{ trans('lang.status') }}</th><th style="width:44%">{{ trans('lang.rel_details') }}</th></tr></thead>
                                <tbody>
                                @forelse ($l['rents'] as $rid => $r)
                                    @php $rs = L::rentState($r); $sp = is_array($r['split'] ?? null) ? $r['split'] : null; @endphp
                                    <tr id="rent_{{ $rid }}">
                                        <td>{{ $r['period'] ?? '' }}</td>
                                        <td class="small">{{ L::dueText($r, $l) }}</td>
                                        <td>{{ RA::amount($r['amount'] ?? 0, $cur) }}</td>
                                        <td><span class="badge {{ $rb[$rs] }}">{{ mb_convert_case(trans('lang.rel_rent_' . $rs), MB_CASE_TITLE) }}</span>
                                            @if ($rs === 'paid')<div class="small text-muted">{{ trans(($r['paidVia'] ?? '') === 'outside' ? 'lang.rel_via_outside' : 'lang.rel_via_spideli') }} · {{ L::day($r['paidAt'] ?? null) }}</div>@endif</td>
                                        <td class="small">
                                            @if ($sp)<div class="rel-split">{{ trans('lang.rel_split', ['commission' => RA::amount($sp['commission'] ?? 0, $cur), 'agency' => RA::amount($sp['agencyShare'] ?? 0, $cur), 'owner' => RA::amount($sp['ownerShare'] ?? 0, $cur)]) }}</div>@endif
                                            @if (!empty($r['paymentMethod']) && ($r['paidVia'] ?? '') !== 'spideli' || $rs === 'declared')<div>{{ $r['paymentMethod'] ?? '' }}@if (!empty($r['paymentReference'])) · {{ $r['paymentReference'] }}@endif @if (!empty($r['paidOn'])) · {{ $r['paidOn'] }}@endif</div>@endif
                                            @if (!empty($r['declarationNote']))<div class="text-muted" style="white-space:pre-line">{{ $r['declarationNote'] }}</div>@endif
                                            @if (!empty($r['proof']['url']) && preg_match(L::STORAGE, (string)$r['proof']['url']))<a href="{{ $r['proof']['url'] }}" target="_blank" rel="noopener" class="rel-proof"><i class="fa fa-paperclip"></i> {{ trans('lang.rel_proof') }}</a>@endif
                                            @if (!empty($r['repairs']) && is_array($r['repairs']))
                                                {{-- RE5 repairs (D26 / D27): approved repairs taken from the owner's part of this rent --}}
                                                <div class="rel-repairs">@foreach ($r['repairs'] as $rpl)<div>{{ trans('lang.rel_repair_taken', ['title' => $rpl['title'] ?? '', 'amount' => RA::amount($rpl['amount'] ?? 0, $cur)]) }}@if (($rpl['via'] ?? '') === 'outside') <span class="text-muted">({{ trans('lang.rel_via_outside') }})</span>@endif</div>@endforeach</div>
                                            @endif
                                            @if (in_array($r['commissionStatus'] ?? '', ['owed', 'received'], true))
                                                <div class="rel-owed">{{ trans('lang.rel_commission_owed', ['amount' => RA::amount($r['commissionOwed'] ?? 0, $cur)]) }}
                                                    <span class="badge {{ ($r['commissionStatus'] ?? '') === 'received' ? 'badge-success' : 'badge-warning' }}">{{ trans('lang.rel_commission_state_' . $r['commissionStatus']) }}</span></div>
                                            @endif
                                            @if (!empty($r['rejectReason']) && $rs !== 'paid')<div class="text-danger">{{ trans('lang.rel_rejected_reason', ['reason' => $r['rejectReason']]) }}</div>@endif
                                            @if ($mine && $rs === 'declared')
                                                <form method="POST" action="{{ route($rp . 'leases.rent', [$l['id'], $rid]) }}" class="mt-2 rel-settle">@csrf
                                                    <input type="text" class="form-control form-control-sm mb-1" name="reason" maxlength="300" placeholder="{{ trans('lang.rel_reject_reason') }}">
                                                    <button type="submit" name="action" value="confirm" class="btn btn-sm btn-success" onclick="return confirm({{ json_encode(trans('lang.rel_confirm_confirm')) }})">{{ trans('lang.rel_confirm') }}</button>
                                                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline-danger">{{ trans('lang.rel_reject') }}</button></form>
                                            @elseif ($mine && in_array($rs, L::UNPAID, true))
                                                <details class="mt-1 rel-outside-box" {{ $openRent === $rid ? 'open' : '' }}><summary class="text-primary" style="cursor:pointer">{{ trans('lang.rel_record_outside') }}</summary>
                                                    <form method="POST" action="{{ route($rp . 'leases.rent', [$l['id'], $rid]) }}" class="mt-2 rel-outside" data-rent="{{ $rid }}">@csrf
                                                        <input type="hidden" name="action" value="outside">
                                                        <div class="form-row">
                                                            <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm" name="method" maxlength="60" required placeholder="{{ trans('lang.rel_method_ph') }}" value="{{ $openRent === $rid ? old('method') : '' }}"></div>
                                                            <div class="col-6 mb-1"><input type="date" class="form-control form-control-sm" name="paidOn" required max="{{ now('UTC')->format('Y-m-d') }}" value="{{ $openRent === $rid ? old('paidOn') : '' }}" aria-label="{{ trans('lang.rel_paid_on') }}"></div>
                                                        </div>
                                                        <input type="text" class="form-control form-control-sm mb-1" name="reference" maxlength="100" placeholder="{{ trans('lang.rel_reference_ph') }}" value="{{ $openRent === $rid ? old('reference') : '' }}">
                                                        <input type="hidden" name="proof" class="rel-proof-url" value="">
                                                        <input type="file" class="form-control form-control-sm mb-1 rel-proof-file" accept="image/jpeg,image/png,image/webp,application/pdf" aria-label="{{ trans('lang.rel_receipt') }}">
                                                        <div class="text-muted mb-1">{{ trans('lang.rel_receipt_help') }}</div>
                                                        <div class="rel-proof-state mb-1"></div>
                                                        <div class="text-muted mb-1">{{ trans('lang.rel_outside_note') }}</div>
                                                        <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm({{ json_encode(trans('lang.rel_outside_confirm')) }})">{{ trans('lang.rel_record_btn') }}</button></form>
                                                </details>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted" id="rel_no_rents">{{ trans($st === 'pending' ? 'lang.rel_no_rents_pending' : 'lang.rel_no_rents') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <a href="{{ route($rp . 'leases') }}" class="btn btn-outline-secondary mb-4">{{ trans('lang.rel_back') }}</a>
    </div>
</div>
@endsection
@section('scripts')
<script>
(function () {
    var T = {!! json_encode(['uploading' => trans('lang.rel_uploading'), 'failed' => trans('lang.rel_upload_failed'), 'type' => trans('lang.rel_document_type'),
        'size' => trans('lang.rel_file_size'), 'wait' => trans('lang.rel_upload_wait'), 'ok' => trans('lang.rel_receipt_ok')]) !!};
    var TYPES = {'application/pdf': 'pdf', 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp'}, FOLDER = {!! json_encode((string)$folder) !!};
    document.querySelectorAll('form.rel-outside').forEach(function (form) {
        var input = form.querySelector('.rel-proof-file'), hidden = form.querySelector('.rel-proof-url'), state = form.querySelector('.rel-proof-state'), busy = 0;
        input.addEventListener('change', async function () {
            var f = (input.files || [])[0]; state.className = 'rel-proof-state mb-1'; state.textContent = '';
            if (!f) { return; }
            if (!TYPES[f.type]) { input.value = ''; state.className += ' text-danger'; state.textContent = T.type; return; }
            if (f.size > 10 * 1024 * 1024) { input.value = ''; state.className += ' text-danger'; state.textContent = T.size; return; }
            busy++; state.textContent = T.uploading;
            try {
                var path = 'real_estate/' + FOLDER + '/rent_receipts/' + Date.now() + '_' + Math.random().toString(36).slice(2, 10) + '.' + TYPES[f.type];
                var snap = await firebase.storage().ref(path).put(f, { contentType: f.type });
                hidden.value = await snap.ref.getDownloadURL(); state.className += ' text-success'; state.textContent = T.ok;
            } catch (err) {
                state.className += ' text-danger'; state.textContent = T.failed;
            }
            busy--;
        });
        form.addEventListener('submit', function (e) { if (busy > 0) { e.preventDefault(); state.className = 'rel-proof-state mb-1 text-danger'; state.textContent = T.wait; } });
    });
})();
</script>
@endsection
