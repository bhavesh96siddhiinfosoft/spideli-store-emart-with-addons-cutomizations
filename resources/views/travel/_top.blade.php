{{-- Spideli Travel pages: title, breadcrumb, the messages and the company's approval state. Params: $pageTitle, optional $crumbs [label => url]. --}}
@php
    $trVer = (string)($trCompany['verification']['status'] ?? 'pending');
    $trApproved = \App\Services\Travel::approved($trCompany);
@endphp
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('tr.dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
<div class="container-fluid pb-0">
    @if (session('re_ok'))<div class="alert alert-success" id="tr_ok">{{ session('re_ok') }}</div>@endif
    @if (session('re_error'))<div class="alert alert-danger" id="tr_error">{{ session('re_error') }}</div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if (!$trApproved)
        <div class="alert {{ $trVer === 'refused' ? 'alert-danger' : 'alert-warning' }}" id="tr_verification_notice">
            {{ trans('lang.trs_verification_' . ($trVer === 'refused' ? 'refused' : 'pending')) }}
            @if ($trVer === 'refused' && !empty($trCompany['verification']['reason']))<div class="small mt-1">{{ $trCompany['verification']['reason'] }}</div>@endif
        </div>
    @endif
</div>
<style>
    .tr-stat { border-radius: 8px; padding: 18px; height: 100%; }
    .tr-stat h4 { margin: 0; font-size: 26px; }
    .tr-info-list li { padding: 6px 0; border-bottom: 1px solid #f0f0f0; }
    .tr-info-list label { min-width: 180px; width: 180px; flex-shrink: 0; padding-right: 16px; margin: 0; color: #6c757d; }
    .tr-seats span { display: inline-block; margin-right: 10px; white-space: nowrap; }
</style>
