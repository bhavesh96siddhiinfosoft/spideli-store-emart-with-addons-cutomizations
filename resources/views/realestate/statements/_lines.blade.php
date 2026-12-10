{{-- RE9: the body of a monthly statement ($data of RealEstateStatement::owner / agency, $kind owner | agency). --}}
@php
    use App\Services\RealEstateAgency as RA;
    $fmt = function ($v, $c) { return RA::amount($v, $c); };
    $day = function ($v) { return $v instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($v)->setTimezone(new DateTimeZone('UTC'))->format('d M Y') : ''; };
    $via = function ($v) { return trans('lang.rst_via_' . ($v === 'spideli' ? 'spideli' : 'outside')); };
    $groups = $kind === 'owner' ? $data['properties'] : ($data['lines'] ? ['_' => ['title' => '', 'lines' => $data['lines'], 'totals' => $data['totals']]] : []);
@endphp
@if ($kind === 'agency')
    <div class="row mb-3" id="rst_agency_figures">
        <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.rst_properties') }}</div><div class="h5 mb-0">{{ $data['properties'] }}</div></div>
        <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.rst_rented') }}</div><div class="h5 mb-0">{{ $data['rented'] }}@if ($data['properties']) <small class="text-muted">({{ round($data['rented'] * 100 / max(1, $data['properties'])) }} %)</small>@endif</div></div>
        <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.rst_estimates_done') }}</div><div class="h5 mb-0">{{ count($data['estimates']) }}</div></div>
        <div class="col-sm-3"><div class="small text-muted">{{ trans('lang.rst_owed') }}</div><div class="h5 mb-0" id="rst_owed">@forelse ($data['owed'] as $c => $v){{ $fmt($v, $c) }} @empty 0 @endforelse</div></div>
    </div>
