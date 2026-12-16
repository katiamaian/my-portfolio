@php
    $routeCategory = request()->route('category');
    $isOnBookings = request()->routeIs('bookings.index');
    $customerTotalBookings = \Illuminate\Support\Facades\DB::table('bookings')
        ->where('user_id', auth()->id())
        ->count();
    $customerUnreadCount = \Illuminate\Support\Facades\DB::table('chat_messages')
        ->where('customer_id', auth()->id())
        ->where('sender_role', 'admin')
        ->whereNull('read_at')
        ->count();
    $bookingNotificationCount = \Illuminate\Support\Facades\DB::table('bookings')
        ->where('user_id', auth()->id())
        ->whereIn('status', ['approved', 'rejected'])
        ->whereNull('customer_notification_read_at')
        ->count();
    $latestBookingNotification = \Illuminate\Support\Facades\DB::table('bookings')
        ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
        ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
        ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
        ->where('bookings.user_id', auth()->id())
        ->whereIn('bookings.status', ['approved', 'rejected'])
        ->whereNull('bookings.customer_notification_read_at')
        ->select(
            'bookings.status',
            'bookings.id',
            \Illuminate\Support\Facades\DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
        )
        ->orderByDesc('bookings.updated_at')
        ->first();
    $customerMonitoringSnapshot = \App\Support\BookingMonitoring::snapshot(auth()->id());
    $customerMonitoringAlerts = $customerMonitoringSnapshot['alerts'];
    $customerNotificationCount = $customerUnreadCount + $bookingNotificationCount + count($customerMonitoringAlerts);
@endphp

<header class="top-account-bar" aria-label="Customer account header">
    <div class="top-account-start">
        <button
            type="button"
            class="mobile-sidebar-toggle"
            data-sidebar-toggle
            aria-label="Open navigation menu"
            aria-expanded="false"
            aria-controls="app-mobile-sidebar"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16"></path>
            </svg>
        </button>
        <a class="top-account-brand" href="{{ route('dashboard') }}">
            <span class="top-account-brand-name">MITCHELL'S PARK</span>
            <span class="top-account-brand-subtitle">GUEST MENU</span>
        </a>
    </div>
    <div class="top-account-actions">
        <details class="top-notification-menu">
            <summary class="top-notification-button" aria-label="Notifications{{ $customerNotificationCount > 0 ? ': '.$customerNotificationCount.' new' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                    <path d="M10 21h4"></path>
                </svg>
                @if ($customerNotificationCount > 0)
                    <span class="top-notification-badge">{{ $customerNotificationCount > 99 ? '99+' : $customerNotificationCount }}</span>
                @endif
            </summary>
            <div class="top-notification-dropdown">
                <strong>Notifications</strong>
                @foreach (array_slice($customerMonitoringAlerts, 0, 2) as $cAlert)
                    <p>{{ $cAlert['title'] }}</p>
                    <a href="{{ route('dashboard') }}#customer-live-monitoring">View active timer</a>
                @endforeach
                @if ($bookingNotificationCount > 0)
                    @if ($latestBookingNotification)
                        <p>Your {{ $latestBookingNotification->item_name ? $latestBookingNotification->item_name.' booking' : 'booking' }} was {{ $latestBookingNotification->status }}.</p>
                    @else
                        <p>{{ $bookingNotificationCount }} booking {{ Str::plural('update', $bookingNotificationCount) }}</p>
                    @endif
                    <a href="{{ route('bookings.index') }}">View booking updates</a>
                @endif
                @if ($customerUnreadCount > 0)
                    <p>{{ $customerUnreadCount }} unread {{ Str::plural('message', $customerUnreadCount) }} from the resort</p>
                @elseif ($bookingNotificationCount === 0 && empty($customerMonitoringAlerts))
                    <p>No new notifications</p>
                @endif
            </div>
        </details>
        <details class="top-profile-menu">
            <summary>
                @if (auth()->user()->profile_photo_path)
                    <img class="top-profile-avatar top-profile-avatar-image" src="{{ asset('storage/'.auth()->user()->profile_photo_path) }}" alt="">
                @else
                    <span class="top-profile-avatar" aria-hidden="true">{{ strtoupper(substr(trim(auth()->user()->name), 0, 1)) }}</span>
                @endif
                <span class="top-profile-copy">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>Guest</small>
                </span>
                <svg class="top-profile-chevron" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="m5 7.5 5 5 5-5"></path>
                </svg>
            </summary>
            <div class="top-profile-dropdown">
                <a class="profile-edit-link" href="{{ route('profile.edit') }}">Edit profile</a>
                <button class="profile-theme-toggle theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="customer-profile-logout" type="submit">Log out</button>
                </form>
            </div>
        </details>
    </div>
</header>

<aside class="customer-sidebar" id="app-mobile-sidebar">
    <div class="mobile-sidebar-head">
        <div class="mobile-sidebar-brand">
            <strong>MITCHELL'S PARK</strong>
            <span>GUEST MENU</span>
        </div>
        <button type="button" class="mobile-sidebar-close" data-sidebar-close aria-label="Close navigation menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Customer navigation">
        <span class="sidebar-section-label">Overview</span>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('messages.index') }}" class="{{ request()->routeIs('messages.*') ? 'active' : '' }}" @if (request()->routeIs('messages.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5h-6l-4.5 4v-4h-.5A2.5 2.5 0 0 1 4 13.5z"/></svg>
            <span>Messages</span>
            @if ($customerUnreadCount > 0)
                <small class="sidebar-badge">{{ $customerUnreadCount }}</small>
            @endif
        </a>

        <span class="sidebar-section-label">Explore Resort</span>
        <a href="{{ route('rooms') }}" class="{{ request()->routeIs('rooms') || $routeCategory === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('rooms') || $routeCategory === 'rooms') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18v7H3zM5 12V7h14v5M7 19v2M17 19v2"/></svg>
            <span>Rooms</span>
        </a>
        <a href="{{ route('cottages') }}" class="{{ request()->routeIs('cottages') || $routeCategory === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('cottages') || $routeCategory === 'cottages') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7M5 10v9h14v-9M10 19v-5h4v5"/></svg>
            <span>Cottages</span>
        </a>
        <a href="{{ route('events') }}" class="{{ request()->routeIs('events') || $routeCategory === 'events' ? 'active' : '' }}" @if (request()->routeIs('events') || $routeCategory === 'events') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5L4.8 8.2l5-.7z"/></svg>
            <span>Events</span>
        </a>

        <span class="sidebar-section-label">My Bookings</span>
        <a href="{{ route('bookings.index') }}" class="{{ $isOnBookings ? 'active' : '' }}" @if ($isOnBookings) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M9 15l2 2 4-4"/></svg>
            <span>My Bookings</span>
            @if ($customerTotalBookings > 0)
                <small class="sidebar-badge">{{ $customerTotalBookings }}</small>
            @endif
        </a>
    </nav>

    <div class="visually-hidden" aria-hidden="true">
        <a href="{{ route('bookings.index', ['category' => 'rooms']) }}" tabindex="-1">My Room Bookings</a>
        <a href="{{ route('bookings.index', ['category' => 'cottages']) }}" tabindex="-1">My Cottage Bookings</a>
        <a href="{{ route('bookings.index', ['category' => 'events']) }}" tabindex="-1">My Event Bookings</a>
    </div>

    <div class="sidebar-footer-card">
        <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.2-3.8 4-6 8-6s6.8 2.2 8 6"/></svg>
            <span>Profile Settings</span>
        </a>
    </div>
</aside>
<div class="sidebar-push-backdrop" data-sidebar-backdrop aria-hidden="true"></div>
