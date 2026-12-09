@php
    $adminUnreadCount = \Illuminate\Support\Facades\DB::table('chat_messages')
        ->where('sender_role', 'customer')
        ->whereNull('read_at')
        ->count();
    $pendingBookingCount = \Illuminate\Support\Facades\DB::table('bookings')
        ->where('status', 'pending')
        ->count();
    $adminNotificationCount = $adminUnreadCount + $pendingBookingCount;
@endphp

<header class="top-account-bar admin-topbar" aria-label="Administrator account header">
    <a class="top-account-brand" href="{{ route('admin.dashboard') }}">
        <span class="top-account-brand-name">MITCHELL'S PARK</span>
        <span class="top-account-brand-subtitle">ADMINISTRATION</span>
    </a>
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
                @if ($pendingBookingCount > 0)
                    <p>{{ $pendingBookingCount }} pending {{ Str::plural('booking', $pendingBookingCount) }}</p>
                    <a href="{{ route('admin.bookings.index') }}">View booking requests</a>
                @endif
                @if ($adminUnreadCount > 0)
                    <p>{{ $adminUnreadCount }} unread customer {{ Str::plural('message', $adminUnreadCount) }}</p>
                @elseif ($pendingBookingCount === 0)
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

<aside class="admin-sidebar">
    <nav aria-label="Administrator navigation">
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
        <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Booking Requests</a>

        <details class="admin-nav-group">
            <summary>
                Rooms
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'rooms']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'rooms') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'rooms']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'rooms') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <details class="admin-nav-group">
            <summary>
                Cottages
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'cottages']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'cottages') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'cottages']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'cottages') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <details class="admin-nav-group">
            <summary>
                Events
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"></path></svg>
            </summary>
            <div class="admin-nav-subnav">
                <a href="{{ route('admin.inventory.index', ['category' => 'events']) }}" class="{{ request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'events' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.index', 'admin.inventory.edit') && request()->route('category') === 'events') aria-current="page" @endif>Collection</a>
                <a href="{{ route('admin.inventory.create', ['category' => 'events']) }}" class="{{ request()->routeIs('admin.inventory.create') && request()->route('category') === 'events' ? 'active' : '' }}" @if (request()->routeIs('admin.inventory.create') && request()->route('category') === 'events') aria-current="page" @endif><span aria-hidden="true">+</span> New Listing</a>
            </div>
        </details>

        <a href="{{ route('admin.refunds.index') }}" class="{{ request()->routeIs('admin.refunds.*') ? 'active' : '' }}" @if (request()->routeIs('admin.refunds.*')) aria-current="page" @endif>Refund Requests</a>
        <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif>Customers</a>
        <a href="{{ route('admin.messages.index') }}" class="{{ request()->routeIs('admin.messages.*') ? 'active' : '' }}" @if (request()->routeIs('admin.messages.*')) aria-current="page" @endif>Chat</a>
    </nav>
</aside>
