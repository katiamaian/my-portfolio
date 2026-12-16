@php
    $adminUnreadCount = \Illuminate\Support\Facades\DB::table('chat_messages')
        ->where('sender_role', 'customer')
        ->whereNull('read_at')
        ->count();
    $pendingBookingCount = \Illuminate\Support\Facades\DB::table('bookings')
        ->where('status', 'pending')
        ->count();
    $pendingRefundCount = \Illuminate\Support\Facades\DB::table('refund_requests')
        ->where('status', 'pending')
        ->count();
    $adminMonitoringSnapshot = \App\Support\BookingMonitoring::snapshot();
    $adminMonitoringAlerts = $adminMonitoringSnapshot['alerts'];
    $adminNotificationCount = $adminUnreadCount + $pendingBookingCount + count($adminMonitoringAlerts);
@endphp

<header class="top-account-bar admin-topbar" aria-label="Administrator account header">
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
        <a class="top-account-brand" href="{{ route('admin.dashboard') }}">
            <span class="top-account-brand-name">MITCHELL'S PARK</span>
            <span class="top-account-brand-subtitle">ADMINISTRATION</span>
        </a>
    </div>
    <div class="top-account-actions">
        <details class="top-notification-menu">
            <summary class="top-notification-button" aria-label="Notifications{{ $adminNotificationCount > 0 ? ': '.$adminNotificationCount.' new' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                    <path d="M10 21h4"></path>
                </svg>
                @if ($adminNotificationCount > 0)
                    <span class="top-notification-badge">{{ $adminNotificationCount > 99 ? '99+' : $adminNotificationCount }}</span>
                @endif
            </summary>
            <div class="top-notification-dropdown">
                <strong>Notifications</strong>
                @foreach (array_slice($adminMonitoringAlerts, 0, 3) as $monAlert)
                    <p>{{ $monAlert['title'] }}</p>
                    <a href="{{ route('admin.dashboard') }}#live-booking-monitoring">Monitor active stays</a>
                @endforeach
                @if ($pendingBookingCount > 0)
                    <p>{{ $pendingBookingCount }} pending {{ Str::plural('booking', $pendingBookingCount) }}</p>
                    <a href="{{ route('admin.bookings.index') }}">View booking requests</a>
                @endif
                @if ($adminUnreadCount > 0)
                    <p>{{ $adminUnreadCount }} unread customer {{ Str::plural('message', $adminUnreadCount) }}</p>
                @elseif ($pendingBookingCount === 0 && empty($adminMonitoringAlerts))
                    <p>No new notifications</p>
                @endif
            </div>
        </details>
        <details class="top-profile-menu">
            <summary>
                <span class="top-profile-avatar">A</span>
                <span class="top-profile-copy">
                    <strong>Administration</strong>
                </span>
                <svg class="top-profile-chevron" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="m5 7.5 5 5 5-5"></path>
                </svg>
            </summary>
            <div class="top-profile-dropdown">
                <button class="profile-theme-toggle theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="customer-profile-logout" type="submit">Log out</button>
                </form>
            </div>
        </details>
    </div>
</header>

<aside class="admin-sidebar" id="app-mobile-sidebar">
    <div class="mobile-sidebar-head">
        <div class="mobile-sidebar-brand">
            <strong>MITCHELL'S PARK</strong>
            <span>ADMINISTRATION</span>
        </div>
        <button type="button" class="mobile-sidebar-close" data-sidebar-close aria-label="Close navigation menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Administrator navigation">
        <span class="sidebar-section-label">Overview</span>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M9 15l2 2 4-4"/></svg>
            <span>Bookings</span>
            @if ($pendingBookingCount > 0)
                <small class="sidebar-badge">{{ $pendingBookingCount }}</small>
            @endif
        </a>

        <span class="sidebar-section-label">Catalog</span>
        <details class="admin-nav-group">
            <summary>
                <span class="sidebar-summary-title">
                    <svg class="sidebar-item-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18v7H3zM5 12V7h14v5M7 19v2M17 19v2"/></svg>
                    <span>Rooms</span>
                </span>
                <svg class="sidebar-chevron" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'rooms']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'rooms') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'rooms']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'rooms') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <details class="admin-nav-group">
            <summary>
                <span class="sidebar-summary-title">
                    <svg class="sidebar-item-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7M5 10v9h14v-9M10 19v-5h4v5"/></svg>
                    <span>Cottages</span>
                </span>
                <svg class="sidebar-chevron" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'cottages']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'cottages') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'cottages']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'cottages') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <details class="admin-nav-group">
            <summary>
                <span class="sidebar-summary-title">
                    <svg class="sidebar-item-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5L4.8 8.2l5-.7z"/></svg>
                    <span>Events</span>
                </span>
                <svg class="sidebar-chevron" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'events']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'events' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'events') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'events']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'events' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'events') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <span class="sidebar-section-label">Operations</span>
        <a href="{{ route('admin.refunds.index') }}" class="{{ request()->routeIs('admin.refunds.*') ? 'active' : '' }}" @if (request()->routeIs('admin.refunds.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h12a5 5 0 0 1 0 10H9M7 6l-4 4 4 4"/></svg>
            <span>Refunds</span>
            @if ($pendingRefundCount > 0)
                <small class="sidebar-badge is-warning">{{ $pendingRefundCount }}</small>
            @endif
        </a>
        <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c.8-3.8 3-5.8 6-5.8s5.2 2 6 5.8M15 14.5c2.6.2 4.6 1.7 5.5 5.5"/></svg>
            <span>Customers</span>
        </a>
        <a href="{{ route('admin.messages.index') }}" class="{{ request()->routeIs('admin.messages.*') ? 'active' : '' }}" @if (request()->routeIs('admin.messages.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5h-6l-4.5 4v-4h-.5A2.5 2.5 0 0 1 4 13.5z"/></svg>
            <span>Chat</span>
            @if ($adminUnreadCount > 0)
                <small class="sidebar-badge">{{ $adminUnreadCount }}</small>
            @endif
        </a>
        <a href="{{ route('admin.video.edit') }}" class="{{ request()->routeIs('admin.video.*') ? 'active' : '' }}" @if (request()->routeIs('admin.video.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3z"/></svg>
            <span>Promo Video</span>
        </a>
        <a href="{{ route('admin.sales.index') }}" class="{{ request()->routeIs('admin.sales.*') ? 'active' : '' }}" @if (request()->routeIs('admin.sales.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16M7 15V9M12 15V5M17 15v-4"/></svg>
            <span>Sales Report</span>
        </a>
    </nav>
</aside>
<div class="sidebar-push-backdrop" data-sidebar-backdrop aria-hidden="true"></div>
