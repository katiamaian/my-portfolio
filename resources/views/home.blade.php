<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="mpark-csrf-url" content="{{ route('csrf.token') }}">
    <title>Mitchell's Park</title>
    <script>
        if (localStorage.getItem('mpark-theme') === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        }
        (function () {
            var csrfUrl = @json(route('csrf.token'));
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
                    if (d && d.authenticated && d.redirect) {
                        window.location.replace(d.redirect);
                    }
                })
                .catch(function () {});
            });
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/style.css').'?v='.filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app-pages.css').'?v='.filemtime(public_path('css/app-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css').'?v='.filemtime(public_path('css/landing.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme-mode.css').'?v='.filemtime(public_path('css/theme-mode.css')) }}">
</head>
<body class="home-page">

<header class="navbar">
    <a class="logo" href="{{ route('home') }}">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 64 64" role="img">
                <path d="M31 48c-3-14-1-28 7-39 5 11 3 25-2 36" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
                <path d="M34 27C25 18 16 16 8 20c7 2 12 6 17 12M37 21c8-8 16-9 23-6-8 3-13 7-17 13M31 35c-7-7-15-9-23-6 8 3 13 7 17 12M36 32c7-5 14-6 21-3-7 3-12 7-16 12" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M12 50c8-5 32-5 40 0M20 56c8-3 16-3 24 0" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
            </svg>
        </span>
        <span class="brand-copy"><strong>MITCHELL'S <b>PARK</b></strong><small>Resort &amp; Staycation</small></span>
    </a>

    <nav>
        <a href="{{ route('rooms') }}">Rooms</a>
        <a href="{{ route('cottages') }}">Cottages</a>
        <a href="{{ route('events') }}">Events</a>
        <a href="#about" data-nav-section="about">About</a>
        @guest
            <span class="nav-divider" aria-hidden="true"></span>
            <a class="login-link" href="{{ route('login') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M5 20c.8-4 3.2-6 7-6s6.2 2 7 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Login
            </a>
            <a class="create-account-link" href="{{ route('register') }}">Create Account</a>
        @else
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('bookings.index') }}">My bookings</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="login-btn" type="submit">Log out</button>
            </form>
        @endguest
        <a class="book-now" href="{{ route('booking.start') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M7 3v4M17 3v4M3 10h18M7 14h2M11 14h2M15 14h2M7 17h2M11 17h2" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
            Book Now <span aria-hidden="true">&rarr;</span>
        </a>
        <button class="theme-toggle public-theme-toggle landing-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
        <button class="landing-menu-toggle" type="button" data-landing-menu-toggle aria-expanded="false" aria-controls="landing-mobile-menu" aria-label="Toggle navigation menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
    </nav>
</header>

<nav class="landing-mobile-menu" id="landing-mobile-menu" aria-label="Mobile navigation" hidden>
    <div class="landing-mobile-links">
        <a href="{{ route('rooms') }}">
            <span>Rooms</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a href="{{ route('cottages') }}">
            <span>Cottages</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a href="{{ route('events') }}">
            <span>Events</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a href="#about" data-nav-section="about">
            <span>About</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    </div>

    <div class="landing-mobile-actions">
        <button class="theme-toggle landing-mobile-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"></button>
        @guest
            <div class="landing-mobile-auth">
                <a class="landing-mobile-login" href="{{ route('login') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 21a8 8 0 0 0-16 0"/>
                        <circle cx="12" cy="8" r="4"/>
                    </svg>
                    <span>Login</span>
                </a>
                <a class="landing-mobile-register" href="{{ route('register') }}">Create Account</a>
            </div>
        @else
            <div class="landing-mobile-account">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('bookings.index') }}">My bookings</a>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="landing-mobile-logout" type="submit">Log out</button>
            </form>
        @endguest

        <a class="landing-mobile-book" href="{{ route('booking.start') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="3"/>
                <path d="M16 2v4M8 2v4M3 10h18"/>
            </svg>
            <span>Book Now</span>
            <span class="landing-mobile-book-arrow" aria-hidden="true">&rarr;</span>
        </a>
    </div>
</nav>
<div class="landing-mobile-backdrop" id="landing-mobile-backdrop" aria-hidden="true" hidden></div>

