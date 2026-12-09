@extends('layouts.app')
{{-- Real Estate property owner: dashboard (approval and documents, their properties by status, new requests). --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('realestate.owner._top', ['pageTitle' => trans('lang.re_dashboard') . ' - ' . trim(($reOwner['firstName'] ?? '') . ' ' . ($reOwner['lastName'] ?? ''))])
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
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.reo_my_properties') }}</h4></div>
                    <div class="card-body">
                        <p class="mb-1"><strong id="reo_property_count">{{ $propertyCount }}</strong> {{ trans('lang.re_in_total') }} · {{ $byAgency }} {{ trans('lang.reo_managed_by_agency') }}</p>
                        <p class="mb-1"><strong id="reo_new_requests">{{ $newRequests }}</strong> {{ trans('lang.re_new_requests') }} · {{ $requestCount }} {{ trans('lang.re_in_total') }}</p>
                        <a href="{{ route('reo.properties') }}" class="btn btn-sm btn-primary">{{ trans('lang.reo_my_properties') }}</a>
                        <a href="{{ route('reo.requests') }}" class="btn btn-sm btn-outline-primary">{{ trans('lang.re_requests_received') }}</a>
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
                                    <li>{{ $d['title'] }} <span class="badge {{ RA::badge($d['status'] === 'rejected' ? 'refused' : ($d['status'] === 'uploaded' ? 'pending' : $d['status'])) }}">{{ trans('lang.reo_doc_' . $d['status']) }}</span></li>
                                @endforeach
                            </ul>
                            <a href="{{ route('reo.documents') }}" class="btn btn-sm btn-primary">{{ trans('lang.re_documents') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
