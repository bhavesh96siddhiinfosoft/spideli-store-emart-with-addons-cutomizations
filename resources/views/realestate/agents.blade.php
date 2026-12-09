@extends('layouts.app')
{{-- Real Estate agency (Store panel part 3, user 9 Dec): its agents. The owner adds them (the sign-in is created on the
     server) and switches them off / on. Agents sign in with "Real estate agency" and work on the properties and requests. --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('realestate._top', ['pageTitle' => trans('lang.re_agents')])
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h4 class="mb-1">{{ trans('lang.re_agents') }}</h4><p class="mb-0 text-muted">{{ trans('lang.re_agents_help') }}</p></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0" id="re_agents">
                                <thead><tr><th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.re_login_email') }}</th><th>{{ trans('lang.phone') }}</th><th>{{ trans('lang.re_properties') }}</th><th>{{ trans('lang.status') }}</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($agents as $uid => $a)
                                    @php $on = ($a['active'] ?? true) !== false; @endphp
                                    <tr>
                                        <td>{{ trim(($a['firstName'] ?? '') . ' ' . ($a['lastName'] ?? '')) }}<div class="small text-muted">{{ RA::display($a['createdAt'] ?? null) }}</div></td>
                                        <td>{{ $a['email'] ?? '' }}</td>
                                        <td>{{ trim(($a['countryCode'] ?? '') . ' ' . ($a['phoneNumber'] ?? '')) }}</td>
                                        <td>{{ (int)($counts[$uid] ?? 0) }}</td>
                                        <td><span class="badge {{ $on ? 'badge-success' : 'badge-secondary' }}">{{ $on ? trans('lang.re_agent_active') : trans('lang.re_agent_off_label') }}</span></td>
                                        <td>
                                            <form method="POST" action="{{ route('re.agents.active', $uid) }}" class="re-agent-toggle" onsubmit="return confirm({{ json_encode($on ? trans('lang.re_agent_off_confirm') : trans('lang.re_agent_on_confirm')) }})">
                                                @csrf<input type="hidden" name="active" value="{{ $on ? '0' : '1' }}">
                                                <button type="submit" class="btn btn-sm {{ $on ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $on ? trans('lang.re_switch_off') : trans('lang.re_switch_on') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted">{{ trans('lang.re_no_agents') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">{{ trans('lang.re_add_agent') }}</h4></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('re.agents.store') }}" id="re_agent_form" autocomplete="off">
                            @csrf
                            <div class="form-group"><label for="ag_first">{{ trans('lang.first_name') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="ag_first" name="firstName" maxlength="60" required value="{{ old('firstName') }}"></div>
                            <div class="form-group"><label for="ag_last">{{ trans('lang.last_name') }}</label>
                                <input type="text" class="form-control" id="ag_last" name="lastName" maxlength="60" value="{{ old('lastName') }}"></div>
                            <div class="form-group"><label for="ag_email">{{ trans('lang.re_login_email') }} <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="ag_email" name="email" maxlength="160" required value="{{ old('email') }}" autocomplete="off">
                                <div class="form-text text-muted small">{{ trans('lang.re_agent_email_help') }}</div></div>
                            <div class="form-group"><label for="ag_phone">{{ trans('lang.phone') }} <span class="text-danger">*</span></label>
                                <div style="display:flex;gap:8px"><input type="text" class="form-control" style="flex:0 0 80px;width:80px" name="countryCode" maxlength="6" required value="{{ old('countryCode', $defaultCode) }}" aria-label="{{ trans('lang.reo_country_code') }}">
                                    <input type="text" class="form-control" style="flex:1 1 auto;min-width:0" id="ag_phone" name="phoneNumber" maxlength="20" required value="{{ old('phoneNumber') }}"></div></div>
                            <div class="form-group"><label for="ag_pass">{{ trans('lang.password') }} <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="ag_pass" name="password" minlength="8" maxlength="64" required autocomplete="new-password">
                                <div class="form-text text-muted small">{{ trans('lang.re_agent_password_help') }}</div></div>
                            <div class="form-group"><label for="ag_pass2">{{ trans('lang.re_password_again') }} <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="ag_pass2" name="password_confirmation" minlength="8" maxlength="64" required autocomplete="new-password"></div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-user-plus"></i> {{ trans('lang.re_add_agent') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
