{{-- Real Estate agency pages: title, breadcrumb, the messages, and the agency's verification state. Params: $pageTitle,
     optional $crumbs [label => url]. --}}
@php
    $reVer = (string)($reAgency['verification']['status'] ?? 'pending');
@endphp
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('re.dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            @foreach (($crumbs ?? []) as $label => $url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
<div class="container-fluid pb-0">
    @if (session('re_ok'))<div class="alert alert-success">{{ session('re_ok') }}</div>@endif
    @if (session('re_error'))<div class="alert alert-danger">{{ session('re_error') }}</div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if ($reVer !== 'approved')
        <div class="alert {{ $reVer === 'refused' ? 'alert-danger' : 'alert-warning' }}" id="re_verification_notice">
            {{ trans('lang.re_verification_' . ($reVer === 'refused' ? 'refused' : 'pending')) }}
            @if ($reVer === 'refused' && !empty($reAgency['verification']['reason']))<div class="small mt-1">{{ $reAgency['verification']['reason'] }}</div>@endif
        </div>
    @endif
</div>
<style>
    .re-info-list li { padding: 6px 0; border-bottom: 1px solid #f0f0f0; }
    .re-info-list label { min-width: 200px; width: 200px; flex-shrink: 0; padding-right: 16px; margin: 0; color: #6c757d; }
    .re-stat { border-radius: 8px; padding: 18px; }
    .re-stat h4 { margin: 0; font-size: 26px; }
</style>
