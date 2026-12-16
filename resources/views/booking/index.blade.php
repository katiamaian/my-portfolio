@extends('layouts.public')

@section('title', $heading)
@section('body_class', 'guest-catalog booking-history-page')

@section('content')
<main class="booking-history-main">
    <header class="booking-history-heading booking-history-header-bar">
        <div>
            <span class="booking-history-eyebrow">YOUR RESORT JOURNAL</span>
            <h1>{{ $heading }}</h1>
            <p>Track and filter the booking requests connected to your account.</p>
        </div>
        <a class="booking-history-browse booking-history-cta" href="{{ route('booking.start') }}">+ New booking</a>
    </header>

    @if (session('status'))
        <p class="booking-history-notice is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="booking-history-notice is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    @php
        $bookingCategories = [
            'rooms' => ['label' => 'Room Bookings', 'singular' => 'Room'],
            'cottages' => ['label' => 'Cottage Bookings', 'singular' => 'Cottage'],
            'events' => ['label' => 'Event Bookings', 'singular' => 'Event'],
        ];
        $statusSubmenu = [
            'all' => ['label' => null, 'param' => null],
            'pending' => ['label' => 'Pending', 'param' => 'pending'],
            'confirmed' => ['label' => 'Confirmed', 'param' => 'confirmed'],
            'checked_out' => ['label' => 'Checked Out / Completed', 'param' => 'checked_out'],
            'cancelled' => ['label' => 'Cancelled', 'param' => 'cancelled'],
        ];
        $statusLabels = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'checked_out' => 'Checked Out / Completed',
            'cancelled' => 'Cancelled',
        ];
        $activeFilterLabel = $category !== null
            ? $bookingCategories[$category]['label'] . ($status !== null ? ' · ' . ($statusLabels[$status] ?? ucfirst($status)) : '')
            : ($status !== null ? 'All Bookings · ' . ($statusLabels[$status] ?? ucfirst($status)) : 'All Bookings');
    @endphp

    <div class="booking-mgmt-layout" data-booking-sidebar-layout>
        <aside class="booking-mgmt-sidebar" aria-label="My Bookings categories" data-booking-accordion>
            <button
                type="button"
                class="booking-mgmt-mobile-toggle"
                aria-expanded="false"
                aria-controls="customer-booking-mgmt-menu"
                data-booking-mobile-toggle
            >
                <span class="booking-mgmt-mobile-title">
                    <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="14" y1="12" y2="12"/><line x1="4" x2="10" y1="18" y2="18"/></svg>
                    <span>My Bookings</span>
                </span>
                <span class="booking-mgmt-mobile-current">
                    <span>{{ $activeFilterLabel }}</span>
                    <svg class="lucide-icon booking-mobile-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </span>
            </button>

            <div class="booking-mgmt-panel" id="customer-booking-mgmt-menu" data-booking-mobile-panel>
                <div class="booking-mgmt-head">
                    <span class="booking-mgmt-eyebrow">Booking Management</span>
                </div>

                <nav class="booking-mgmt-nav" aria-label="Filter my bookings by category and status">
                    <a
                        href="{{ route('bookings.index') }}"
                        class="booking-acc-all {{ $category === null && $status === null ? 'is-active' : '' }}"
                        @if ($category === null && $status === null) aria-current="page" @endif
                    >
                        <span class="booking-acc-label">
                            <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>
                            <span>All Bookings</span>
                        </span>
                        @if (($counts['all'] ?? 0) > 0)
                            <span class="booking-count-badge">{{ $counts['all'] }}</span>
                        @endif
                    </a>

                    @foreach ($bookingCategories as $catKey => $catMeta)
                        @php
                            $isExpanded = $category === $catKey;
                            $catTotal = $counts[$catKey] ?? 0;
                        @endphp
                        <div class="booking-acc-group {{ $isExpanded ? 'is-open' : '' }}" data-acc-group="{{ $catKey }}">
                            <button
                                type="button"
                                class="booking-acc-trigger {{ $isExpanded ? 'is-parent-active' : '' }}"
                                aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                aria-controls="cust-page-sub-{{ $catKey }}"
                                data-acc-trigger
                            >
                                <span class="booking-acc-label">
                                    @if ($catKey === 'rooms')
                                        <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 20v-8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v8"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M12 4v6"/><path d="M2 18h20"/></svg>
                                    @elseif ($catKey === 'cottages')
                                        <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                                    @else
                                        <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/></svg>
                                    @endif
                                    <span>{{ $catMeta['label'] }}</span>
                                </span>
                                <span class="booking-acc-right">
                                    @if ($catTotal > 0)
                                        <span class="booking-count-badge">{{ $catTotal }}</span>
                                    @endif
                                    <svg class="lucide-icon booking-chev-right" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                    <svg class="lucide-icon booking-chev-down" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </span>
                            </button>

                            <div class="booking-acc-panel" id="cust-page-sub-{{ $catKey }}" data-acc-panel>
                                <ul class="booking-acc-submenu">
                                    @foreach ($statusSubmenu as $subKey => $subMeta)
                                        @php
                                            $subLabel = $subMeta['label'] ?? ('All ' . $catMeta['singular'] . ' Bookings');
                                            $subCount = $categoryCounts[$catKey][$subKey] ?? 0;
                                            $isSubActive = $category === $catKey && (
                                                ($subMeta['param'] === null && $status === null) ||
                                                ($subMeta['param'] !== null && $status === $subMeta['param'])
                                            );
                                            $subHref = $subMeta['param'] === null
                                                ? route('bookings.index', ['category' => $catKey])
                                                : route('bookings.index', ['category' => $catKey, 'status' => $subMeta['param']]);
                                        @endphp
                                        <li>
                                            <a
                                                href="{{ $subHref }}"
                                                class="booking-sub-link {{ $isSubActive ? 'is-active' : '' }}"
                                                @if ($isSubActive) aria-current="page" @endif
                                            >
                                                <span class="booking-acc-label">
                                                    @if ($subKey === 'all')
                                                        <svg class="lucide-icon is-sub" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                                                    @elseif ($subKey === 'pending')
                                                        <svg class="lucide-icon is-sub" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                                    @elseif ($subKey === 'confirmed')
                                                        <svg class="lucide-icon is-sub" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                                                    @elseif ($subKey === 'checked_out')
                                                        <svg class="lucide-icon is-sub" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                                    @else
                                                        <svg class="lucide-icon is-sub" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
                                                    @endif
                                                    <span>{{ $subLabel }}</span>
                                                </span>
                                                @if ($subCount > 0)
                                                    <span class="booking-count-badge is-sub">{{ $subCount }}</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>
        </aside>

        <div class="booking-mgmt-main">
            @if ($category !== null || $status !== null)
                <div class="booking-active-filter-bar" role="region" aria-label="Active booking filter">
                    <span>Showing: <strong>{{ $activeFilterLabel }}</strong> ({{ $bookings->count() }})</span>
                    <a class="booking-clear-filter-link" href="{{ route('bookings.index') }}">Show All Bookings</a>
                </div>
            @endif

    @forelse ($bookings as $booking)
        @php
            $bookingCat = $booking->room_id ? 'rooms' : ($booking->cottage_id ? 'cottages' : 'events');
            $itemId = $booking->room_id ?: ($booking->cottage_id ?: $booking->event_hall_id);
            $categoryLabel = $bookingCat === 'events' ? 'Event venue' : ($bookingCat === 'rooms' ? 'Room' : 'Cottage');
            $hasSubmittedPaymentProof = $booking->payment_status === 'pending_verification'
                && $booking->payment_reference
                && $booking->payment_proof_path;
            [$schedStart, $schedEnd] = \App\Support\BookingMonitoring::resolveSchedule($booking);
            $durationLabel = \App\Support\StayDurationCalculator::formatDurationLabel($booking);
            $tz = \App\Support\BookingMonitoring::DISPLAY_TIMEZONE;
        @endphp
        <article class="booking-history-card">
            <div class="booking-history-card-top">
                <div>
                    <span class="booking-history-kind">{{ $categoryLabel }} request #{{ $booking->id }} · {{ $durationLabel }}</span>
                    <h2>{{ $booking->item_name }}</h2>
                </div>
                <span class="booking-history-status is-{{ $booking->status }}">
                    @if ($booking->status === 'approved' && ! empty($booking->scheduled_start_at) && empty($booking->checked_in_at))
                        Approved · Awaiting Check-In
                    @else
                        {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                    @endif
                </span>
            </div>

            @if ($bookingCat === 'events' && $booking->event_type)
                <div class="booking-history-event-title">
                    <span>Event</span>
                    <strong>{{ $booking->event_type }}</strong>
                </div>
            @endif
            <div class="booking-history-dates">
                <div>
                    <span>CHECK-IN</span>
                    <strong>{{ $schedStart ? $schedStart->format('M j, Y g:i A') : '—' }}</strong>
                </div>
                <div>
                    <span>EXPECTED CHECKOUT</span>
                    <strong>{{ $schedEnd ? $schedEnd->format('M j, Y g:i A') : '—' }}</strong>
                </div>
                <div>
                    <span>DURATION</span>
                    <strong>{{ $durationLabel }}</strong>
                </div>
                <div class="booking-history-guests"><span>GUESTS</span><strong>{{ $booking->guests }}</strong></div>
            </div>

            <div class="booking-history-card-bottom">
                <div class="booking-history-amounts">
                    <span>Booking total</span>
                    <strong>₱{{ number_format((float) $booking->total_price, 2) }}</strong>
                    <span>Payment status</span>
                    <strong>{{ ucfirst(str_replace('_', ' ', $booking->payment_status)) }}</strong>
                    <span>{{ $hasSubmittedPaymentProof ? 'Payment proof' : 'Paid so far' }}</span>
                    <strong>{{ $hasSubmittedPaymentProof ? 'Awaiting review' : '₱'.number_format((float) $booking->amount_paid, 2) }}</strong>
                </div>
                <div class="booking-history-actions">
                    @if (in_array($booking->status, ['approved', 'expired'], true) && $booking->cancellation_status !== 'pending' && $booking->checked_out_at === null)
                        <form method="POST" action="{{ route('bookings.check-out', ['booking' => $booking->id]) }}" data-checkout-form data-checkout-item="{{ $booking->item_name ?? 'this booking' }}">
                            @csrf
                            <button class="booking-checkout-btn" type="submit">Check Out</button>
                        </form>
                    @endif
                    <a class="booking-history-browse" href="{{ route('inventory.show', ['category' => $bookingCat, 'item' => $itemId]) }}">View item details</a>
                </div>
            </div>

            @if (! empty($booking->checked_in_at) && $booking->status !== 'checked_out')
                <p class="booking-history-notice is-success">Checked in on {{ \Illuminate\Support\Carbon::parse($booking->checked_in_at, 'UTC')->setTimezone($tz)->format('M j, Y g:i A') }}. Live countdown active on your Dashboard.</p>
            @endif

            @if ($booking->status === 'checked_out' && $booking->checked_out_at)
                <p class="booking-history-notice is-success">Checked out on {{ \Illuminate\Support\Carbon::parse($booking->checked_out_at, 'UTC')->setTimezone($tz)->format('M j, Y g:i A') }}.</p>
            @endif

            @if ($booking->status === 'pending' && $hasSubmittedPaymentProof)
                <p class="booking-history-notice">Your payment screenshot and reference are awaiting admin verification.</p>
            @elseif ($booking->status === 'pending' && (float) $booking->amount_paid < (float) $booking->total_price)
                <p class="booking-history-notice">Full payment of ₱{{ number_format(max(0, (float) $booking->total_price - (float) $booking->amount_paid), 2) }} is required before admin can approve this booking.</p>
            @endif

            @if ($booking->pending_extension)
                @php
                    $extEnd = \Illuminate\Support\Carbon::parse($booking->pending_extension->requested_end_at, 'UTC')->setTimezone($tz);
                @endphp
                <p class="booking-history-notice">Extension request pending approval: +{{ $booking->pending_extension->duration_value }} {{ $booking->pending_extension->duration_type === 'hourly' ? 'hr(s)' : 'day(s)' }} (New checkout {{ $extEnd->format('M j, Y g:i A') }} · +₱{{ number_format((float) $booking->pending_extension->additional_price, 2) }}).</p>
            @elseif (in_array($booking->status, ['approved', 'expired'], true) && $booking->checked_out_at === null && $booking->cancellation_status !== 'pending')
                <form class="booking-extension-inline-form" method="POST" action="{{ route('bookings.extend', ['booking' => $booking->id]) }}" data-inline-extend-form data-extend-check-url="{{ route('bookings.extend.check', ['booking' => $booking->id]) }}">
                    @csrf
                    <label>Need more time? Request a stay extension</label>
                    <div class="booking-extension-row">
                        <select name="duration_type" required>
                            <option value="hourly">Extra Hours</option>
                            <option value="daily">Extra Days</option>
                        </select>
                        <input type="number" name="duration_value" min="1" max="365" value="2" required aria-label="Extension duration">
                        <input type="text" name="reason" maxlength="200" placeholder="Optional note / payment ref">
                        <button class="booking-checkout-btn is-extend" type="submit">Request Extension</button>
                    </div>
                    <small class="booking-extend-feedback" data-extend-feedback></small>
                </form>
            @endif

            @if ($booking->cancellation_status === 'pending')
                <p class="booking-history-notice">Your cancellation/refund request is awaiting review.</p>
            @elseif ($booking->cancellation_status === 'approved')
                <p class="booking-history-notice">Cancellation approved. The resort will process any approved refund manually.</p>
            @elseif ($booking->cancellation_status === 'rejected')
                <p class="booking-history-notice">Your cancellation/refund request was declined.</p>
            @endif

            @if ((in_array($booking->status, ['pending', 'approved'], true) || ($booking->status === 'rejected' && ((float) $booking->amount_paid > 0 || $hasSubmittedPaymentProof))) && in_array($booking->cancellation_status, ['none', 'rejected'], true))
                <form class="booking-cancellation-form" method="POST" action="{{ route('bookings.refund-request', ['booking' => $booking->id]) }}">
                    @csrf
                    <label for="reason-{{ $booking->id }}">Request cancellation/refund</label>
                    <div class="booking-cancellation-row">
                        <textarea id="reason-{{ $booking->id }}" name="reason" rows="2" minlength="5" maxlength="2000" placeholder="Describe your reason for cancellation or refund request..." required>{{ old('reason') }}</textarea>
                        <button class="booking-cancel-submit" type="submit">Send request</button>
                    </div>
                    @error('reason') <small class="booking-field-error">{{ $message }}</small> @enderror
                </form>
            @endif
        </article>
    @empty
        <section class="booking-history-empty">
            <h2>No booking requests{{ $category ? ' for ' . strtolower($category) : '' }} yet</h2>
            <p>Browse rooms, cottages, or event venues to send your first request.</p>
            <a class="booking-history-browse" href="{{ route('booking.start') }}">Start a booking</a>
            @if ($category || $status)
                <a class="booking-history-browse" href="{{ route('bookings.index') }}">View all bookings</a>
            @endif
        </section>
    @endforelse
        </div>
    </div>

    <script>
        (function () {
            var root = document.querySelector("[data-booking-accordion]");
            if (!root) {
                return;
            }

            var groups = Array.from(root.querySelectorAll("[data-acc-group]"));
            groups.forEach(function (group) {
                var trigger = group.querySelector("[data-acc-trigger]");
                if (!trigger) {
                    return;
                }

                trigger.addEventListener("click", function () {
                    var wasOpen = group.classList.contains("is-open");

                    groups.forEach(function (other) {
                        other.classList.remove("is-open");
                        var otherBtn = other.querySelector("[data-acc-trigger]");
                        if (otherBtn) {
                            otherBtn.setAttribute("aria-expanded", "false");
                        }
                    });

                    if (!wasOpen) {
                        group.classList.add("is-open");
                        trigger.setAttribute("aria-expanded", "true");
                    }
                });
            });

            var mobileBtn = root.querySelector("[data-booking-mobile-toggle]");
            var mobilePanel = root.querySelector("[data-booking-mobile-panel]");
            if (mobileBtn && mobilePanel) {
                mobileBtn.addEventListener("click", function () {
                    var open = root.classList.toggle("is-mobile-open");
                    mobileBtn.setAttribute("aria-expanded", open ? "true" : "false");
                });
            }
        })();
    </script>
</main>
@endsection