<main>
    <section class="hero" id="hero-slider">
        <button class="hero-arrow hero-arrow-left" type="button" aria-label="Previous slide">‹</button>
        <div class="hero-content">
            <p class="small-title">Welcome to</p>
            <h1>MITCHELL'S <span>PARK</span></h1>
            <p class="hero-tagline">Rooms, cottages, and event spaces — ready to reserve online.</p>
            @if ($promoVideo)
                <button class="hero-watch-video" type="button" data-watch-video aria-haspopup="dialog" aria-controls="hero-video-modal">
                    <span class="hero-watch-circle" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5-11-6.5Z" fill="currentColor"/></svg>
                    </span>
                    <span class="hero-watch-label">Watch Video</span>
                </button>
            @endif
        </div>
        <button class="hero-arrow hero-arrow-right" type="button" aria-label="Next slide">›</button>
        <div class="hero-dots" aria-label="Choose hero photo">
            <button type="button" class="active" aria-label="Show photo 1"></button>
            <button type="button" aria-label="Show photo 2"></button>
        </div>

        <form class="availability-bar" id="availability-form" method="GET" action="{{ route('rooms') }}">
            <label class="availability-field">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M7 3v4M17 3v4M3 10h18M7 14h2M11 14h2M15 14h2M7 17h2M11 17h2" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                <span><strong>Check In</strong><input type="date" name="check_in" min="{{ today()->toDateString() }}" aria-label="Check-in date"></span>
            </label>
            <label class="availability-field">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M7 3v4M17 3v4M3 10h18M7 14h2M11 14h2M15 14h2M7 17h2M11 17h2" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                <span><strong>Check Out</strong><input type="date" name="check_out" min="{{ today()->toDateString() }}" aria-label="Check-out date"></span>
            </label>
            <label class="availability-field">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3" fill="currentColor"/><circle cx="17" cy="9" r="2.5" fill="currentColor"/><path d="M3 20c.6-4.5 3-7 6-7s5.4 2.5 6 7M14 14c3.8.2 5.8 2.2 6.5 6" fill="currentColor"/></svg>
                <span><strong>Guests</strong><select name="guests" aria-label="Number of guests"><option>1 Guest</option><option>2 Guests</option><option>3 Guests</option><option>4 Guests</option><option>5+ Guests</option></select></span>
            </label>
            <label class="availability-field">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11h18v9H3zM5 11V7h14v4M7 16h10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                <span><strong>Room / Cottage</strong><select id="availability-category" aria-label="Accommodation type"><option value="rooms">Choose Option</option><option value="rooms">Rooms</option><option value="cottages">Cottages</option></select></span>
            </label>
            <button class="availability-search" type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                Search Availability
            </button>
        </form>
    </section>

    <section class="room-section" id="about">
        <div class="section-heading">
            <div>
                <span class="heading-rule"></span>
                <h2>Featured Rooms &amp; Cottages</h2>
                <p>Available units ready for your upcoming visit.</p>
            </div>
            <a class="view-all" href="{{ route('rooms') }}">View All Rooms <span aria-hidden="true">→</span></a>
        </div>

        <div class="landing-room-grid">
            @forelse ($featuredItems as $item)
                <article class="landing-room-card">
                    <a class="landing-room-image" href="{{ route('inventory.show', ['category' => $item->category, 'item' => $item->id]) }}">
                        @if ($item->image)
                            <img src="{{ asset($item->image) }}" alt="{{ $item->name }}">
                        @else
                            <span class="landing-room-placeholder" aria-hidden="true">⌂</span>
                        @endif
                        <span class="room-type-tag">{{ $item->type }}</span>
                    </a>
                    <div class="landing-room-content">
                        <h3>{{ $item->name }}</h3>
                        <p><span aria-hidden="true">♟</span> {{ $item->capacity }} Guests</p>
                        <p><span aria-hidden="true">▱</span> {{ $item->beds }} Beds</p>
                        <div class="landing-room-footer">
                            <strong>₱{{ number_format((float) $item->price, 0) }} <small>/ night</small></strong>
                            <a href="{{ route('booking.create', ['category' => $item->category, 'item' => $item->id]) }}">Book Now <span aria-hidden="true">→</span></a>
                        </div>
                    </div>
                </article>
            @empty
                @foreach ([['Rooms','Room','2 Guests','1 Queen Bed','₱2,000','rooms'],['Cottages','Cottage','4 Guests','2 Beds','₱3,500','cottages'],['Villas','Villa','6 Guests','3 Beds','₱5,000','cottages']] as $fallback)
                    <article class="landing-room-card">
                        <a class="landing-room-image" href="{{ route($fallback[5]) }}">
                            <span class="landing-room-placeholder" aria-hidden="true">⌂</span>
                            <span class="room-type-tag">{{ $fallback[1] }}</span>
                        </a>
                        <div class="landing-room-content">
                            <h3>{{ $fallback[0] }}</h3>
                            <p><span aria-hidden="true">♟</span> {{ $fallback[2] }}</p>
                            <p><span aria-hidden="true">▱</span> {{ $fallback[3] }}</p>
                            <div class="landing-room-footer">
                                <strong>{{ $fallback[4] }} <small>/ night</small></strong>
                                <a href="{{ route($fallback[5]) }}">Book Now <span aria-hidden="true">→</span></a>
                            </div>
                        </div>
                    </article>
                @endforeach
            @endforelse
        </div>
    </section>
