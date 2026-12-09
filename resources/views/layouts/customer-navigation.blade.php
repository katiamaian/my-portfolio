@php
    $routeCategory = request()->route('category');
    $historyCategory = request()->query('category');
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
    $customerNotificationCount = $customerUnreadCount + $bookingNotificationCount;
@endphp

<header class="top-account-bar" aria-label="Customer account header">
    <a class="top-account-brand" href="{{ route('dashboard') }}">
        <span class="top-account-brand-name">MITCHELL'S PARK</span>
        <span class="top-account-brand-subtitle">GUEST MENU</span>
    </a>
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
                @elseif ($bookingNotificationCount === 0)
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

<aside class="customer-sidebar">
    <nav aria-label="Customer navigation">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
        <a href="{{ route('rooms') }}" class="{{ request()->routeIs('rooms') || $routeCategory === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('rooms') || $routeCategory === 'rooms') aria-current="page" @endif>Rooms</a>
        <a href="{{ route('cottages') }}" class="{{ request()->routeIs('cottages') || $routeCategory === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('cottages') || $routeCategory === 'cottages') aria-current="page" @endif>Cottages</a>
        <a href="{{ route('events') }}" class="{{ request()->routeIs('events') || $routeCategory === 'events' ? 'active' : '' }}" @if (request()->routeIs('events') || $routeCategory === 'events') aria-current="page" @endif>Events</a>
        <a href="{{ route('bookings.index', ['category' => 'rooms']) }}" class="{{ request()->routeIs('bookings.index') && $historyCategory === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('bookings.index') && $historyCategory === 'rooms') aria-current="page" @endif>My Room Bookings</a>
        <a href="{{ route('bookings.index', ['category' => 'cottages']) }}" class="{{ request()->routeIs('bookings.index') && $historyCategory === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('bookings.index') && $historyCategory === 'cottages') aria-current="page" @endif>My Cottage Bookings</a>
        <a href="{{ route('bookings.index', ['category' => 'events']) }}" class="{{ request()->routeIs('bookings.index') && $historyCategory === 'events' ? 'active' : '' }}" @if (request()->routeIs('bookings.index') && $historyCategory === 'events') aria-current="page" @endif>My Event Bookings</a>
        <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.index') && !$historyCategory ? 'active' : '' }}" @if (request()->routeIs('bookings.index') && !$historyCategory) aria-current="page" @endif>All Bookings</a>
    </nav>
</aside>
