@extends('layouts.public')

@php
    $name = $item->{$definition['name_field']};
    $galleryImages = \App\Support\ResortInventory::allImages($item);
    $photoCount = count($galleryImages);
    $showRates = \App\Support\StayDurationCalculator::pricingRules($item);
    $itemOffers = \App\Support\ResortInventory::parseOffers($item->offers ?? null);
    $isAvailable = $item->status === 'available';
    $hasDescription = \is_string($item->description ?? null) && trim($item->description) !== '';
@endphp

@section('title', $name)

@section('content')
<main class="booking-main inventory-detail-page">
    <a class="booking-back-link" href="{{ route($category) }}">&larr; Back to {{ strtolower($definition['label']) }}</a>

    <div class="booking-layout inventory-detail-layout">
        <aside class="booking-summary inventory-detail-card">
            <div class="listing-gallery" data-listing-gallery>
                <div class="booking-summary-photo listing-gallery-stage {{ $photoCount > 0 ? 'is-clickable' : '' }}">
                    @if ($photoCount > 0)
                        <img
                            src="{{ asset($galleryImages[0]) }}"
                            alt="{{ $name }}"
                            data-gallery-main-img
                            data-gallery-open-lightbox
                        >
                        @if ($photoCount > 1)
                            <button type="button" class="listing-gallery-nav is-prev" data-gallery-control data-gallery-prev aria-label="Previous photo">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <button type="button" class="listing-gallery-nav is-next" data-gallery-control data-gallery-next aria-label="Next photo">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <span class="listing-gallery-counter" data-gallery-counter>1 / {{ $photoCount }}</span>
                        @endif
                        <button type="button" class="listing-gallery-zoom" data-gallery-control data-gallery-open-lightbox aria-label="View full photo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>View</span>
                        </button>
                    @else
                        <span aria-hidden="true">⌂</span>
                    @endif
                    <span class="booking-summary-tag">{{ $definition['singular'] }}</span>
                </div>

                @if ($photoCount > 1)
                    <div class="listing-gallery-thumbs" role="list" aria-label="Listing photo gallery">
                        @foreach ($galleryImages as $idx => $imgPath)
                            <button
                                type="button"
                                class="listing-gallery-thumb {{ $idx === 0 ? 'is-active' : '' }}"
                                data-gallery-control
                                data-gallery-thumb
                                data-gallery-index="{{ $idx }}"
                                data-gallery-src="{{ asset($imgPath) }}"
                                aria-label="Show photo {{ $idx + 1 }} of {{ $photoCount }}"
                                aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}"
                            >
                                <img src="{{ asset($imgPath) }}" alt="{{ $name }} photo {{ $idx + 1 }}" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="booking-summary-content detail-summary-body">
                <div class="detail-summary-top">
                    <span class="booking-summary-label">{{ $definition['label'] }}</span>
                    <span class="detail-status-pill {{ $isAvailable ? 'is-available' : 'is-unavailable' }}">
                        <span class="detail-status-dot" aria-hidden="true"></span>
                        {{ $isAvailable ? 'Available to request' : 'Currently unavailable' }}
                    </span>
                </div>

                <h1 class="detail-summary-title">{{ $name }}</h1>

                <div class="detail-price-box">
                    <div class="detail-price-main">
                        <strong>₱{{ number_format($showRates['daily_rate'], 2) }}</strong>
                        <span>/ day</span>
                    </div>
                    <div class="detail-price-sub">
                        <span>₱{{ number_format($showRates['hourly_rate'], 2) }} / hr</span>
                        <span class="detail-price-dot" aria-hidden="true">&middot;</span>
                        <span>Up to {{ $item->capacity }} {{ Str::plural('guest', (int) $item->capacity) }}</span>
                    </div>
                </div>

                @if ($isAvailable)
                    @auth
                        <a class="btn inventory-detail-book detail-book-cta" href="{{ route('booking.create', ['category' => $category, 'item' => $item->id]) }}">Book this {{ strtolower($definition['singular']) }}</a>
                    @else
                        <a class="btn inventory-detail-book detail-book-cta" href="{{ route('login') }}">Log in to book</a>
                    @endauth
                @else
                    <p class="detail-unavailable-note">This {{ strtolower($definition['singular']) }} is temporarily unavailable for online booking. Check other open {{ strtolower($definition['label']) }}.</p>
                @endif
            </div>
        </aside>

        <section class="booking-form-card inventory-detail-information detail-info-card">
            <span class="booking-eyebrow">LISTING DETAILS</span>
            <h2>About this {{ strtolower($definition['singular']) }}</h2>
            <p class="detail-description">
                {{ $hasDescription ? $item->description : 'Enjoy a relaxing stay at Mitchell\'s Park Resort with flexible hourly or daily booking options.' }}
            </p>

            <div class="detail-specs-grid">
                @if ($definition['type_field'])
                    <div class="detail-spec-tile">
                        <span class="detail-spec-label">Type</span>
                        <strong class="detail-spec-value">{{ $item->{$definition['type_field']} }}</strong>
                    </div>
                @endif
                <div class="detail-spec-tile">
                    <span class="detail-spec-label">Capacity</span>
                    <strong class="detail-spec-value">Up to {{ $item->capacity }} {{ Str::plural('guest', (int) $item->capacity) }}</strong>
                </div>
                <div class="detail-spec-tile">
                    <span class="detail-spec-label">Daily Rate</span>
                    <strong class="detail-spec-value">₱{{ number_format($showRates['daily_rate'], 2) }} <small>/ day</small></strong>
                    <span class="detail-spec-hint">{{ $showRates['min_days'] }}–{{ $showRates['max_days'] }} days</span>
                </div>
                <div class="detail-spec-tile">
                    <span class="detail-spec-label">Hourly Rate</span>
                    <strong class="detail-spec-value">₱{{ number_format($showRates['hourly_rate'], 2) }} <small>/ hour</small></strong>
                    <span class="detail-spec-hint">{{ $showRates['min_hours'] }}–{{ $showRates['max_hours'] }} hours</span>
                </div>
                @if ($showRates['overnight_rate'] !== null)
                    <div class="detail-spec-tile">
                        <span class="detail-spec-label">Overnight Rate</span>
                        <strong class="detail-spec-value">₱{{ number_format($showRates['overnight_rate'], 2) }}</strong>
                        <span class="detail-spec-hint">Optional 1-day overnight package</span>
                    </div>
                @endif
                @if ($showRates['additional_charge'] > 0)
                    <div class="detail-spec-tile">
                        <span class="detail-spec-label">Additional Charge</span>
                        <strong class="detail-spec-value">₱{{ number_format($showRates['additional_charge'], 2) }}</strong>
                    </div>
                @endif
                @if ($showRates['cleaning_buffer_minutes'] > 0)
                    <div class="detail-spec-tile">
                        <span class="detail-spec-label">Prep &amp; Cleaning Buffer</span>
                        <strong class="detail-spec-value">{{ $showRates['cleaning_buffer_minutes'] }} minutes</strong>
                        <span class="detail-spec-hint">Reserved between guests</span>
                    </div>
                @endif
            </div>

            @if ($itemOffers !== [])
                <div class="listing-detail-offers detail-offers-section">
                    <span class="detail-spec-label">Included Offers &amp; Perks</span>
                    <div class="listing-offers-row" aria-label="Included offers">
                        @foreach ($itemOffers as $offerLabel)
                            <span class="listing-offer-tag">{{ $offerLabel }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="detail-info-footer">
                <a class="booking-back-link" href="{{ route('booking.start') }}">Browse booking options &rarr;</a>
            </div>
        </section>
    </div>

    @if ($photoCount > 0)
        <div class="listing-lightbox" id="listing-lightbox" role="dialog" aria-modal="true" aria-label="{{ $name }} photos" hidden>
            <div class="listing-lightbox-backdrop" data-lightbox-close></div>
            <div class="listing-lightbox-dialog">
                <header class="listing-lightbox-bar">
                    <span class="listing-lightbox-title">{{ $name }}</span>
                    <span class="listing-lightbox-count" data-lightbox-counter>1 / {{ $photoCount }}</span>
                    <button type="button" class="listing-lightbox-close" data-gallery-control data-lightbox-close aria-label="Close photo viewer">&times;</button>
                </header>
                <div class="listing-lightbox-stage" data-lightbox-stage>
                    @if ($photoCount > 1)
                        <button type="button" class="listing-lightbox-nav is-prev" data-gallery-control data-lightbox-prev aria-label="Previous photo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    @endif
                    <img src="{{ asset($galleryImages[0]) }}" alt="{{ $name }}" data-lightbox-img>
                    @if ($photoCount > 1)
                        <button type="button" class="listing-lightbox-nav is-next" data-gallery-control data-lightbox-next aria-label="Next photo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    @endif
                </div>
                @if ($photoCount > 1)
                    <footer class="listing-lightbox-footer">
                        <div class="listing-lightbox-thumbs" role="list" aria-label="Choose photo">
                            @foreach ($galleryImages as $idx => $imgPath)
                                <button
                                    type="button"
                                    class="listing-lightbox-thumb {{ $idx === 0 ? 'is-active' : '' }}"
                                    data-gallery-control
                                    data-lightbox-thumb
                                    data-gallery-index="{{ $idx }}"
                                    aria-label="View photo {{ $idx + 1 }} of {{ $photoCount }}"
                                >
                                    <img src="{{ asset($imgPath) }}" alt="{{ $name }} photo {{ $idx + 1 }}" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                        <div class="listing-lightbox-mobile-controls">
                            <button type="button" class="listing-lightbox-mobile-btn" data-gallery-control data-lightbox-prev>&lsaquo; Prev</button>
                            <span class="listing-lightbox-swipe-hint">Swipe photo</span>
                            <button type="button" class="listing-lightbox-mobile-btn" data-gallery-control data-lightbox-next>Next &rsaquo;</button>
                        </div>
                    </footer>
                @endif
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const gallery = document.querySelector('[data-listing-gallery]');
                if (!gallery) return;

                const sources = @json(array_map(static fn ($p) => asset($p), $galleryImages));
                if (!sources.length) return;

                let currentIndex = 0;
                const stage = gallery.querySelector('.listing-gallery-stage');
                const mainImg = gallery.querySelector('[data-gallery-main-img]');
                const counter = gallery.querySelector('[data-gallery-counter]');
                const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));

                const lightbox = document.getElementById('listing-lightbox');
                const lbStage = lightbox ? lightbox.querySelector('[data-lightbox-stage]') : null;
                const lbImg = lightbox ? lightbox.querySelector('[data-lightbox-img]') : null;
                const lbCounter = lightbox ? lightbox.querySelector('[data-lightbox-counter]') : null;
                const lbThumbs = lightbox ? Array.from(lightbox.querySelectorAll('[data-lightbox-thumb]')) : [];

                function showIndex(idx, shouldScrollThumb) {
                    currentIndex = (idx + sources.length) % sources.length;
                    const src = sources[currentIndex];
                    if (mainImg) mainImg.src = src;
                    if (counter) counter.textContent = (currentIndex + 1) + ' / ' + sources.length;
                    if (lbImg) lbImg.src = src;
                    if (lbCounter) lbCounter.textContent = (currentIndex + 1) + ' / ' + sources.length;
                    thumbs.forEach(function (btn, i) {
                        const active = i === currentIndex;
                        btn.classList.toggle('is-active', active);
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        if (active && shouldScrollThumb && btn.scrollIntoView) {
                            btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                        }
                    });
                    lbThumbs.forEach(function (btn, i) {
                        const active = i === currentIndex;
                        btn.classList.toggle('is-active', active);
                        if (active && shouldScrollThumb && btn.scrollIntoView) {
                            btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                        }
                    });
                }

                function bindSwipe(el) {
                    if (!el || sources.length < 2) return;
                    let startX = 0;
                    let startY = 0;
                    let moved = false;

                    el.addEventListener('touchstart', function (e) {
                        if (!e.touches || e.touches.length !== 1) return;
                        startX = e.touches[0].clientX;
                        startY = e.touches[0].clientY;
                        moved = false;
                    }, { passive: true });

                    el.addEventListener('touchmove', function (e) {
                        if (!e.touches || e.touches.length !== 1) return;
                        const dx = e.touches[0].clientX - startX;
                        const dy = e.touches[0].clientY - startY;
                        if (Math.abs(dx) > 18 && Math.abs(dx) > Math.abs(dy)) {
                            moved = true;
                        }
                    }, { passive: true });

                    el.addEventListener('touchend', function (e) {
                        if (!moved || !e.changedTouches || !e.changedTouches.length) return;
                        const dx = e.changedTouches[0].clientX - startX;
                        const dy = e.changedTouches[0].clientY - startY;
                        if (Math.abs(dx) >= 35 && Math.abs(dx) > Math.abs(dy)) {
                            showIndex(dx < 0 ? currentIndex + 1 : currentIndex - 1, true);
                        }
                    }, { passive: true });
                }

                function openLightbox() {
                    if (!lightbox) return;
                    showIndex(currentIndex, true);
                    lightbox.hidden = false;
                    document.body.style.overflow = 'hidden';
                }

                function closeLightbox() {
                    if (!lightbox || lightbox.hidden) return;
                    lightbox.hidden = true;
                    document.body.style.overflow = '';
                }

                bindSwipe(stage);
                bindSwipe(lbStage);

                thumbs.forEach(function (btn, i) {
                    btn.addEventListener('click', function () { showIndex(i, true); });
                });
                lbThumbs.forEach(function (btn, i) {
                    btn.addEventListener('click', function () { showIndex(i, true); });
                });

                gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', function (e) {
                    e.stopPropagation();
                    showIndex(currentIndex - 1, true);
                });
                gallery.querySelector('[data-gallery-next]')?.addEventListener('click', function (e) {
                    e.stopPropagation();
                    showIndex(currentIndex + 1, true);
                });
                gallery.querySelectorAll('[data-gallery-open-lightbox]').forEach(function (el) {
                    el.addEventListener('click', openLightbox);
                });

                if (lightbox) {
                    lightbox.querySelectorAll('[data-lightbox-close]').forEach(function (el) {
                        el.addEventListener('click', closeLightbox);
                    });
                    lightbox.querySelectorAll('[data-lightbox-prev]').forEach(function (el) {
                        el.addEventListener('click', function () { showIndex(currentIndex - 1, true); });
                    });
                    lightbox.querySelectorAll('[data-lightbox-next]').forEach(function (el) {
                        el.addEventListener('click', function () { showIndex(currentIndex + 1, true); });
                    });
                    document.addEventListener('keydown', function (e) {
                        if (lightbox.hidden) return;
                        if (e.key === 'Escape') closeLightbox();
                        else if (e.key === 'ArrowLeft' && sources.length > 1) showIndex(currentIndex - 1, true);
                        else if (e.key === 'ArrowRight' && sources.length > 1) showIndex(currentIndex + 1, true);
                    });
                }
            });
        </script>
    @endif
</main>
@endsection
