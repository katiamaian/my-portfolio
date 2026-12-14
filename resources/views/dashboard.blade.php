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
            <span class="guest-catalog-eyebrow">GUEST DASHBOARD</span>
            <h1>Welcome back, {{ explode(' ', trim($user->name))[0] }}</h1>
            <p>Browse available rooms, cottages, and event halls, check your booking status, or message our resort team anytime.</p>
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

    <section class="account-dashboard-grid" aria-label="Explore Mitchell's Park">
        <a class="account-dashboard-card" href="{{ route('rooms') }}">
            <span class="account-dashboard-number">01 &middot; STAYS</span>
            <h2>Rooms</h2>
            <p>Comfortable rooms for couples, families, and weekend getaways.</p>
            <span class="account-dashboard-link">Explore rooms <span aria-hidden="true">&rarr;</span></span>
        </a>
        <a class="account-dashboard-card" href="{{ route('cottages') }}">
            <span class="account-dashboard-number">02 &middot; RELAX</span>
            <h2>Cottages</h2>
            <p>Private cottages tucked into a peaceful corner of the resort.</p>
            <span class="account-dashboard-link">Explore cottages <span aria-hidden="true">&rarr;</span></span>
        </a>
        <a class="account-dashboard-card" href="{{ route('events') }}">
            <span class="account-dashboard-number">03 &middot; CELEBRATE</span>
            <h2>Event Halls</h2>
            <p>Spacious venues for birthdays, reunions, weddings, and team events.</p>
            <span class="account-dashboard-link">Explore venues <span aria-hidden="true">&rarr;</span></span>
        </a>
        <a class="account-dashboard-card" href="{{ route('profile.edit') }}">
            <span class="account-dashboard-number">04 &middot; ACCOUNT</span>
            <h2>My Profile</h2>
            <p>Update your contact details and profile photo for smoother check-ins.</p>
            <span class="account-dashboard-link">Edit profile <span aria-hidden="true">&rarr;</span></span>
        </a>
    </section>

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
                            <div>
                                <strong>{{ $booking->item_name ?? 'Resort booking' }}</strong>
                                <p>
                                    @if ($booking->event_hall_id)
                                        {{ \Illuminate\Support\Carbon::parse($booking->event_date)->format('M j, Y') }}
                                    @else
                                        {{ \Illuminate\Support\Carbon::parse($booking->check_in)->format('M j') }} – {{ \Illuminate\Support\Carbon::parse($booking->check_out)->format('M j, Y') }}
                                    @endif
                                    &middot; ₱{{ number_format((float) $booking->total_price, 2) }}
                                </p>
                            </div>
                            <div class="customer-recent-actions">
                                <span class="booking-history-status is-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
                                @if ($booking->status === 'approved' && $booking->cancellation_status !== 'pending')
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
@endsection
