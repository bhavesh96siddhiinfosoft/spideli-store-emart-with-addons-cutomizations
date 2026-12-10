@extends('layouts.app')
{{-- Real Estate RE6 (D33-D36): a new construction project: title, place, description, photos (public on spideli.com once the
     owner accepts), budget and expected completion (private), the planned stages; an agency may name the owner (e-mail or phone),
     who accepts the project in their panel. --}}
@section('content')
@php
    use App\Services\RealEstateProjects as P;
    $old = function ($k, $d = '') { return old($k, $d); };
    $titles = (array)old('stage_title', [trans('lang.rpj_stage_foundations'), trans('lang.rpj_stage_structure'), trans('lang.rpj_stage_roof'), trans('lang.rpj_stage_finishing')]);
    $ends = (array)old('stage_end', []);
    $photos = array_values(array_filter((array)old('photos', []), function ($u) { return is_string($u) && preg_match(P::STORAGE, $u); }));
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rpj_add')])
    <div class="container-fluid">
        @if (session('re_errors'))<div class="alert alert-danger" id="rpj_errors"><ul class="mb-0">@foreach (session('re_errors') as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route($rp . 'projects.store') }}" id="rpj_form">@csrf
                    <div class="row">
                        <div class="col-md-6 form-group"><label for="rpj_title">{{ trans('lang.rpj_title') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rpj_title" name="title" maxlength="120" required value="{{ $old('title') }}"></div>
                        <div class="col-md-3 form-group"><label for="rpj_city">{{ trans('lang.re_city') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rpj_city" name="city" maxlength="80" required value="{{ $old('city') }}"></div>
                        <div class="col-md-3 form-group"><label for="rpj_address">{{ trans('lang.rpj_address') }}</label>
                            <input type="text" class="form-control" id="rpj_address" name="address" maxlength="200" value="{{ $old('address') }}"></div>
                    </div>
                    <div class="form-group"><label for="rpj_desc">{{ trans('lang.rpj_description') }}</label>
                        <textarea class="form-control" id="rpj_desc" name="description" rows="4" maxlength="3000">{{ $old('description') }}</textarea></div>
                    <div class="form-group rrp-photos" data-max="{{ P::MAX_PHOTOS }}"><label for="rpj_files">{{ trans('lang.rpj_photos') }} <small class="text-muted">({{ trans('lang.rpj_photos_help', ['n' => P::MAX_PHOTOS]) }})</small></label>
                        <div class="d-flex flex-wrap mb-2 rrp-list" style="gap:6px">@foreach ($photos as $u)<div style="position:relative"><img src="{{ $u }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"><input type="hidden" name="photos[]" value="{{ $u }}"><button type="button" class="btn btn-sm btn-danger rrp-rm" style="position:absolute;top:0;right:0;padding:0 5px;line-height:1.3">&times;</button></div>@endforeach</div>
                        <input type="file" class="form-control rrp-file" id="rpj_files" accept="image/jpeg,image/png,image/webp" multiple>
                        <div class="small rrp-state"></div></div>
                    <div class="row">
                        <div class="col-md-4 form-group"><label for="rpj_budget">{{ trans('lang.rpj_budget') }} ({{ $currency }})</label>
                            <input type="number" class="form-control" id="rpj_budget" name="budget" min="0" step="any" value="{{ $old('budget') }}">
                            <div class="small text-muted">{{ trans('lang.rpj_budget_help') }}</div></div>
                        <div class="col-md-4 form-group"><label for="rpj_end">{{ trans('lang.rpj_expected_end') }}</label>
                            <input type="date" class="form-control" id="rpj_end" name="expectedEnd" value="{{ $old('expectedEnd') }}"></div>
                        @if ($who['kind'] === 'agency')
                            <div class="col-md-4 form-group"><label for="rpj_owner">{{ trans('lang.rpj_owner_find') }}</label>
                                <input type="text" class="form-control" id="rpj_owner" name="owner" maxlength="120" value="{{ $old('owner') }}" placeholder="{{ trans('lang.rel_tenant_ph') }}">
                                <div class="small text-muted">{{ trans('lang.rpj_owner_help') }}</div></div>
                        @endif
                    </div>
                    <h5 class="mt-2">{{ trans('lang.rpj_stages') }}</h5>
                    <div id="rpj_stage_rows">
                        @foreach ($titles as $i => $t)
                            <div class="form-row rpj-stage-row">
                                <div class="col-md-7 mb-2"><input type="text" class="form-control" name="stage_title[]" maxlength="80" value="{{ $t }}" placeholder="{{ trans('lang.rpj_stage') }}"></div>
                                <div class="col-md-4 mb-2"><input type="date" class="form-control" name="stage_end[]" value="{{ $ends[$i] ?? '' }}" aria-label="{{ trans('lang.rpj_planned_end') }}"></div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="rpj_more_stage">{{ trans('lang.rpj_add_stage') }}</button>
                    <p class="small text-muted">{{ trans('lang.rpj_form_note') }}</p>
                    <button type="submit" class="btn btn-primary" id="rpj_save">{{ trans('lang.rpj_save') }}</button>
                    <a href="{{ route($rp . 'projects') }}" class="btn btn-outline-secondary ml-2">{{ trans('lang.rpj_back') }}</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate.repairs._upload_script', ['folder' => $folder, 'sub' => 'projects'])
<script>
(function () {
    var btn = document.getElementById('rpj_more_stage'), rows = document.getElementById('rpj_stage_rows');
    if (!btn || !rows) { return; }
    btn.addEventListener('click', function () {
        if (rows.children.length >= {{ P::MAX_STAGES }}) { return; }
        var r = rows.firstElementChild.cloneNode(true);
        r.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        rows.appendChild(r);
    });
})();
</script>
@endsection
