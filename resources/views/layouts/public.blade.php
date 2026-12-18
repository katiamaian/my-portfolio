@php
    $adminLayout = auth()->check() && auth()->user()->isAdmin() && !request()->routeIs('login', 'register');
    $customerLayout = auth()->check() && !$adminLayout && !request()->routeIs('login', 'register');
    $bodyClass = trim($__env->yieldContent('body_class', 'guest-catalog'));
    if ($customerLayout) {
        $bodyClass = 'customer-page ' . trim(str_replace('guest-catalog', '', $bodyClass));
    } elseif ($adminLayout) {
        $bodyClass = 'admin-page ' . trim(str_replace('guest-catalog', '', $bodyClass));
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="mpark-csrf-url" content="{{ route('csrf.token') }}">
    <title>@yield('title') - Mitchell's Park</title>
    <script>
        if (localStorage.getItem('mpark-theme') === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        }
        @if (request()->routeIs('login', 'register', 'password.*'))
        (function () {
            var csrfUrl = @json(route('csrf.token'));
            function verifyGuestState(hideOnPending) {
                if (hideOnPending) {
                    document.documentElement.style.visibility = 'hidden';
                }
                fetch(csrfUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (d && d.authenticated && d.redirect) {
                        window.location.replace(d.redirect);
                    } else {
                        document.documentElement.style.visibility = '';
                    }
                })
                .catch(function () {
                    document.documentElement.style.visibility = '';
                });
            }
            window.addEventListener('pageshow', function (event) {
                var nav = window.performance && window.performance.getEntriesByType
                    ? window.performance.getEntriesByType('navigation')
                    : [];
                var isBack = event.persisted || (nav.length > 0 && nav[0].type === 'back_forward');
                verifyGuestState(isBack);
            });
        })();
        @elseif ($adminLayout || $customerLayout)
        (function () {
            var csrfUrl = @json(route('csrf.token'));
            var loginUrl = @json(route('login'));
            window.addEventListener('pageshow', function (event) {
                var nav = window.performance && window.performance.getEntriesByType
                    ? window.performance.getEntriesByType('navigation')
                    : [];
                var isBack = event.persisted || (nav.length > 0 && nav[0].type === 'back_forward');
                if (!isBack) {
                    return;
                }
                fetch(csrfUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (d && d.authenticated === false) {
                        window.location.replace(loginUrl);
                    }
                })
                .catch(function () {});
            });
        })();
        @endif
    </script>
    <link rel="stylesheet" href="{{ asset('css/style.css').'?v='.filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/guest-inventory.css').'?v='.filemtime(public_path('css/guest-inventory.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app-pages.css').'?v='.filemtime(public_path('css/app-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme-mode.css').'?v='.filemtime(public_path('css/theme-mode.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-features.css').'?v='.filemtime(public_path('css/admin-features.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-monitoring.css').'?v='.filemtime(public_path('css/booking-monitoring.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-calendar.css').'?v='.filemtime(public_path('css/booking-calendar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/flexible-booking.css').'?v='.filemtime(public_path('css/flexible-booking.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/listing-gallery.css').'?v='.filemtime(public_path('css/listing-gallery.css')) }}">
</head>
<body class="{{ $bodyClass }}"@if (session('mpark_fresh_login')) data-fresh-login="1"@endif>
@if (request()->routeIs('login', 'register'))
<button class="theme-toggle floating-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
@elseif ($adminLayout)
    @include('layouts.admin-navigation')
@elseif ($customerLayout)
    @include('layouts.customer-navigation')
