@extends('layouts.app')
{{-- F11 phase 2: an insurance product of the partner (new / edit), the same fields as the admin's product form: the admin's
     engine checks and saves it (partner forced to this company, currency of one of its regions). PDF documents go to Firebase
     Storage (financial_resources/insurance_products/...) from the browser; their paths are sent with the form. --}}
@section('content')
@php extract(\App\Services\PartnerInsurance::viewHelpers()); @endphp
@php
    use App\Services\PartnerInsurance as PI;
    $p = $product ?? [];
    $cur = $p['currency'] ?? old('currency', $currencies[0] ?? '');
    $v = function ($key, $default = '') use ($p) { return old($key, $p[$key] ?? $default); };
    $money = function ($value) use ($cur) { return PI::major($value, $cur); };
    $check = function ($key, $stored) { return old('_sent') ? (bool)old($key) : (bool)$stored; };
    $coverages = old('coverages', array_map(function ($c) use ($money) { return ['name' => $c['name'] ?? '', 'description' => $c['description'] ?? '', 'limit' => $money($c['limit'] ?? '')]; }, (array)($p['coverages'] ?? []))) ?: [['name' => '', 'description' => '', 'limit' => '']];
    $factorValues = function ($f) {
        if (($f['type'] ?? '') === 'select') {
            return implode("\n", array_map(function ($o) { return ($o['value'] ?? '') . ' | ' . ($o['label'] ?? '') . ' | ' . ($o['multiplier'] ?? 1); }, (array)($f['options'] ?? [])));
        }
        return implode("\n", array_map(function ($b) { return ($b['upTo'] ?? '') . ' = ' . ($b['multiplier'] ?? 1); }, (array)($f['bands'] ?? [])));
    };
    $factors = old('factors', array_map(function ($f) use ($factorValues) { return ['key' => $f['key'] ?? '', 'label' => $f['label'] ?? '', 'type' => $f['type'] ?? 'number', 'unit' => $f['unit'] ?? '',
        'min' => $f['min'] ?? '', 'max' => $f['max'] ?? '', 'values' => $factorValues($f)]; }, (array)($p['rating']['factors'] ?? []))) ?: [['key' => '', 'label' => '', 'type' => 'number', 'unit' => '', 'min' => '', 'max' => '', 'values' => '']];
    $loadings = (array)($p['rating']['frequencies'] ?? ['annual' => 0, 'monthly' => 5]);