</main>

<footer class="landing-footer">
    <div class="landing-footer-inner">
        <div>
            <strong class="landing-footer-brand">MITCHELL'S <span>PARK</span></strong>
            <p>Resort &amp; Staycation &middot; Relax, enjoy, and create unforgettable memories.</p>
        </div>
        <nav class="landing-footer-links" aria-label="Footer links">
            <a href="{{ route('rooms') }}">Rooms</a>
            <a href="{{ route('cottages') }}">Cottages</a>
            <a href="{{ route('events') }}">Events</a>
            <a href="{{ route('booking.start') }}">Book Now</a>
            <a href="{{ route('login') }}">Login</a>
        </nav>
    </div>
    <p class="landing-footer-copy">&copy; {{ now()->year }} Mitchell's Park Resort. All rights reserved.</p>
</footer>

@if ($promoVideo)
    <div class="hero-video-modal" id="hero-video-modal" role="dialog" aria-modal="true" aria-labelledby="hero-video-title" hidden>
        <div class="hero-video-backdrop" data-close-video></div>
        <div class="hero-video-dialog">
            <header class="hero-video-dialog-header">
                <h2 id="hero-video-title">{{ $promoVideo->title }}</h2>
                <button class="hero-video-close" type="button" data-close-video aria-label="Close video">&times;</button>
            </header>
            <div class="hero-video-stage">
                @if ($promoVideo->kind === 'embed')
                    <iframe
                        id="hero-video-iframe"
                        data-video-src="{{ $promoVideo->src }}"
                        title="{{ $promoVideo->title }}"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="autoplay; encrypted-media; picture-in-picture"
                        allowfullscreen
                    ></iframe>
                @else
                    <video id="hero-video-player" controls playsinline preload="metadata">
                        <source src="{{ $promoVideo->src }}">
                        Your browser does not support video playback.
                    </video>
                @endif
            </div>
            @if ($promoVideo->kind === 'embed' && $promoVideo->raw_url)
                <footer class="hero-video-dialog-footer">
                    <span>Video not playing in the embed?</span>
                    <a href="{{ $promoVideo->raw_url }}" target="_blank" rel="noopener noreferrer">Open original video &rarr;</a>
                </footer>
            @endif
        </div>
    </div>
@endif

@include('layouts.customer-chat-widget')

<script
    src="{{ asset('js/customer-chat.js').'?v='.filemtime(public_path('js/customer-chat.js')) }}"
    defer
></script>
<script
    src="{{ asset('js/theme-toggle.js').'?v='.filemtime(public_path('js/theme-toggle.js')) }}"
    defer
