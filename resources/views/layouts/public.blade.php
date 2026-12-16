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
    <title>@yield('title') - Mitchell's Park</title>
    <script>
        if (localStorage.getItem('mpark-theme') === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/guest-inventory.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-pages.css').'?v='.filemtime(public_path('css/app-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme-mode.css').'?v='.filemtime(public_path('css/theme-mode.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-features.css').'?v='.filemtime(public_path('css/admin-features.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-monitoring.css').'?v='.filemtime(public_path('css/booking-monitoring.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/booking-calendar.css').'?v='.filemtime(public_path('css/booking-calendar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/flexible-booking.css').'?v='.filemtime(public_path('css/flexible-booking.css')) }}">
</head>
<body class="{{ $bodyClass }}">
@if (request()->routeIs('login', 'register'))
<button class="theme-toggle floating-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
@elseif ($adminLayout)
    @include('layouts.admin-navigation')
@elseif ($customerLayout)
    @include('layouts.customer-navigation')
@else
<header class="navbar">
    <a class="logo" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <nav>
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
        <button class="theme-toggle public-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
    </nav>
</header>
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
    src="{{ asset('js/theme-toggle.js') }}"
    defer
></script>
</body>
</html>
