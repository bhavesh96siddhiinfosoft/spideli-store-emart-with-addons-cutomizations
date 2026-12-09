{{-- Real Estate property owner pages: title, breadcrumb, the messages, and whether the admin has approved the owner
     (Owners > Approval Pending Owners: documents verified, or auto-verified). Params: $pageTitle. --}}
@php $reoApproved = App\Services\RealEstateAgency::ownerApproved($reOwner); @endphp
<div class="row page-titles">
    <div class="col-md-5 align-self-center">
        <h3 class="text-themecolor">{{ $pageTitle }}</h3>
    </div>
    <div class="col-md-7 align-self-center">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('reo.dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </div>
</div>
<div class="container-fluid pb-0">
    @if (session('re_ok'))<div class="alert alert-success">{{ session('re_ok') }}</div>@endif
    @if (session('re_error'))<div class="alert alert-danger">{{ session('re_error') }}</div>@endif
    @if (!empty($error))<div class="alert alert-danger">{{ $error }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
    @if (!$reoApproved)
        <div class="alert alert-warning" id="reo_verification_notice">{{ trans('lang.reo_verification_pending') }}</div>
    @endif
</div>
<style>
    .re-stat { border-radius: 8px; padding: 18px; }
    .re-stat h4 { margin: 0; font-size: 26px; }
</style>