></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('availability-form');
        const category = document.getElementById('availability-category');
        if (form && category) {
            form.addEventListener('submit', function () {
                form.action = @json(url('/')) + '/' + category.value;
            });
        }

        const slider = document.getElementById('hero-slider');
        if (!slider) {
            return;
        }

        const photos = [
            @json(asset('css/images/frontpage.jpg')),
            @json(asset('css/images/913217057_1462427182001448_441633697948283505_n.jpg'))
        ];
        const previousButton = slider.querySelector('.hero-arrow-left');
        const nextButton = slider.querySelector('.hero-arrow-right');
        const dots = Array.from(slider.querySelectorAll('.hero-dots button'));
        let currentPhoto = 0;
        let autoSlideTimer = null;

        function showPhoto(index) {
            currentPhoto = (index + photos.length) % photos.length;
            slider.style.backgroundImage =
                'linear-gradient(90deg, rgba(5, 13, 24, .56) 0%, rgba(5, 13, 24, .18) 58%, rgba(5, 13, 24, .08) 100%), url("' +
                photos[currentPhoto] +
                '")';

            dots.forEach(function (dot, dotIndex) {
                dot.classList.toggle('active', dotIndex === currentPhoto);
            });
        }

        function stopAutoSlide() {
            if (autoSlideTimer !== null) {
                clearInterval(autoSlideTimer);
                autoSlideTimer = null;
            }
        }

        function startAutoSlide() {
            if (photos.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            stopAutoSlide();
            autoSlideTimer = setInterval(function () {
                const modal = document.getElementById('hero-video-modal');
                if (document.hidden || (modal && !modal.hidden)) {
                    return;
                }
                showPhoto(currentPhoto + 1);
            }, 5000);
        }

        previousButton.addEventListener('click', function () {
            showPhoto(currentPhoto - 1);
            startAutoSlide();
        });

        nextButton.addEventListener('click', function () {
            showPhoto(currentPhoto + 1);
            startAutoSlide();
        });

        dots.forEach(function (dot, index) {
            dot.addEventListener('click', function () {
                showPhoto(index);
                startAutoSlide();
            });
        });

        slider.addEventListener('mouseenter', stopAutoSlide);
        slider.addEventListener('mouseleave', startAutoSlide);

        photos.forEach(function (photo) {
            const preload = new Image();
            preload.src = photo;
        });

        showPhoto(0);
        startAutoSlide();

        const sectionLinks = Array.from(document.querySelectorAll('[data-nav-section]'));
        const aboutSection = document.getElementById('about');

        function setActiveSection(name) {
            sectionLinks.forEach(function (link) {
                link.classList.toggle('is-active', link.dataset.navSection === name);
            });
        }

        function syncActiveSectionFromScroll() {
            if (!aboutSection) {
                return;
            }
            const rect = aboutSection.getBoundingClientRect();
            setActiveSection(rect.top <= 160 ? 'about' : 'home');
        }

        sectionLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                if (link.dataset.navSection) {
                    setActiveSection(link.dataset.navSection);
                }
            });
        });

        window.addEventListener('scroll', syncActiveSectionFromScroll, { passive: true });
        if (window.location.hash === '#about') {
            setActiveSection('about');
        }

        const menuToggle = document.querySelector('[data-landing-menu-toggle]');
        const mobileMenu = document.getElementById('landing-mobile-menu');
        const mobileBackdrop = document.getElementById('landing-mobile-backdrop');
        if (menuToggle && mobileMenu) {
            function setLandingMenuOpen(open) {
                mobileMenu.hidden = !open;
                if (mobileBackdrop) {
                    mobileBackdrop.hidden = !open;
                }
                document.body.classList.toggle('is-landing-menu-open', open);
                menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            menuToggle.addEventListener('click', function () {
                setLandingMenuOpen(mobileMenu.hidden);
            });
            if (mobileBackdrop) {
                mobileBackdrop.addEventListener('click', function () {
                    setLandingMenuOpen(false);
                });
            }
            mobileMenu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    setLandingMenuOpen(false);
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !mobileMenu.hidden) {
                    setLandingMenuOpen(false);
                }
            });
            window.addEventListener('resize', function () {
                if (window.innerWidth > 900 && !mobileMenu.hidden) {
                    setLandingMenuOpen(false);
                }
            });
        }

        const watchBtn = document.querySelector('[data-watch-video]');
        const videoModal = document.getElementById('hero-video-modal');
        if (watchBtn && videoModal) {
            const videoEl = document.getElementById('hero-video-player');
            const iframeEl = document.getElementById('hero-video-iframe');

            function openVideoModal() {
                videoModal.hidden = false;
                document.body.style.overflow = 'hidden';
                if (iframeEl && iframeEl.dataset.videoSrc) {
                    iframeEl.src = iframeEl.dataset.videoSrc;
                }
                if (videoEl) {
                    videoEl.play().catch(function () {});
                }
            }

            function closeVideoModal() {
                videoModal.hidden = true;
                document.body.style.overflow = '';
                if (videoEl) {
                    videoEl.pause();
                }
                if (iframeEl) {
                    iframeEl.removeAttribute('src');
                }
            }

            watchBtn.addEventListener('click', openVideoModal);
            videoModal.querySelectorAll('[data-close-video]').forEach(function (el) {
                el.addEventListener('click', closeVideoModal);
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !videoModal.hidden) {
                    closeVideoModal();
                }
            });
        }
    });
</script>
</body>
</html>