@endif
@forelse ($groups as $pid => $g)
    @if ($kind === 'owner')<h5 class="mt-3 mb-2">{{ $g['title'] }}</h5>@endif
    <div class="table-responsive">
    <table class="table table-sm table-bordered rst-lines">
        <thead><tr>@if ($kind === 'agency')<th>{{ trans('lang.re_property') }}</th>@endif<th>{{ trans('lang.rel_month') }}</th><th>{{ trans('lang.rst_paid_on') }}</th><th>{{ trans('lang.rst_how') }}</th>
            <th class="text-right">{{ trans('lang.rel_amount') }}</th><th class="text-right">{{ trans('lang.rst_commission') }}</th><th class="text-right">{{ trans('lang.rst_fee') }}</th>
            <th class="text-right">{{ trans('lang.rst_repairs') }}</th><th class="text-right">{{ trans($kind === 'owner' ? 'lang.rst_net_owner' : 'lang.rst_net') }}</th></tr></thead>
        <tbody>
        @foreach ($g['lines'] as $l)
            <tr>@if ($kind === 'agency')<td>{{ $l['propertyTitle'] }}</td>@endif<td>{{ $l['period'] }}</td><td>{{ $day($l['paidAt']) }}</td><td>{{ $via($l['via']) }}</td>
                <td class="text-right">{{ $fmt($l['amount'], $l['currency']) }}</td><td class="text-right">{{ $fmt($l['commission'], $l['currency']) }}</td><td class="text-right">{{ $fmt($l['fee'], $l['currency']) }}</td>
                <td class="text-right">{{ $fmt($l['repairs'], $l['currency']) }}</td><td class="text-right font-weight-bold">{{ $fmt($l['net'], $l['currency']) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot>@foreach ($g['totals'] as $c => $t)<tr class="font-weight-bold rst-total"><td colspan="{{ $kind === 'agency' ? 4 : 3 }}">{{ trans('lang.rst_total') }} ({{ $t['count'] }})</td>
            <td class="text-right">{{ $fmt($t['amount'], $c) }}</td><td class="text-right">{{ $fmt($t['commission'], $c) }}</td><td class="text-right">{{ $fmt($t['fee'], $c) }}</td><td class="text-right">{{ $fmt($t['repairs'], $c) }}</td><td class="text-right">{{ $fmt($t['net'], $c) }}</td></tr>@endforeach</tfoot>
    </table>
    </div>
@empty
    <p class="text-muted" id="rst_no_rents">{{ trans('lang.rst_no_rents') }}</p>
@endforelse
@if ($kind === 'owner' && count($data['properties']) > 1)
    <h5 class="mt-3 mb-2">{{ trans('lang.rst_all_properties') }}</h5>
    <table class="table table-sm table-bordered" id="rst_grand">
        <thead><tr><th></th><th class="text-right">{{ trans('lang.rel_amount') }}</th><th class="text-right">{{ trans('lang.rst_commission') }}</th><th class="text-right">{{ trans('lang.rst_fee') }}</th><th class="text-right">{{ trans('lang.rst_repairs') }}</th><th class="text-right">{{ trans('lang.rst_net_owner') }}</th></tr></thead>
        <tbody>@foreach ($data['totals'] as $c => $t)<tr class="font-weight-bold"><td>{{ trans('lang.rst_total') }} ({{ $t['count'] }})</td><td class="text-right">{{ $fmt($t['amount'], $c) }}</td><td class="text-right">{{ $fmt($t['commission'], $c) }}</td><td class="text-right">{{ $fmt($t['fee'], $c) }}</td><td class="text-right">{{ $fmt($t['repairs'], $c) }}</td><td class="text-right">{{ $fmt($t['net'], $c) }}</td></tr>@endforeach</tbody>
    </table>
@endif
<p class="small text-muted">{{ trans('lang.rst_help_' . $kind) }}</p>
@if (!empty($data['unpaid']))
    <h5 class="mt-3 mb-2">{{ trans('lang.rst_unpaid') }}</h5>
    <table class="table table-sm table-bordered" id="rst_unpaid">
        <thead><tr><th>{{ trans('lang.re_property') }}</th><th>{{ trans('lang.rel_month') }}</th><th>{{ trans('lang.status') }}</th><th class="text-right">{{ trans('lang.rel_amount') }}</th></tr></thead>
        <tbody>@foreach ($data['unpaid'] as $r)<tr><td>{{ $r['propertyTitle'] ?? '' }}</td><td>{{ $r['period'] ?? '' }}</td><td>{{ trans('lang.rel_rent_' . (in_array($r['status'] ?? '', ['due', 'late', 'declared'], true) ? $r['status'] : 'due')) }}</td><td class="text-right">{{ $fmt($r['amount'] ?? 0, $r['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
@if ($kind === 'owner' && !empty($data['ownerRepairs']))
    <h5 class="mt-3 mb-2">{{ trans('lang.rst_owner_repairs') }}</h5>
    <table class="table table-sm table-bordered" id="rst_repairs">
        <tbody>@foreach ($data['ownerRepairs'] as $x)<tr><td>{{ $x['propertyTitle'] ?? '' }}</td><td>{{ $x['title'] ?? '' }}</td><td>{{ $x['doneOn'] ?? '' }}</td><td class="text-right">{{ $fmt($x['cost'] ?? 0, $x['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
@if ($kind === 'agency' && $data['estimates'])
    <h5 class="mt-3 mb-2">{{ trans('lang.rst_estimates_done') }}</h5>
    <table class="table table-sm table-bordered" id="rst_estimates">
        <tbody>@foreach ($data['estimates'] as $q)<tr><td>{{ $day($q['answeredAt'] ?? null) }}</td><td>{{ trim((string)($q['estimateOf']['address'] ?? '') . ' ' . (string)($q['estimateOf']['city'] ?? '')) }}</td><td class="text-right">{{ $fmt($q['agencyEarning'] ?? 0, $q['currency'] ?? '') }}</td></tr>@endforeach</tbody>
    </table>
@endif