@else
<header class="navbar public-navbar">
    <a class="logo" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <div class="public-navbar-right">
        <nav class="public-desktop-nav" aria-label="Main navigation">
            <a href="{{ route('rooms') }}" class="{{ request()->routeIs('rooms') || request()->route('category') === 'rooms' ? 'is-active' : '' }}">Rooms</a>
            <a href="{{ route('cottages') }}" class="{{ request()->routeIs('cottages') || request()->route('category') === 'cottages' ? 'is-active' : '' }}">Cottages</a>
            <a href="{{ route('events') }}" class="{{ request()->routeIs('events') || request()->route('category') === 'events' ? 'is-active' : '' }}">Events</a>
            @guest
                <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'is-active' : '' }}">Login</a>
            @else
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('bookings.index') }}">My bookings</a>
                <span>{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="login-btn" type="submit">Log out</button>
                </form>
            @endguest
        </nav>
        <div class="public-nav-controls">
            <button class="theme-toggle public-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
            <button
                class="public-menu-toggle mobile-sidebar-toggle"
                type="button"
                data-public-sidebar-toggle
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="public-mobile-sidebar"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"></path>
                </svg>
            </button>
        </div>
    </div>
</header>
<aside class="public-mobile-sidebar" id="public-mobile-sidebar" aria-label="Mobile navigation">
    <div class="mobile-sidebar-head">
        <div class="mobile-sidebar-brand">
            <strong>MITCHELL'S PARK</strong>
            <span>RESORT &amp; STAYCATION</span>
        </div>
        <button type="button" class="mobile-sidebar-close" data-public-sidebar-close aria-label="Close navigation menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="Mobile resort navigation">
        <span class="sidebar-section-label">Explore Resort</span>
        <a href="{{ route('home') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5M5 9.5V20h14V9.5"/></svg>
            <span>Home</span>
        </a>
        <a href="{{ route('rooms') }}" class="{{ request()->routeIs('rooms') || request()->route('category') === 'rooms' ? 'active' : '' }}" @if (request()->routeIs('rooms') || request()->route('category') === 'rooms') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18v7H3zM5 12V7h14v5M7 19v2M17 19v2"/></svg>
            <span>Rooms</span>
        </a>
        <a href="{{ route('cottages') }}" class="{{ request()->routeIs('cottages') || request()->route('category') === 'cottages' ? 'active' : '' }}" @if (request()->routeIs('cottages') || request()->route('category') === 'cottages') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7M5 10v9h14v-9M10 19v-5h4v5"/></svg>
            <span>Cottages</span>
        </a>
        <a href="{{ route('events') }}" class="{{ request()->routeIs('events') || request()->route('category') === 'events' ? 'active' : '' }}" @if (request()->routeIs('events') || request()->route('category') === 'events') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5L4.8 8.2l5-.7z"/></svg>
            <span>Events</span>
        </a>

        <span class="sidebar-section-label">Account</span>
        @guest
            <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/></svg>
                <span>Login</span>
            </a>
            <a href="{{ route('register') }}" class="{{ request()->routeIs('register') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M16 11h6"/></svg>
                <span>Create Account</span>
            </a>
        @else
            <a href="{{ route('dashboard') }}"><span>Dashboard</span></a>
            <a href="{{ route('bookings.index') }}"><span>My bookings</span></a>
        @endguest
    </nav>
    <div class="public-sidebar-footer">
        <button class="theme-toggle public-sidebar-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
        <a class="public-sidebar-book" href="{{ route('booking.start') }}">Book Now &rarr;</a>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="public-sidebar-logout" type="submit">Log out</button>
            </form>
        @endauth
    </div>
</aside>
<div class="public-sidebar-backdrop sidebar-push-backdrop" data-public-sidebar-backdrop aria-hidden="true"></div>
@endif

@yield('content')

@if ($adminLayout)
    @include('layouts.admin-confirm-modal')
@elseif (! request()->routeIs('login', 'register', 'password.*'))
    @if ($customerLayout)
        @include('layouts.checkout-confirm-modal')
    @endif
    @include('layouts.customer-chat-widget')
    <script src="{{ asset('js/customer-chat.js').'?v='.filemtime(public_path('js/customer-chat.js')) }}" defer></script>
@endif

<script
    src="{{ asset('js/theme-toggle.js').'?v='.filemtime(public_path('js/theme-toggle.js')) }}"
    defer
></script>
</body>
</html>
