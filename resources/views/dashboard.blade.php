@extends('layouts.public')

@section('title', 'Dashboard')

@section('content')
<main class="account-dashboard" aria-label="Customer dashboard">
    @if (session('status'))
        <p class="booking-history-notice is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->has('checkout'))
        <p class="booking-history-notice is-error" role="alert">{{ $errors->first('checkout') }}</p>
    @endif

    <section class="customer-welcome-banner">
        <div>
            <span class="guest-catalog-eyebrow">ACCOUNT</span>
            <h1>Welcome back, {{ explode(' ', trim($user->name))[0] }}</h1>
            <p>Check your reservations, message the front desk, or book another stay.</p>
        </div>
        <div class="customer-welcome-actions">
            <a class="btn customer-cta-primary" href="{{ route('booking.start') }}">Start a Booking</a>
            <a class="customer-cta-secondary" href="{{ route('bookings.index') }}">My Bookings</a>
            <a class="customer-cta-secondary" href="{{ route('messages.index') }}">Message Resort</a>
        </div>
    </section>

    <section class="customer-stats-grid" aria-label="Your booking summary">
        <a class="customer-stat-card" href="{{ route('bookings.index') }}">
            <span>Total bookings</span>
            <strong>{{ number_format($stats['total']) }}</strong>
            <small>All stay &amp; event requests</small>
        </a>
        <a class="customer-stat-card {{ $stats['pending'] > 0 ? 'is-highlight' : '' }}" href="{{ route('bookings.index') }}">
            <span>Pending review</span>
            <strong>{{ number_format($stats['pending']) }}</strong>
            <small>Awaiting resort verification</small>
        </a>
        <a class="customer-stat-card" href="{{ route('bookings.index') }}">
            <span>Approved stays</span>
            <strong>{{ number_format($stats['approved']) }}</strong>
            <small>Confirmed reservations</small>
        </a>
        <a class="customer-stat-card {{ $stats['unread_replies'] > 0 ? 'is-highlight' : '' }}" href="{{ route('messages.index') }}">
            <span>Unread messages</span>
            <strong>{{ number_format($stats['unread_replies']) }}</strong>
            <small>Replies from Mitchell's Park</small>
        </a>
    </section>

    <section
        id="customer-live-monitoring"
        class="customer-dashboard-panel monitoring-section is-customer-section"
        aria-label="Live active stay countdown"
        data-monitoring-root
        data-monitoring-role="customer"
        data-monitoring-feed-url="{{ route('dashboard.monitoring') }}"
        data-bookings-url="{{ route('bookings.index') }}"
        data-csrf-token="{{ csrf_token() }}"
    >
        <div class="customer-panel-header monitoring-section-head">
            <div>
                <span class="account-dashboard-number">LIVE TIMER</span>
                <h2>Active stay &amp; event countdown</h2>
            </div>
            <div class="monitoring-summary-pills">
                <span class="monitoring-pill is-ongoing"><i aria-hidden="true"></i> Ongoing: <strong data-monitoring-count="ongoing">{{ $monitoring['summary']['ongoing'] }}</strong></span>
                <span class="monitoring-pill is-almost_finished"><i aria-hidden="true"></i> Expiring: <strong data-monitoring-count="almost_finished">{{ $monitoring['summary']['almost_finished'] }}</strong></span>
                <span class="monitoring-pill is-expired"><i aria-hidden="true"></i> Expired: <strong data-monitoring-count="expired">{{ $monitoring['summary']['expired'] }}</strong></span>
            </div>
        </div>

        <div class="monitoring-alerts" data-monitoring-alerts @if (empty($monitoring['alerts'])) hidden @endif></div>

        <div class="monitoring-arrivals-strip" data-monitoring-arrivals @if (empty($monitoring['awaiting_checkin'])) hidden @endif></div>

        <div class="monitoring-grid" data-monitoring-grid>
            @if (empty($monitoring['items']))
                <div class="monitoring-empty-state">
                    <strong>No active stay or event timer right now</strong>
                    <p>Approved bookings start their live countdown once the resort admin confirms customer check-in arrival.</p>
                </div>
            @endif
        </div>

        <script type="application/json" data-monitoring-initial>@json($monitoring)</script>
    </section>

    <div class="checkout-confirm-modal" id="customer-extend-modal" role="dialog" aria-modal="true" aria-labelledby="customer-extend-title" hidden>
        <div class="checkout-confirm-backdrop" data-extend-modal-close></div>
        <div class="checkout-confirm-dialog monitoring-detail-dialog">
            <div class="monitoring-modal-head">
                <div>
                    <span class="checkout-confirm-eyebrow" data-extend-ref>BK-00000</span>
                    <h2 id="customer-extend-title">Request Stay Extension</h2>
                </div>
                <button class="checkout-confirm-cancel" type="button" data-extend-modal-close aria-label="Close modal">&times;</button>
            </div>
            <p class="cal-modal-error" data-extend-modal-error hidden></p>
            <form method="POST" action="#" data-extend-modal-form class="cal-modal-edit-form">
                @csrf
                <div class="cal-edit-grid">
                    <label>
                        <span>Extension type</span>
                        <select name="duration_type" data-extend-type>
                            <option value="hourly">Extra Hours</option>
                            <option value="daily">Extra Days</option>
                        </select>
                    </label>
                    <label>
                        <span>How many hours / days?</span>
                        <input type="number" name="duration_value" min="1" max="365" value="2" required data-extend-value>
                    </label>
                    <label class="cal-edit-wide">
                        <span>Payment reference / note (optional)</span>
                        <input type="text" name="payment_reference" maxlength="100" placeholder="Optional reference or message for admin" data-extend-note>
                    </label>
                </div>
                <div class="booking-payment-estimate flex-extend-preview" aria-live="polite" data-extend-preview>
                    <span>Checking extension availability...</span>
                    <strong>—</strong>
                </div>
                <div class="monitoring-modal-actions">
                    <button class="admin-booking-approve" type="submit" data-extend-submit>Submit Extension Request</button>
                    <button class="checkout-confirm-cancel" type="button" data-extend-modal-close>Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <section class="customer-dashboard-panels" aria-label="Recent bookings and resort picks">
        <article class="customer-dashboard-panel">
            <div class="customer-panel-header">
                <div>
                    <span class="account-dashboard-number">ACTIVITY</span>
                    <h2>Recent bookings</h2>
                </div>
                <a class="customer-panel-link" href="{{ route('bookings.index') }}">View all</a>
            </div>

            @if ($recentBookings->isEmpty())
                <div class="customer-panel-empty">
                    <p>You haven't made any booking requests yet.</p>
                    <a class="btn customer-cta-primary" href="{{ route('booking.start') }}">Plan your first stay</a>
                </div>
            @else
                <ul class="customer-recent-list">
                    @foreach ($recentBookings as $booking)
                        <li class="customer-recent-item">
                            @php
                                [$recStart, $recEnd] = \App\Support\BookingMonitoring::resolveSchedule($booking);
                                $recDur = \App\Support\StayDurationCalculator::formatDurationLabel($booking);
                            @endphp
                            <div>
                                <strong>{{ $booking->item_name ?? 'Resort booking' }} <small>({{ $recDur }})</small></strong>
                                <p>
                                    {{ $recStart ? $recStart->format('M j g:i A') : '—' }} – {{ $recEnd ? $recEnd->format('M j, Y g:i A') : '—' }}
                                    &middot; ₱{{ number_format((float) $booking->total_price, 2) }}
                                </p>
                            </div>
                            <div class="customer-recent-actions">
                                <span class="booking-history-status is-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
                                @if (in_array($booking->status, ['approved', 'expired'], true) && $booking->cancellation_status !== 'pending')
                                    <form method="POST" action="{{ route('bookings.check-out', ['booking' => $booking->id]) }}" data-checkout-form data-checkout-item="{{ $booking->item_name ?? 'this booking' }}">
                                        @csrf
                                        <button class="booking-checkout-btn is-compact" type="submit">Check Out</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>

        <article class="customer-dashboard-panel">
            <div class="customer-panel-header">
                <div>
                    <span class="account-dashboard-number">FEATURED AVAILABLE</span>
                    <h2>Ready to book now</h2>
                </div>
                <a class="customer-panel-link" href="{{ route('booking.start') }}">All options</a>
            </div>

            @if ($featuredPicks->isEmpty())
                <div class="customer-panel-empty">
                    <p>Available rooms, cottages, and event halls will appear here soon.</p>
                </div>
            @else
                <ul class="customer-pick-list">
                    @foreach ($featuredPicks as $pick)
                        <li class="customer-pick-item">
                            <a class="customer-pick-thumb" href="{{ route('inventory.show', ['category' => $pick->category, 'item' => $pick->id]) }}">
                                @if ($pick->image)
                                    <img src="{{ asset($pick->image) }}" alt="{{ $pick->name }}">
                                @else
                                    <span aria-hidden="true">⌂</span>
                                @endif
                            </a>
                            <div class="customer-pick-info">
                                <span class="customer-pick-tag">{{ $pick->category_label }}</span>
                                <strong>{{ $pick->name }}</strong>
                                <p>Up to {{ $pick->capacity }} guests &middot; ₱{{ number_format((float) $pick->price, 2) }} / {{ $pick->price_unit }}</p>
                            </div>
                            <a class="customer-pick-btn" href="{{ route('booking.create', ['category' => $pick->category, 'item' => $pick->id]) }}">Book</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>
    </section>
</main>
<script src="{{ asset('js/booking-monitoring.js').'?v='.filemtime(public_path('js/booking-monitoring.js')) }}" defer></script>
@endsection
