{{-- Car Rental menu (client's point 79, R2: rental companies work in the Store panel). The owner and its staff: dashboard,
     bookings, calendar; the owner only: vehicles, company, documents, staff, wallet. --}}
@php
    $rmIsOwner = isset($rmUser) ? \App\Services\Rental::isOwner($rmUser) : ($authRole ?? '') === 'rental_company';   // the role the server checked (rental)
    $rmItems = [['rm.dashboard', 'rm.dashboard', 'mdi-home', 'dashboard'], ['rm.bookings', 'rm.bookings*', 'mdi-calendar-check', 'rms_bookings'],
        ['rm.calendar', 'rm.calendar*', 'mdi-calendar-blank', 'rms_calendar']];
    if ($rmIsOwner) {
        $rmItems = array_merge($rmItems, [['rm.listings', 'rm.listings*', 'mdi-car', 'rms_vehicles'], ['rm.company', 'rm.company*', 'mdi-domain', 'rms_company'],
            ['rm.documents', 'rm.documents*', 'mdi-file-document', 're_documents'], ['rm.staff', 'rm.staff*', 'mdi-account-multiple', 'rms_staff'],
            ['rm.wallet', 'rm.wallet*', 'mdi-wallet', 're_wallet']]);
    }
@endphp
<nav class="sidebar-nav">
    <ul id="sidebarnav">
        @foreach ($rmItems as [$route, $active, $icon, $label])
            <li class="{{ request()->routeIs($active) ? 'active' : '' }}"><a class="waves-effect waves-dark" href="{{ route($route) }}" aria-expanded="false">
                    <i class="mdi {{ $icon }}"></i><span class="hide-menu">{{ trans('lang.' . $label) }}</span></a></li>
        @endforeach
    </ul>
    <p class="web_version"></p>
</nav>
