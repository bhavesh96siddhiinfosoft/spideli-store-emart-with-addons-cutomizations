@extends('layouts.app')
{{-- Real Estate RE5 repairs (R11): one tenant's report: what was reported, the thread; the manager answers (text, photos) and
     sets the status; "Record a repair for it". Read-only for an owner whose property an agency manages. --}}
@section('content')
@php
    use App\Services\RealEstateRepair as RR;
    $st = RR::ticketState($t);
    $tb = ['open' => 'badge-warning', 'in_progress' => 'badge-info', 'solved' => 'badge-success', 'closed' => 'badge-secondary'];
    $when = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone(config('app.timezone')))->format('d M Y, H:i') : ''; };
    $photos = function ($list) { return array_values(array_filter((array)$list, function ($u) { return is_string($u) && preg_match(RR::STORAGE, $u); })); };
@endphp
<div class="page-wrapper">
    @include($top, ['pageTitle' => trans('lang.rrp_report')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="mb-0">{{ $t['title'] ?? '' }}</h4>
                        <span class="badge {{ $tb[$st] }}" id="rrp_status">{{ trans('lang.rrp_st_' . $st) }}</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">{{ trans('lang.rrp_kind_' . (($t['kind'] ?? '') === 'complaint' ? 'complaint' : 'repair')) }}@if (($t['urgency'] ?? '') === 'urgent') · <span class="text-danger font-weight-bold">{{ trans('lang.rrp_urgent') }}</span>@endif
                            · {{ $t['propertyTitle'] ?? '' }} · {{ $t['tenantName'] ?? '' }} · {{ $when($t['createdAt'] ?? null) }}</p>
                        <div style="white-space:pre-line" id="rrp_description">{{ $t['description'] ?? '' }}</div>
                        @if ($photos($t['photos'] ?? []))<div class="d-flex flex-wrap mt-2" style="gap:6px">@foreach ($photos($t['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                        @if (!$t['mine'])<p class="small text-muted mt-3 mb-0" id="rrp_readonly">{{ trans('lang.rrp_read_only') }}</p>@endif
                        @if (preg_match(App\Services\RealEstateAgency::ID, (string)($t['repairId'] ?? '')))
                            <a href="{{ route($rp . 'repairs.show', $t['repairId']) }}" class="btn btn-sm btn-outline-primary mt-3" id="rrp_repair_link">{{ trans('lang.rrp_see_repair') }}</a>
                        @elseif ($t['mine'] && ($t['kind'] ?? '') !== 'complaint')
                            <a href="{{ route($rp . 'repairs.create', ['ticket' => $t['id']]) }}" class="btn btn-sm btn-outline-primary mt-3" id="rrp_record_for">{{ trans('lang.rrp_record_for') }}</a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.rrp_messages') }}</h4></div>
                    <div class="card-body" id="rrp_thread">
                        @forelse ((array)($t['messages'] ?? []) as $m)
                            @php $by = in_array($m['by'] ?? '', ['tenant', 'agency', 'owner', 'admin'], true) ? $m['by'] : 'tenant'; @endphp
                            <div class="p-2 mb-2 rrp-msg rrp-msg-{{ $by }}" style="border-radius:8px;{{ $by === 'tenant' ? 'background:#f3f4f6;margin-right:15%' : 'background:#eaf4ff;margin-left:15%' }}">
                                <div class="small text-muted mb-1"><strong>{{ trans('lang.rrp_by_' . $by . '_msg') }}</strong>@if (!empty($m['name'])) · {{ $m['name'] }}@endif · {{ $when($m['at'] ?? null) }}</div>
                                @if (!empty($m['text']))<div style="white-space:pre-line">{{ $m['text'] }}</div>@endif
                                @if ($photos($m['photos'] ?? []))<div class="d-flex flex-wrap mt-1" style="gap:6px">@foreach ($photos($m['photos']) as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:6px"></a>@endforeach</div>@endif
                            </div>
                        @empty
                            <p class="text-muted" id="rrp_no_messages">{{ trans('lang.rrp_no_messages') }}</p>
                        @endforelse
                        @if ($t['mine'])
                            <form method="POST" action="{{ route($rp . 'repairs.answer', $t['id']) }}" class="mt-3" id="rrp_answer_form">@csrf
                                <div class="form-group"><label for="rrp_text">{{ trans('lang.rrp_your_answer') }}</label>
                                    <textarea class="form-control" id="rrp_text" name="text" rows="3" maxlength="2000">{{ old('text') }}</textarea></div>
                                <div class="form-group rrp-photos" data-max="{{ RR::MESSAGE_PHOTOS }}">
                                    <label for="rrp_files">{{ trans('lang.rrp_photos') }} <small class="text-muted">({{ trans('lang.rrp_photos_max', ['n' => RR::MESSAGE_PHOTOS]) }})</small></label>
                                    <div class="d-flex flex-wrap mb-2 rrp-list" style="gap:6px"></div>
                                    <input type="file" class="form-control rrp-file" id="rrp_files" accept="image/jpeg,image/png,image/webp" multiple>
                                    <div class="small rrp-state"></div></div>
                                <div class="form-row align-items-end">
                                    <div class="form-group col-md-6"><label for="rrp_set_status">{{ trans('lang.rrp_set_status') }}</label>
                                        <select class="form-control" id="rrp_set_status" name="status">
                                            @foreach (RR::TICKET_STATUSES as $s)<option value="{{ $s }}" {{ $s === $st ? 'selected' : '' }}>{{ trans('lang.rrp_st_' . $s) }}</option>@endforeach
                                        </select></div>
                                    <div class="form-group col-md-6"><button type="submit" class="btn btn-primary btn-block" id="rrp_send">{{ trans('lang.rrp_send') }}</button></div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <a href="{{ route($rp . 'repairs') }}" class="btn btn-outline-secondary mb-4">{{ trans('lang.rrp_back') }}</a>
    </div>
</div>
@endsection
@section('scripts')
@include('realestate.repairs._upload_script')
@endsection
