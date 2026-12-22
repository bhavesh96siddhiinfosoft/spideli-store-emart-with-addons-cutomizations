@extends('layouts.app')
{{-- Spideli Travel: the company's operators (counter and boarding staff, T7 / T11). The owner adds them on their own page (the
     sign-in is made on the server), changes, switches off / on and deletes them (user, 22 Dec: a DataTable as the store's
     other lists, with tick boxes, "Delete all" and an Actions column). Operators sign in with "Transport company". --}}
@section('content')
@php use App\Services\RealEstateAgency as RA; @endphp
<div class="page-wrapper">
    @include('travel._top', ['pageTitle' => trans('lang.trs_operators')])
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs align-items-end card-header-tabs w-100">
                    <li class="nav-item active"><a class="nav-link" href="{{ route('tr.operators') }}"><i class="fa fa-list mr-2"></i>{{ trans('lang.trs_operators') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('tr.operators.create') }}" id="tr_operator_add"><i class="fa fa-plus mr-2"></i>{{ trans('lang.trs_add_operator') }}</a></li>
                </ul>
            </div>
            <div class="card-body">
                <p class="text-muted">{{ trans('lang.trs_operators_help') }}</p>
                <div class="table-responsive m-t-10">
                    <table class="display table table-hover table-striped table-bordered" id="tr_operators" width="100%">
                        <thead><tr>
                            <th class="delete-all no-sort"><input type="checkbox" class="checkbox_is_check" id="tr_operators_all"><label class="col-3 control-label" for="tr_operators_all">
                                <a id="tr_operators_delete" class="do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete"></i> {{ trans('lang.all') }}</a></label></th>
                            <th>{{ trans('lang.re_name') }}</th><th>{{ trans('lang.re_login_email') }}</th><th>{{ trans('lang.phone') }}</th>
                            <th>{{ trans('lang.status') }}</th><th>{{ trans('lang.trs_added_on') }}</th><th class="no-sort">{{ trans('lang.actions') }}</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($operators as $uid => $a)
                            @php $on = ($a['active'] ?? true) !== false; $name = trim(($a['firstName'] ?? '') . ' ' . ($a['lastName'] ?? '')); @endphp
                            <tr>
                                <td class="delete-all"><input type="checkbox" id="tr_op_{{ $uid }}" class="tr-tick checkbox_is_check" value="{{ $uid }}"><label class="col-3 control-label" for="tr_op_{{ $uid }}"></label></td>
                                <td><a href="{{ route('tr.operators.edit', $uid) }}">{{ $name !== '' ? $name : ($a['email'] ?? '') }}</a></td>
                                <td>{{ $a['email'] ?? '' }}</td>
                                <td style="white-space:nowrap">{{ trim(($a['countryCode'] ?? '') . ' ' . ($a['phoneNumber'] ?? '')) }}</td>
                                <td data-order="{{ $on ? 1 : 0 }}">
                                    <label class="switch mb-0" data-toggle="tooltip" title="{{ $on ? trans('lang.re_switch_off') : trans('lang.re_switch_on') }}">
                                        <input type="checkbox" class="tr-op-toggle" {{ $on ? 'checked' : '' }} data-url="{{ route('tr.operators.active', $uid) }}"
                                            data-confirm="{{ $on ? trans('lang.trs_operator_off_confirm') : trans('lang.trs_operator_on_confirm') }}" aria-label="{{ trans('lang.status') }}">
                                        <span class="slider round"></span></label>
                                    <div class="small {{ $on ? 'text-success' : 'text-muted' }}">{{ $on ? trans('lang.trs_operator_active') : trans('lang.trs_operator_off_label') }}</div>
                                </td>
                                <td data-order="{{ RA::ts($a['createdAt'] ?? null) }}" style="white-space:nowrap">{{ RA::display($a['createdAt'] ?? null) }}</td>
                                <td><span class="action-btn">
                                    <a href="{{ route('tr.operators.edit', $uid) }}" data-toggle="tooltip" title="{{ trans('lang.edit') }}"><i class="fa fa-edit"></i></a>
                                    <a href="javascript:void(0)" class="do_not_delete tr-op-delete" data-id="{{ $uid }}" data-toggle="tooltip" title="{{ trans('lang.delete') }}"><i class="fa fa-trash"></i></a>
                                </span></td>
                            </tr>
                        @empty
                            <tr class="tr-empty"><td colspan="7" class="text-muted">{{ trans('lang.trs_no_operators') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<form method="POST" action="{{ route('tr.operators.delete') }}" id="tr_operators_delete_form" class="d-none">@csrf</form>
<form method="POST" action="" id="tr_operator_active_form" class="d-none">@csrf<input type="hidden" name="active" value=""></form>
@endsection
@section('scripts')
@include('travel._datatable')
<script>
    $(function () {
        trDataTable('#tr_operators', { order: [[5, 'desc']], tick: { all: '#tr_operators_all', link: '#tr_operators_delete', form: '#tr_operators_delete_form',
            none: {!! json_encode(trans('lang.please_select_any_one_record')) !!}, confirm: {!! json_encode(trans('lang.trs_operators_delete_confirm')) !!} } });
        $(document).on('click', '.tr-op-delete', function () {
            if (confirm({!! json_encode(trans('lang.trs_operator_delete_confirm')) !!})) { trPostIds('#tr_operators_delete_form', [$(this).data('id')]); }
        });
        $(document).on('change', '.tr-op-toggle', function () {
            var $c = $(this);
            if (!confirm($c.data('confirm'))) { $c.prop('checked', !$c.prop('checked')); return; }
            var $f = $('#tr_operator_active_form');
            $f.attr('action', $c.data('url')).find('input[name=active]').val($c.prop('checked') ? '1' : '0');
            $f[0].submit();
        });
    });
</script>
@endsection