@endphp
<div class="page-wrapper">
    @include('partner._top', ['pageTitle' => $id ? ($p['name'] ?? trans('lang.pi_product')) : trans('lang.pi_new_product')])
    <div class="container-fluid">
        <div class="card"><div class="card-body">
            @if (!$id && !$currencies)
                <div class="alert alert-warning">{{ trans('lang.pi_no_currency') }}</div>
            @else
            <form method="POST" action="{{ $id ? route('partner.insurance.products.update', $id) : route('partner.insurance.products.store') }}" id="pi_product_form">
                @csrf
                <input type="hidden" name="_sent" value="1">
                <h5>{{ trans('lang.pi_product') }}</h5>
                <div class="row">
                    <div class="col-md-6 form-group"><label for="pr-name">{{ trans('lang.re_name') }} <span class="text-danger">*</span></label>
                        <input type="text" id="pr-name" name="name" class="form-control" maxlength="200" value="{{ $v('name') }}" required></div>
                    <div class="col-md-3 form-group"><label for="pr-cat">{{ trans('lang.pi_category') }} <span class="text-danger">*</span></label>
                        <select id="pr-cat" name="category" class="form-control" required>
                            @foreach (PI::CATEGORIES as $c)<option value="{{ $c }}" {{ $v('category') === $c ? 'selected' : '' }}>{{ trans('lang.pi_cat_' . $c) }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3 form-group"><label for="pr-cur">{{ trans('lang.pt_currency') }} <span class="text-danger">*</span></label>
                        @if ($id)<input type="text" class="form-control" value="{{ $cur }}" disabled><div class="form-text text-muted small">{{ trans('lang.pi_currency_fixed') }}</div>
                        @else<select id="pr-cur" name="currency" class="form-control" required>
                            @foreach ($currencies as $c)<option value="{{ $c }}" {{ $cur === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach
                        </select>@endif</div>
                    <div class="col-md-3 form-group"><label for="pr-term">{{ trans('lang.pi_term_months') }} <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="120" id="pr-term" name="termMonths" class="form-control" value="{{ $v('termMonths', 12) }}" required></div>
                    <div class="col-md-3 form-group"><label for="pr-wait">{{ trans('lang.pi_waiting_days') }}</label>
                        <input type="number" min="0" id="pr-wait" name="waitingPeriodDays" class="form-control" value="{{ $v('waitingPeriodDays', 0) }}"></div>
                    <div class="col-md-3 form-group"><label for="pr-ded">{{ trans('lang.pi_deductible') }}</label>
                        <input type="text" inputmode="decimal" id="pr-ded" name="deductible" class="form-control" value="{{ old('deductible', $money($p['deductible'] ?? '')) }}"></div>
                    <div class="col-md-3 form-group"><label for="pr-order">{{ trans('lang.pi_order') }}</label>
                        <input type="number" id="pr-order" name="order" class="form-control" value="{{ $v('order', 0) }}"></div>
                    <div class="col-md-6 form-group"><label for="pr-status">{{ trans('lang.status') }}</label>
                        <select id="pr-status" name="status" class="form-control">
                            <option value="open" {{ $v('status', 'open') === 'open' ? 'selected' : '' }}>{{ trans('lang.pi_status_open') }}</option>
                            <option value="closed" {{ $v('status') === 'closed' ? 'selected' : '' }}>{{ trans('lang.pi_status_closed') }}</option>
                        </select></div>
                    <div class="col-md-6 form-group"><label class="d-block">&nbsp;</label>
                        <input type="checkbox" id="pr-pub" name="published" value="1" {{ $check('published', $p['published'] ?? false) ? 'checked' : '' }}>
                        <label for="pr-pub">{{ trans('lang.pi_published_help') }}</label></div>
                    <div class="col-md-12 form-group"><label for="pr-sum">{{ trans('lang.pi_summary') }}</label>
                        <input type="text" id="pr-sum" name="summary" class="form-control" value="{{ $v('summary') }}"></div>
                    <div class="col-md-12 form-group"><label for="pr-desc">{{ trans('lang.pi_description') }}</label>
                        <textarea id="pr-desc" name="description" class="form-control" rows="3">{{ $v('description') }}</textarea></div>
                </div>

                <h5 class="mt-3">{{ trans('lang.pi_coverages') }}</h5>
                <table class="table table-bordered table-sm mb-2" id="pr-coverages">
                    <thead><tr><th>{{ trans('lang.pi_coverage') }}</th><th>{{ trans('lang.pi_description') }}</th><th style="width:180px">{{ trans('lang.pi_limit') }}</th></tr></thead>
                    <tbody>
                    @foreach (array_values($coverages) as $i => $c)
                        <tr><td><input type="text" name="coverages[{{ $i }}][name]" class="form-control" value="{{ $c['name'] ?? '' }}" aria-label="{{ trans('lang.pi_coverage') }}"></td>
                            <td><input type="text" name="coverages[{{ $i }}][description]" class="form-control" value="{{ $c['description'] ?? '' }}" aria-label="{{ trans('lang.pi_description') }}"></td>
                            <td><input type="text" inputmode="decimal" name="coverages[{{ $i }}][limit]" class="form-control" value="{{ $c['limit'] ?? '' }}" aria-label="{{ trans('lang.pi_limit') }}"></td></tr>
                    @endforeach
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-primary pi-add-row" data-table="#pr-coverages"><i class="fa fa-plus"></i> {{ trans('lang.pi_another_coverage') }}</button>
                <div class="form-group mt-3"><label for="pr-excl">{{ trans('lang.pi_exclusions') }}</label>
                    <textarea id="pr-excl" name="exclusions" class="form-control" rows="3" placeholder="{{ trans('lang.pi_one_per_line') }}">{{ old('exclusions', implode("\n", (array)($p['exclusions'] ?? []))) }}</textarea></div>

                <h5 class="mt-3">{{ trans('lang.pi_pricing') }}</h5>
                <p class="text-muted small">{{ trans('lang.pi_pricing_help') }}</p>
                <div class="row">
                    <div class="col-md-4 form-group"><label for="pr-base">{{ trans('lang.pi_base_premium') }}</label>
                        <input type="text" inputmode="decimal" id="pr-base" name="basePremium" class="form-control" value="{{ old('basePremium', $money($p['rating']['basePremium'] ?? '')) }}"></div>
                    <div class="col-md-8 form-group"><label>{{ trans('lang.pi_frequencies') }}</label>
                        <table class="table table-bordered table-sm mb-0"><thead><tr><th>{{ trans('lang.pi_offered') }}</th><th style="width:160px">{{ trans('lang.pi_loading') }} (%)</th></tr></thead><tbody>
                        @foreach (PI::FREQUENCIES as $k)
                            <tr><td><input type="checkbox" id="fq-{{ $k }}" name="frequencyOn[{{ $k }}]" value="1" {{ (old('_sent') ? old('frequencyOn.' . $k) : array_key_exists($k, $loadings)) ? 'checked' : '' }}>
                                <label for="fq-{{ $k }}">{{ trans('lang.pi_freq_' . $k) }}</label></td>
                                <td><input type="text" inputmode="decimal" name="loading[{{ $k }}]" class="form-control form-control-sm" value="{{ old('loading.' . $k, $loadings[$k] ?? '') }}" aria-label="{{ trans('lang.pi_loading') }}"></td></tr>
                        @endforeach
                        </tbody></table></div>
                </div>
                <label>{{ trans('lang.pi_factors') }}</label>
                <div class="table-responsive"><table class="table table-bordered table-sm mb-2" id="pr-factors">
                    <thead><tr><th style="width:110px">{{ trans('lang.pi_key') }}</th><th>{{ trans('lang.pi_question') }}</th><th style="width:110px">{{ trans('lang.pi_type') }}</th><th style="width:80px">{{ trans('lang.pi_unit') }}</th><th style="width:70px">Min</th><th style="width:70px">Max</th><th>{{ trans('lang.pi_multipliers') }}</th></tr></thead>
                    <tbody>
                    @foreach (array_values($factors) as $i => $f)
                        <tr><td><input type="text" name="factors[{{ $i }}][key]" class="form-control" value="{{ $f['key'] ?? '' }}" placeholder="age" aria-label="{{ trans('lang.pi_key') }}"></td>
                            <td><input type="text" name="factors[{{ $i }}][label]" class="form-control" value="{{ $f['label'] ?? '' }}" aria-label="{{ trans('lang.pi_question') }}"></td>
                            <td><select name="factors[{{ $i }}][type]" class="form-control" aria-label="{{ trans('lang.pi_type') }}">
                                <option value="number" {{ ($f['type'] ?? '') !== 'select' ? 'selected' : '' }}>{{ trans('lang.pi_type_number') }}</option>
                                <option value="select" {{ ($f['type'] ?? '') === 'select' ? 'selected' : '' }}>{{ trans('lang.pi_type_list') }}</option></select></td>
                            <td><input type="text" name="factors[{{ $i }}][unit]" class="form-control" value="{{ $f['unit'] ?? '' }}" aria-label="{{ trans('lang.pi_unit') }}"></td>
                            <td><input type="text" name="factors[{{ $i }}][min]" class="form-control" value="{{ $f['min'] ?? '' }}" aria-label="Min"></td>
                            <td><input type="text" name="factors[{{ $i }}][max]" class="form-control" value="{{ $f['max'] ?? '' }}" aria-label="Max"></td>
                            <td><textarea name="factors[{{ $i }}][values]" class="form-control" rows="3" aria-label="{{ trans('lang.pi_multipliers') }}">{{ $f['values'] ?? '' }}</textarea></td></tr>
                    @endforeach
                    </tbody>
                </table></div>
                <button type="button" class="btn btn-sm btn-outline-primary pi-add-row" data-table="#pr-factors"><i class="fa fa-plus"></i> {{ trans('lang.pi_another_factor') }}</button>
                <div class="form-text text-muted small">{{ trans('lang.pi_factors_help') }}</div>

                <h5 class="mt-3">{{ trans('lang.pi_terms_documents') }}</h5>
                <div class="form-group"><label for="pr-terms">{{ trans('lang.pi_terms') }}</label>
                    <textarea id="pr-terms" name="terms" class="form-control" rows="8">{{ $v('terms') }}</textarea>
                    <div class="form-text text-muted small">{{ $id ? trans('lang.pi_terms_version', ['n' => (int)($p['termsVersion'] ?? 1)]) : trans('lang.pi_terms_help') }}</div></div>
                @if (!empty($p['documents']))
                    <table class="table table-bordered table-sm mb-3" id="pr-docs">
                        <thead><tr><th>{{ trans('lang.re_document') }}</th><th style="width:140px">{{ trans('lang.pi_remove') }}</th></tr></thead>
                        <tbody>
                        @foreach ((array)$p['documents'] as $i => $d)
                            <tr><td><a href="{{ route('partner.insurance.products.document', [$id, $i]) }}" target="_blank" rel="noopener">{{ $d['name'] ?? trans('lang.re_document') }}</a></td>
                                <td><input type="checkbox" id="doc-rm-{{ $i }}" name="removeDocuments[]" value="{{ $i }}"> <label for="doc-rm-{{ $i }}">{{ trans('lang.pi_remove') }}</label></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                @include('partner.insurance._pdf_upload', ['folder' => 'financial_resources/insurance_products/' . $ptPartner['id'] . '/'])
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    <a href="{{ route('partner.insurance.products') }}" class="btn btn-default">{{ trans('lang.pi_back') }}</a>
                </div>
            </form>
            @endif
        </div></div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    /* A new row: a copy of the first, emptied, its [n] index moved past the last one (as the admin's product form). */
    $(document).on('click', '.pi-add-row', function () {
        var $body = $($(this).data('table')).find('tbody');
        var n = $body.find('tr').length;
        var $row = $body.find('tr:first').clone();
        $row.find('input, textarea, select').each(function () {
            this.name = this.name.replace(/\[\d+\]/, '[' + n + ']');
            if (this.tagName === 'SELECT') { this.selectedIndex = 0; } else { $(this).val(''); }
        });
        $body.append($row);
    });
</script>
@stack('pi_scripts')
@endsection
