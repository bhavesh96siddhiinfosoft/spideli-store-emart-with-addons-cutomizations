{{-- F11 Partner Panel menu (client, 11 Dec 2026: partners work in the Store panel). The owner manages the company (details,
     documents, staff, wallet); its staff see the dashboard (the selling pages come in phases 2-4). --}}
@php $ptIsOwner = ($authRole ?? '') === 'partner'; @endphp
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        <li class="{{ request()->routeIs('partner.dashboard') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('partner.dashboard') }}" aria-expanded="false">
                <i class="mdi mdi-home"></i><span class="hide-menu">{{ trans('lang.dashboard') }}</span></a></li>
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
