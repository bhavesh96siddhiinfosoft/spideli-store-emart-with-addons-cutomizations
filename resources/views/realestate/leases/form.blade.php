@extends('layouts.app')
{{-- Real Estate RE5 (client's answers 10 Dec): record a lease for a property the agency / owner manages. The tenant is a
     Spideli customer found by e-mail or phone; they accept the lease on spideli.com, then pay each month's rent there. The
     deposit is only recorded (paid directly, D22). The signed lease (PDF or photo) goes to Firebase Storage first. --}}
@section('content')
@php $old = function ($k, $d = '') { return old($k, $d); }; @endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rel_add')])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger" id="rel_errors"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="card">
            <div class="card-body">
                @if (!$props)
                    <p class="text-muted mb-3" id="rel_no_property">{{ trans('lang.rel_no_property') }}</p>
                    <a href="{{ route($rp . 'leases') }}" class="btn btn-outline-secondary">{{ trans('lang.rel_back') }}</a>
                @else
                <form method="POST" action="{{ route($rp . 'leases.store') }}" id="rel_form">@csrf
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="rel_property">{{ trans('lang.re_property') }} <span class="text-danger">*</span></label>
                            <select class="form-control" id="rel_property" name="propertyId" required>
                                @foreach ($props as $pid => $p)<option value="{{ $pid }}" {{ (string)$old('propertyId') === (string)$pid ? 'selected' : '' }}>{{ $p['title'] ?? $pid }}@if (!empty($p['city'])) · {{ $p['city'] }}@endif</option>@endforeach
                            </select></div>
                        <div class="col-md-6 form-group"><label for="rel_tenant">{{ trans('lang.rel_tenant_find') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rel_tenant" name="tenant" maxlength="120" required value="{{ $old('tenant') }}" placeholder="{{ trans('lang.rel_tenant_ph') }}">
                            <div class="small text-muted">{{ trans('lang.rel_tenant_help') }}</div></div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group"><label for="rel_rent">{{ trans('lang.rel_rent') }} ({{ $currency }}) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="rel_rent" name="rent" min="0" step="any" required value="{{ $old('rent') }}"></div>
                        <div class="col-md-3 form-group"><label for="rel_charges">{{ trans('lang.rel_charges') }} ({{ $currency }})</label>
                            <input type="number" class="form-control" id="rel_charges" name="charges" min="0" step="any" value="{{ $old('charges') }}"></div>
                        <div class="col-md-3 form-group"><label for="rel_deposit">{{ trans('lang.rel_deposit') }} ({{ $currency }})</label>
                            <input type="number" class="form-control" id="rel_deposit" name="deposit" min="0" step="any" value="{{ $old('deposit') }}">
                            <div class="small text-muted">{{ trans('lang.rel_deposit_help') }}</div></div>
                        <div class="col-md-3 form-group"><label for="rel_due">{{ trans('lang.rel_due_day_label') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="rel_due" name="dueDay" min="1" max="28" step="1" required value="{{ $old('dueDay', 5) }}"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group"><label for="rel_start">{{ trans('lang.rel_start') }} <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="rel_start" name="startDate" required value="{{ $old('startDate') }}"></div>
                        <div class="col-md-3 form-group"><label for="rel_end">{{ trans('lang.rel_end') }}</label>
                            <input type="date" class="form-control" id="rel_end" name="endDate" value="{{ $old('endDate') }}">
                            <div class="small text-muted">{{ trans('lang.rel_end_help') }}</div></div>
                        <div class="col-md-6 form-group"><label for="rel_doc_file">{{ trans('lang.rel_document') }}</label>
                            <input type="hidden" name="document" id="rel_doc" value="{{ preg_match(App\Services\RealEstateLease::STORAGE, (string)$old('document')) ? $old('document') : '' }}">
                            <div class="small mb-1" id="rel_doc_box" @if (!preg_match(App\Services\RealEstateLease::STORAGE, (string)$old('document'))) style="display:none" @endif><a href="{{ $old('document') }}" target="_blank" rel="noopener" id="rel_doc_link"><i class="fa fa-paperclip"></i> {{ trans('lang.rel_document_ok') }}</a></div>
                            <input type="file" class="form-control" id="rel_doc_file" accept="application/pdf,image/jpeg,image/png,image/webp">
                            <div class="small text-muted">{{ trans('lang.rel_document_help') }}</div>
                            <div class="small" id="rel_doc_state"></div></div>
                    </div>
                    <p class="small text-muted">{{ trans('lang.rel_form_note') }}</p>
                    <button type="submit" class="btn btn-primary" id="rel_save">{{ trans('lang.rel_save') }}</button>
                    <a href="{{ route($rp . 'leases') }}" class="btn btn-outline-secondary ml-2">{{ trans('lang.rel_back') }}</a>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
(function () {
    var T = {!! json_encode(['uploading' => trans('lang.rel_uploading'), 'failed' => trans('lang.rel_upload_failed'), 'type' => trans('lang.rel_document_type'),
        'size' => trans('lang.rel_file_size'), 'wait' => trans('lang.rel_upload_wait')]) !!};
    var TYPES = {'application/pdf': 'pdf', 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp'}, busy = 0, FOLDER = {!! json_encode((string)$folder) !!};
    var input = document.getElementById('rel_doc_file'), hidden = document.getElementById('rel_doc'), box = document.getElementById('rel_doc_box'),
        link = document.getElementById('rel_doc_link'), state = document.getElementById('rel_doc_state'), form = document.getElementById('rel_form');
    if (!input || !form) { return; }
    input.addEventListener('change', async function () {
        var f = (input.files || [])[0]; state.className = 'small'; state.textContent = '';
        if (!f) { return; }
        if (!TYPES[f.type]) { input.value = ''; state.className = 'small text-danger'; state.textContent = T.type; return; }
        if (f.size > 10 * 1024 * 1024) { input.value = ''; state.className = 'small text-danger'; state.textContent = T.size; return; }
        busy++; state.className = 'small text-muted'; state.textContent = T.uploading;
        try {
            var path = 'real_estate/' + FOLDER + '/leases/' + Date.now() + '_' + Math.random().toString(36).slice(2, 10) + '.' + TYPES[f.type];
            var snap = await firebase.storage().ref(path).put(f, { contentType: f.type });
            var url = await snap.ref.getDownloadURL();
            hidden.value = url; link.href = url; box.style.display = ''; state.textContent = '';
        } catch (err) {
            state.className = 'small text-danger'; state.textContent = T.failed;
        }
        busy--; input.value = '';
    });
    form.addEventListener('submit', function (e) { if (busy > 0) { e.preventDefault(); state.className = 'small text-danger'; state.textContent = T.wait; } });
})();
</script>
@endsection
