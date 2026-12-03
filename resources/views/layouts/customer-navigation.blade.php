@php
    $routeCategory = request()->route('category');
    $historyCategory = request()->query('category');
@endphp

<header class="top-account-bar" aria-label="Customer account header">
    <a class="top-account-brand" href="{{ route('dashboard') }}">
        <span class="top-account-brand-name">MITCHELL'S PARK</span>
        <span class="top-account-brand-subtitle">GUEST MENU</span>
    </a>
    <div class="top-account-actions">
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
