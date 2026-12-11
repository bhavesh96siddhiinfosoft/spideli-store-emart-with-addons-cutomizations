{{-- F11 Partner Panel pages: title, breadcrumb, the messages, and the company's approval state. Params: $pageTitle. --}}
@php
    $ptVer = (string)($ptPartner['verification']['status'] ?? 'pending');
    $ptApproved = \App\Services\Partner::approved($ptPartner);
@endphp
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('partner.dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
<div class="container-fluid pb-0">
    @if (session('re_ok'))<div class="alert alert-success">{{ session('re_ok') }}</div>@endif
    @if (session('re_error'))<div class="alert alert-danger">{{ session('re_error') }}</div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if (!$ptApproved)
        <div class="alert {{ $ptVer === 'refused' ? 'alert-danger' : 'alert-warning' }}" id="pt_verification_notice">
            {{ trans('lang.pt_verification_' . ($ptVer === 'refused' ? 'refused' : 'pending')) }}
            @if ($ptVer === 'refused' && !empty($ptPartner['verification']['reason']))<div class="small mt-1">{{ $ptPartner['verification']['reason'] }}</div>@endif
        </div>
    @endif
</div>
<style>
    .pt-stat { border-radius: 8px; padding: 18px; }
    .pt-stat h4 { margin: 0; font-size: 26px; }
</style>
