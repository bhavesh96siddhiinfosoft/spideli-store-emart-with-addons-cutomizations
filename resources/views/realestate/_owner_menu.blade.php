{{-- Real Estate property owner menu (user, 9 Dec: owners sign up and sign in to the Store panel like the agencies). --}}
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        <li class="{{ request()->routeIs('reo.dashboard') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.dashboard') }}" aria-expanded="false">
                <i class="mdi mdi-home"></i><span class="hide-menu">{{ trans('lang.dashboard') }}</span></a></li>
        <li class="{{ request()->routeIs('reo.properties*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.properties') }}" aria-expanded="false">
                <i class="mdi mdi-home-modern"></i><span class="hide-menu">{{ trans('lang.reo_my_properties') }}</span></a></li>
        {{-- RE4 (client, 10 Dec): hand a property to an agency --}}
        <li class="{{ request()->routeIs('reo.mandates*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.mandates') }}" aria-expanded="false">
                <i class="mdi mdi-key-variant"></i><span class="hide-menu">{{ trans('lang.rem_menu_owner') }}</span></a></li>
        <li class="{{ request()->routeIs('reo.requests*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.requests') }}" aria-expanded="false">
                <i class="mdi mdi-message-text"></i><span class="hide-menu">{{ trans('lang.re_requests_received') }}</span></a></li>
        {{-- RE5 (client, 10 Dec): leases and monthly rent --}}
        <li class="{{ request()->routeIs('reo.leases*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.leases') }}" aria-expanded="false">
                <i class="mdi mdi-file-document-box"></i><span class="hide-menu">{{ trans('lang.rel_menu') }}</span></a></li>
        {{-- RE5 repairs (client, 10 Dec): the tenants' reports and the repairs --}}
        <li class="{{ request()->routeIs('reo.repairs*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.repairs') }}" aria-expanded="false">
                <i class="mdi mdi-wrench"></i><span class="hide-menu">{{ trans('lang.rrp_menu') }}</span></a></li>
        {{-- RE6 (client, 10 Dec): construction projects and pre-sales --}}
        <li class="{{ request()->routeIs('reo.projects*') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.projects') }}" aria-expanded="false">
                <i class="mdi mdi-crane"></i><span class="hide-menu">{{ trans('lang.rpj_menu') }}</span></a></li>
        {{-- RE9 (client, 10 Dec): the owner's monthly statements --}}
        <li class="{{ request()->routeIs('reo.statements') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.statements') }}" aria-expanded="false">
                <i class="mdi mdi-file-chart"></i><span class="hide-menu">{{ trans('lang.rst_owner_menu') }}</span></a></li>
        <li class="{{ request()->routeIs('reo.profile') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.profile') }}" aria-expanded="false">
                <i class="mdi mdi-account"></i><span class="hide-menu">{{ trans('lang.reo_my_profile') }}</span></a></li>
        <li class="{{ request()->routeIs('reo.documents') ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route('reo.documents') }}" aria-expanded="false">
                <i class="mdi mdi-file-document"></i><span class="hide-menu">{{ trans('lang.re_documents') }}</span></a></li>
    </ul>
    <p class="web_version"></p>
</nav>
