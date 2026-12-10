{{-- Real Estate agency menu (client, 8 Dec: agencies and their agents work in the Store panel). The owner manages the
     agency (profile, documents, agents); agents work on its properties and requests. --}}
@php $reIsOwner = ($authRole ?? '') === 'agency'; @endphp
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        <li class="{{ request()->routeIs('re.dashboard') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.dashboard') }}" aria-expanded="false">
                <i class="mdi mdi-home"></i><span class="hide-menu">{{ trans('lang.dashboard') }}</span></a></li>
        <li class="{{ request()->routeIs('re.properties*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.properties') }}" aria-expanded="false">
                <i class="mdi mdi-home-modern"></i><span class="hide-menu">{{ trans('lang.re_properties') }}</span></a></li>
        <li class="{{ request()->routeIs('re.requests*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.requests') }}" aria-expanded="false">
                <i class="mdi mdi-message-text"></i><span class="hide-menu">{{ trans('lang.re_requests_received') }}</span></a></li>
        {{-- RE5 (client, 10 Dec): leases and monthly rent (the owner and the agents) --}}
        <li class="{{ request()->routeIs('re.leases*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.leases') }}" aria-expanded="false">
                <i class="mdi mdi-file-document-box"></i><span class="hide-menu">{{ trans('lang.rel_menu') }}</span></a></li>
        {{-- RE5 repairs (client, 10 Dec): the tenants' reports and the repairs --}}
        <li class="{{ request()->routeIs('re.repairs*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.repairs') }}" aria-expanded="false">
                <i class="mdi mdi-wrench"></i><span class="hide-menu">{{ trans('lang.rrp_menu') }}</span></a></li>
        {{-- RE6 (client, 10 Dec): construction projects and pre-sales --}}
        <li class="{{ request()->routeIs('re.projects*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.projects') }}" aria-expanded="false">
                <i class="mdi mdi-crane"></i><span class="hide-menu">{{ trans('lang.rpj_menu') }}</span></a></li>
        @if ($reIsOwner)
            <li class="{{ request()->routeIs('re.profile') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.profile') }}" aria-expanded="false">
                    <i class="mdi mdi-domain"></i><span class="hide-menu">{{ trans('lang.re_agency_profile') }}</span></a></li>
            <li class="{{ request()->routeIs('re.documents') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.documents') }}" aria-expanded="false">
                    <i class="mdi mdi-file-document"></i><span class="hide-menu">{{ trans('lang.re_documents') }}</span></a></li>
            <li class="{{ request()->routeIs('re.agents*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.agents') }}" aria-expanded="false">
                    <i class="mdi mdi-account-multiple"></i><span class="hide-menu">{{ trans('lang.re_agents') }}</span></a></li>
            {{-- RE4 (client, 10 Dec): the owners' properties handed to the agency --}}
            <li class="{{ request()->routeIs('re.mandates*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.mandates') }}" aria-expanded="false">
                    <i class="mdi mdi-key-variant"></i><span class="hide-menu">{{ trans('lang.rem_menu_agency') }}</span></a></li>
            <li class="{{ request()->routeIs('re.wallet') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.wallet') }}" aria-expanded="false">
                    <i class="mdi mdi-wallet"></i><span class="hide-menu">{{ trans('lang.re_wallet') }}</span></a></li>
            {{-- RE9 (client, 10 Dec): the agency's monthly report --}}
            <li class="{{ request()->routeIs('re.reports') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('re.reports') }}" aria-expanded="false">
                    <i class="mdi mdi-chart-bar"></i><span class="hide-menu">{{ trans('lang.rst_agency_menu') }}</span></a></li>
        @endif
    </ul>
    <p class="web_version"></p>
</nav>
