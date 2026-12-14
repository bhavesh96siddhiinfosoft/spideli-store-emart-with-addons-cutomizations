@extends('layouts.app')
{{-- F11 phase 3: one security / IPO / stock collection of the finance company. The fields, their types and choices come
     from the admin's schema (App\Finance\Content::SCHEMAS); the admin's engine checks and saves the record. --}}
@section('content')
@php
    use App\Services\PartnerFinance as PF;
    $r = $record ?? [];
    $val = function ($key, $type) use ($r) {
        $v = old($key, $r[$key] ?? null);
        if ($v instanceof \DateTimeInterface) {
            $d = \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone(config('app.timezone')));
            return $type === 'datetime' ? $d->format('Y-m-d\TH:i') : $d->format('Y-m-d');
        }
        return $v;
    };
    $label = function ($key, $f) { return \Illuminate\Support\Facades\Lang::has('lang.pf_f_' . $key) ? trans('lang.pf_f_' . $key) : ($f[1] ?? $key); };
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => trans('lang.pf_kind_' . $kind)])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            @if (!empty($schema['help']))<p class="text-muted small">{{ trans('lang.pf_kind_help_' . $kind) }}</p>@endif
            <form method="POST" action="{{ $id ? route('partner.finance.content.update', [$kind, $id]) : route('partner.finance.content.store', $kind) }}" id="pf_content_form">
                @csrf
                <div class="row">
                @foreach ($schema['fields'] as $key => $f)
                    @php $type = $f[0]; $v = $val($key, $type); $req = !empty($f['req']); @endphp
                    <div class="{{ in_array($type, ['textarea', 'multiselect'], true) ? 'col-md-12' : 'col-md-4' }} form-group">
                        @if ($type === 'bool')
                            <label class="d-block">&nbsp;</label>
                            <input type="checkbox" id="cf-{{ $key }}" name="{{ $key }}" value="1" {{ old('_sent') ? (old($key) ? 'checked' : '') : (!empty($v) ? 'checked' : '') }}>
                            <label for="cf-{{ $key }}">{{ $label($key, $f) }}</label>
                        @else
                            <label for="cf-{{ $key }}">{{ $label($key, $f) }}@if ($req) <span class="text-danger">*</span>@endif</label>
                            @if ($type === 'select')
                                <select id="cf-{{ $key }}" name="{{ $key }}" class="form-control" {{ $req ? 'required' : '' }}>
                                    @if (!$req)<option value=""></option>@endif
                                    @foreach ($f['options'] as $ok => $ol)<option value="{{ $ok }}" {{ (string)$v === (string)$ok ? 'selected' : '' }}>{{ \Illuminate\Support\Facades\Lang::has('lang.pf_o_' . $ok) ? trans('lang.pf_o_' . $ok) : $ol }}</option>@endforeach
                                </select>
                            @elseif ($type === 'multiselect')
                                <select id="cf-{{ $key }}" name="{{ $key }}[]" class="form-control" multiple size="8" {{ $req ? 'required' : '' }}>
                                    @foreach ($choices as $cid => $cl)<option value="{{ $cid }}" {{ in_array($cid, (array)$v, true) ? 'selected' : '' }}>{{ $cl }}</option>@endforeach
                                </select>
                            @elseif ($type === 'textarea')
                                <textarea id="cf-{{ $key }}" name="{{ $key }}" class="form-control" rows="3" {{ $req ? 'required' : '' }}>{{ $v }}</textarea>
                            @else
                                <input type="{{ ['date' => 'date', 'datetime' => 'datetime-local', 'url' => 'url', 'int' => 'number'][$type] ?? 'text' }}" id="cf-{{ $key }}" name="{{ $key }}" class="form-control"
                                    {{ $type === 'number' ? 'inputmode=decimal' : '' }} {{ isset($f['max']) && $type === 'text' ? 'maxlength=' . (int)$f['max'] : '' }} value="{{ is_scalar($v) ? $v : '' }}" {{ $req ? 'required' : '' }}>
                            @endif
                            @if (!empty($f['help']))<div class="form-text text-muted small">{{ $f['help'] }}</div>@endif
                        @endif
                    </div>
                @endforeach
                </div>
                <input type="hidden" name="_sent" value="1">
                <div class="text-center mt-3">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    <a href="{{ route('partner.finance.content', $kind) }}" class="btn btn-default">{{ trans('lang.pi_back') }}</a>
                </div>
            </form>
        </div></div>
    </div>
</div>
@endsection
