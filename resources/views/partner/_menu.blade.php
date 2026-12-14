{{-- F11 Partner Panel menu (client, 11 Dec 2026: partners work in the Store panel). The owner manages the company (details,
     documents, staff, wallet); its staff see the dashboard (the selling pages come in phases 2-4). --}}
@php $ptIsOwner = ($authRole ?? '') === 'partner'; @endphp
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        <li class="{{ request()->routeIs('partner.dashboard') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.dashboard') }}" aria-expanded="false">
                <i class="mdi mdi-home"></i><span class="hide-menu">{{ trans('lang.dashboard') }}</span></a></li>
        @if (isset($ptPartner) && \App\Services\Partner::type($ptPartner) === 'insurance')
            {{-- F11 phase 2: an insurance company (owner and staff) --}}
            <li class="{{ request()->routeIs('partner.insurance.products*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.insurance.products') }}" aria-expanded="false">
                    <i class="mdi mdi-umbrella"></i><span class="hide-menu">{{ trans('lang.pi_products') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.insurance.quotes*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.insurance.quotes') }}" aria-expanded="false">
                    <i class="mdi mdi-calculator"></i><span class="hide-menu">{{ trans('lang.pi_quotes') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.insurance.policies*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.insurance.policies') }}" aria-expanded="false">
                    <i class="mdi mdi-file-document-box"></i><span class="hide-menu">{{ trans('lang.pi_policies') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.insurance.claims*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.insurance.claims') }}" aria-expanded="false">
                    <i class="mdi mdi-alert-circle"></i><span class="hide-menu">{{ trans('lang.pi_claims') }}</span></a></li>
        @endif
        @if (isset($ptPartner) && \App\Services\Partner::type($ptPartner) === 'finance')
            {{-- F11 phase 3: a finance company (owner and staff) --}}
            <li class="{{ request()->routeIs('partner.finance.funds*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.finance.funds') }}" aria-expanded="false">
                    <i class="mdi mdi-chart-line"></i><span class="hide-menu">{{ trans('lang.pf_funds') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.finance.reports*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.finance.reports') }}" aria-expanded="false">
                    <i class="mdi mdi-file-chart"></i><span class="hide-menu">{{ trans('lang.pf_reports') }}</span></a></li>
            @foreach (['securities' => 'mdi-trending-up', 'ipos' => 'mdi-bell-ring', 'collections' => 'mdi-view-list'] as $k => $icon)
                <li class="{{ request()->routeIs('partner.finance.content*') && request()->route('kind') === $k ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.finance.content', $k) }}" aria-expanded="false">
                        <i class="mdi {{ $icon }}"></i><span class="hide-menu">{{ trans('lang.pf_kind_' . $k) }}</span></a></li>
            @endforeach
        @endif
        @if ($ptIsOwner)
            <li class="{{ request()->routeIs('partner.company*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.company') }}" aria-expanded="false">
                    <i class="mdi mdi-domain"></i><span class="hide-menu">{{ trans('lang.pt_company') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.documents*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.documents') }}" aria-expanded="false">
                    <i class="mdi mdi-file-document"></i><span class="hide-menu">{{ trans('lang.re_documents') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.staff*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.staff') }}" aria-expanded="false">
                    <i class="mdi mdi-account-multiple"></i><span class="hide-menu">{{ trans('lang.pt_staff') }}</span></a></li>
            <li class="{{ request()->routeIs('partner.wallet*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.wallet') }}" aria-expanded="false">
                    <i class="mdi mdi-wallet"></i><span class="hide-menu">{{ trans('lang.re_wallet') }}</span></a></li>
        @endif
    </ul>
    <p class="web_version"></p>
</nav>
