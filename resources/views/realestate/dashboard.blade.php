@extends('layouts.app')
{{-- Real Estate agency: its dashboard (verification and documents, properties by status, new requests). --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; $isOwner = ($reUser['role'] ?? '') === 'agency'; @endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_dashboard') . ' - ' . ($reAgency['name'] ?? '')])
    <div class="container-fluid">
        <div class="row">
            @foreach ([
                ['published', trans('lang.re_status_published'), '#e6f4ea'],
                ['pending', trans('lang.re_status_pending'), '#fff4e5'],
                ['draft', trans('lang.re_status_draft'), '#eef1f6'],
                ['refused', trans('lang.re_status_refused'), '#fdecea'],
            ] as [$st, $label, $bg])
                <div class="col-md-3 mb-3"><div class="re-stat" style="background:{{ $bg }}"><h4>{{ (int)($byStatus[$st] ?? 0) }}</h4><div>{{ $label }}</div></div></div>
            @endforeach
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_requests_received') }}</h4></div>
                    <div class="card-body">
                        <p class="mb-1"><strong id="re_new_requests">{{ $newRequests }}</strong> {{ trans('lang.re_new_requests') }} · {{ $requestCount }} {{ trans('lang.re_in_total') }}</p>
                        <a href="{{ route('re.requests') }}" class="btn btn-sm btn-primary">{{ trans('lang.re_requests_received') }}</a>
                        <a href="{{ route('re.properties') }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.re_properties') }} ({{ $propertyCount }})</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_documents') }}</h4></div>
                    <div class="card-body">
                        @if (!$docs['rows'])
                            <p class="text-muted mb-0">{{ trans('lang.re_no_docs_asked') }}</p>
                        @else
                            <ul class="list-unstyled mb-2">
                                @foreach ($docs['rows'] as $d)
                                    <li>{{ $d['name'] }}@if ($d['required']) <span class="text-danger">*</span>@endif
                                        <span class="badge {{ RA::badge($d['status']) }}">{{ trans('lang.re_doc_' . $d['status']) }}</span></li>
                                @endforeach
                            </ul>
                            @if ($isOwner)<a href="{{ route('re.documents') }}" class="btn btn-sm btn-primary">{{ trans('lang.re_documents') }}</a>@endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
