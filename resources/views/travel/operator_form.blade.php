@extends('layouts.app')
{{-- Spideli Travel: add an operator, or change one (user, 22 Dec: its own page, opened from "Add an operator" or the Edit action
     of the list). The phone code is the company region's, with its flag, and cannot be changed. On a change the password
     is optional: blank keeps the current one. --}}
@section('content')
@php
    $o = $operator ?? [];
    $isNew = !$operator;
    $action = $isNew ? route('tr.operators.store') : route('tr.operators.update', $operator['id']);
    $title = $isNew ? trans('lang.trs_add_operator') : trans('lang.trs_edit_operator');
@endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => $title, 'crumbs' => [trans('lang.trs_operators') => route('tr.operators')]])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs align-items-end card-header-tabs w-100">
                    <li class="nav-item"><a class="nav-link" href="{{ route('tr.operators') }}"><i class="fa fa-list mr-2"></i>{{ trans('lang.trs_operators') }}</a></li>
                    <li class="nav-item active"><a class="nav-link" href="{{ $isNew ? route('tr.operators.create') : 'javascript:void(0)' }}"><i class="fa {{ $isNew ? 'fa-plus' : 'fa-edit' }} mr-2"></i>{{ $title }}</a></li>
                </ul>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ $action }}" id="tr_operator_form" autocomplete="off">
                    @csrf
                    <div class="row restaurant_payout_create"><div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.trs_operator_details') }}</legend>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_first">{{ trans('lang.first_name') }} <span class="text-danger">*</span></label>
                                <div class="col-7"><input type="text" class="form-control" id="ag_first" name="firstName" maxlength="60" required value="{{ old('firstName', $o['firstName'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_last">{{ trans('lang.last_name') }}</label>
                                <div class="col-7"><input type="text" class="form-control" id="ag_last" name="lastName" maxlength="60" value="{{ old('lastName', $o['lastName'] ?? '') }}"></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_email">{{ trans('lang.re_login_email') }} <span class="text-danger">*</span></label>
                                <div class="col-7"><input type="email" class="form-control" id="ag_email" name="email" maxlength="160" required value="{{ old('email', $o['email'] ?? '') }}" autocomplete="off">
                                    <div class="form-text text-muted">{{ trans('lang.trs_operator_email_help') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_phone">{{ trans('lang.phone') }} <span class="text-danger">*</span></label>
                                <div class="col-7"><div style="display:flex;gap:8px">
                                    <span class="tr-phone-code" id="ag_code" title="{{ trans('lang.trs_phone_code_region') }}">
                                        @if ($phone['iso'] !== '')<img src="{{ asset('scss/icons/flag-icon-css/flags/' . strtolower($phone['iso']) . '.svg') }}" alt="{{ $phone['iso'] }}">@endif
                                        +{{ $phone['code'] }}</span>
                                    <input type="text" class="form-control" style="flex:1 1 auto;min-width:0;width:auto" id="ag_phone" name="phoneNumber" maxlength="20" required inputmode="tel" value="{{ old('phoneNumber', $o['phoneNumber'] ?? '') }}"></div>
                                    <div class="form-text text-muted">{{ trans('lang.trs_phone_code_region') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_pass">{{ $isNew ? trans('lang.password') : trans('lang.trs_new_password') }} @if ($isNew)<span class="text-danger">*</span>@endif</label>
                                <div class="col-7"><input type="password" class="form-control" id="ag_pass" name="password" minlength="8" maxlength="64" {{ $isNew ? 'required' : '' }} autocomplete="new-password">
                                    <div class="form-text text-muted">{{ $isNew ? trans('lang.trs_operator_password_help') : trans('lang.trs_operator_password_keep') }}</div></div></div>
                            <div class="form-group row width-50"><label class="col-3 control-label" for="ag_pass2">{{ trans('lang.re_password_again') }} @if ($isNew)<span class="text-danger">*</span>@endif</label>
                                <div class="col-7"><input type="password" class="form-control" id="ag_pass2" name="password_confirmation" minlength="8" maxlength="64" {{ $isNew ? 'required' : '' }} autocomplete="new-password"></div></div>
                        </fieldset>
                    </div></div>
                    <div class="form-group col-12 text-center btm-btn">
                        <button type="submit" class="btn btn-primary save-form-btn"><i class="fa {{ $isNew ? 'fa-user-plus' : 'fa-save' }}"></i> {{ $isNew ? trans('lang.trs_add_operator') : trans('lang.save') }}</button>
                        <a href="{{ route('tr.operators') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('travel._datatable')
@endsection
