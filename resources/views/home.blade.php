<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mitchell's Park</title>
    <script>
        if (localStorage.getItem('mpark-theme') === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-pages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme-mode.css').'?v='.filemtime(public_path('css/theme-mode.css')) }}">
</head>
<body class="home-page">

<header class="navbar">
    <a class="logo" href="{{ route('home') }}">
        MITCHELL'S <span>PARK</span>
    </a>

    <nav>
        <a href="{{ route('rooms') }}">Rooms</a>
        <a href="{{ route('cottages') }}">Cottages</a>
        <a href="{{ route('events') }}">Events</a>
        @guest
            <a href="{{ route('login') }}">Login</a>
        @else
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('bookings.index') }}">My bookings</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="login-btn" type="submit">Log out</button>
            </form>
        @endguest
        <button class="theme-toggle public-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
    </nav>
</header>

<section class="hero">
    <div class="hero-content">
        <p class="small-title">WELCOME TO</p>
        <h1>MITCHELL'S PARK</h1>
        <p>Relax, enjoy and create unforgettable memories.</p>
        <div class="hero-buttons">
            <a href="{{ route('booking.start') }}" class="btn">Start a booking</a>
            <a href="{{ route('register') }}" class="btn secondary">Create Account</a>
        </div>
    </div>
</section>

<section class="features">
    <h2>Our Resort Services</h2>
    <div class="feature-container">
        <a class="feature-card" href="{{ route('rooms') }}">
            <h3>Rooms</h3>
            <p>Comfortable rooms for couples, families and groups.</p>
            <span class="feature-link">Explore rooms <span aria-hidden="true">→</span></span>
        </a>
        <a class="feature-card" href="{{ route('cottages') }}">
            <h3>Cottages</h3>
            <p>Find a private place to relax and enjoy your visit.</p>
            <span class="feature-link">Explore cottages <span aria-hidden="true">→</span></span>
        </a>
        <a class="feature-card" href="{{ route('events') }}">
            <h3>Entertainment Hall</h3>
            <p>Book our hall for parties, meetings and events.</p>
            <span class="feature-link">Explore venues <span aria-hidden="true">→</span></span>
        </a>
        <a class="feature-card" href="{{ route('booking.start') }}">
            <h3>Online Booking</h3>
            <p>Check availability and reserve your stay online.</p>
            <span class="feature-link">Start booking <span aria-hidden="true">→</span></span>
        </a>
    </div>
</section>

<script
    src="{{ asset('js/theme-toggle.js') }}"
    defer
></script>
</body>
</html>
