{{-- Spideli Travel menu (client's answers 22 Dec: transport companies work in the Store panel). The owner and its operators:
     dashboard, counter, boarding, departures, bookings; the owner only: routes, company, documents, operators, wallet, reports. --}}
@php
    $trIsOwner = isset($trUser) ? \App\Services\Travel::isOwner($trUser) : ($authRole ?? '') === 'transport_company';   // the role the server checked (travel)
    $trItems = [['tr.dashboard', 'tr.dashboard', 'mdi-home', 'dashboard'], ['tr.sell', 'tr.sell*', 'mdi-ticket', 'trs_counter'],
        ['tr.boarding', 'tr.boarding*', 'mdi-qrcode-scan', 'trs_boarding'], ['tr.departures', 'tr.departures*', 'mdi-calendar-clock', 'trs_departures'],
        ['tr.bookings', 'tr.bookings*', 'mdi-ticket-account', 'trs_bookings']];
    if ($trIsOwner) {
        $trItems = array_merge($trItems, [['tr.routes', 'tr.routes*', 'mdi-road-variant', 'trs_routes'], ['tr.reports', 'tr.reports*', 'mdi-chart-bar', 'trs_reports'],
            ['tr.company', 'tr.company*', 'mdi-domain', 'trs_company'], ['tr.documents', 'tr.documents*', 'mdi-file-document', 're_documents'],
            ['tr.operators', 'tr.operators*', 'mdi-account-multiple', 'trs_operators'], ['tr.wallet', 'tr.wallet*', 'mdi-wallet', 're_wallet']]);
    }
@endphp
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        @foreach ($trItems as [$route, $active, $icon, $label])
            <li class="{{ request()->routeIs($active) ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route($route) }}" aria-expanded="false">
                    <i class="mdi {{ $icon }}"></i><span class="hide-menu">{{ trans('lang.' . $label) }}</span></a></li>
        @endforeach
    </ul>
    <p class="web_version"></p>
</nav>
