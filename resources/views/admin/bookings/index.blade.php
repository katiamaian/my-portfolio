@extends('layouts.public')

@section('title', 'Booking Requests')
@section('body_class', 'booking-requests-page')

@section('content')
<main class="admin-content">
    <header class="admin-requests-heading">
        <div>
            <span class="admin-eyebrow">RESERVATION MANAGEMENT</span>
            <h1>Booking <em>requests</em></h1>
            <p>Review customer reservations and accept or reject pending requests.</p>
        </div>
        <div class="admin-pending-total" aria-label="{{ $pendingCount }} bookings awaiting review">
            <strong>{{ $pendingCount }}</strong>
            <span>awaiting review</span>
        </div>
    </header>

    @if (session('status'))
        <p class="admin-request-flash is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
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
        <aside class="booking-mgmt-sidebar" aria-label="Booking Management categories" data-booking-accordion>
            <button
                type="button"
                class="booking-mgmt-mobile-toggle"
                aria-expanded="false"
                aria-controls="booking-mgmt-menu"
                data-booking-mobile-toggle
            >
                <span class="booking-mgmt-mobile-title">
                    <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="14" y1="12" y2="12"/><line x1="4" x2="10" y1="18" y2="18"/></svg>
                    <span>Booking Navigation</span>
                </span>
                <span class="booking-mgmt-mobile-current">
                    <span>{{ $activeFilterLabel }}</span>
                    <svg class="lucide-icon booking-mobile-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </span>
            </button>

            <div class="booking-mgmt-panel" id="booking-mgmt-menu" data-booking-mobile-panel>
                <div class="booking-mgmt-head">
                    <span class="booking-mgmt-eyebrow">Booking Management</span>
                </div>

                <nav class="booking-mgmt-nav" aria-label="Filter bookings by category and status">
                    <a
                        href="{{ route('admin.bookings.index') }}"
                        class="booking-acc-all {{ $category === null && $status === null ? 'is-active' : '' }}"
                        @if ($category === null && $status === null) aria-current="page" @endif
                    >
                        <span class="booking-acc-label">
                            <svg class="lucide-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg>
                            <span>All Bookings</span>
                        </span>
                        @if ($counts['all'] > 0)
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
                                aria-controls="booking-sub-{{ $catKey }}"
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

                            <div class="booking-acc-panel" id="booking-sub-{{ $catKey }}" data-acc-panel>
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
                                                ? route('admin.bookings.index', ['category' => $catKey])
                                                : route('admin.bookings.index', ['category' => $catKey, 'status' => $subMeta['param']]);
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
                    <a class="booking-clear-filter-link" href="{{ route('admin.bookings.index') }}">Show All Bookings</a>
                </div>
            @endif

    @forelse ($bookings as $booking)
        @php
            $hasPaymentProof = $booking->payment_status === 'pending_verification'
                && \is_string($booking->payment_reference)
                && trim($booking->payment_reference) !== ''
                && \is_string($booking->payment_proof_path)
                && $booking->payment_proof_path !== '';
            $bookingFullyPaid = $hasPaymentProof || (float) $booking->amount_paid >= (float) $booking->total_price;
            [$schedStart, $schedEnd] = \App\Support\BookingMonitoring::resolveSchedule($booking);
            $tz = \App\Support\BookingMonitoring::DISPLAY_TIMEZONE;
            $durationLabel = $booking->duration_label ?? \App\Support\StayDurationCalculator::formatDurationLabel($booking);
            $pendingExt = $booking->pending_extension ?? null;
        @endphp
        <article class="admin-booking-card">
            <header class="admin-booking-card-header">
                <div>
                    <span class="admin-booking-kind">{{ $booking->category_label }} request · {{ $durationLabel }} · BK-{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                    <h2>{{ $booking->item_name }}</h2>
                    <a class="admin-booking-customer" href="{{ route('admin.customers.show', ['customer' => $booking->user_id]) }}">
                        <span class="admin-booking-customer-avatar" aria-hidden="true">
                            @if (! empty($booking->customer_photo))
                                <img src="{{ asset('storage/'.$booking->customer_photo) }}" alt="">
                            @else
                                {{ strtoupper(substr(trim((string) $booking->customer_name), 0, 1)) ?: 'G' }}
                            @endif
                        </span>
                        <span>Requested by {{ $booking->customer_name }}</span>
                    </a>
                    @if ($booking->payment_reference)
                        <p>Payment reference: {{ $booking->payment_reference }}</p>
                    @endif
                    @if ($booking->payment_proof_path)
                        <a class="admin-secondary-link" href="{{ route('admin.bookings.payment-proof', ['booking' => $booking->id]) }}" target="_blank" rel="noopener">View payment screenshot</a>
                    @endif
                    @if ($booking->cancellation_status === 'pending')
                        <p class="admin-booking-review-warning">Cancellation/refund request awaiting review</p>
                    @endif
                </div>
                <span class="admin-booking-status is-{{ $booking->status }}">
                    @if ($booking->status === 'approved' && ! empty($booking->scheduled_start_at) && empty($booking->checked_in_at))
                        Approved · Awaiting Check-In
                    @else
                        {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                    @endif
                </span>
            </header>

            @if ($booking->category_key === 'events' && $booking->event_type)
                <div class="admin-booking-event">
                    <span>EVENT</span>
                    <strong>{{ $booking->event_type }}</strong>
                </div>
            @endif
            <div class="admin-booking-facts">
                <div><small>CHECK-IN</small><strong>{{ $schedStart ? $schedStart->format('M j, Y g:i A') : '—' }}</strong></div>
                <div><small>EXPECTED CHECKOUT</small><strong>{{ $schedEnd ? $schedEnd->format('M j, Y g:i A') : '—' }}</strong></div>
                <div><small>DURATION</small><strong>{{ $durationLabel }}</strong></div>
                <div><small>GUESTS</small><strong>{{ $booking->guests }}</strong></div>
            </div>

            @if ($pendingExt)
                @php
                    $extEndLabel = \Illuminate\Support\Carbon::parse($pendingExt->requested_end_at, 'UTC')->setTimezone($tz)->format('M j, Y g:i A');
                @endphp
                <div class="admin-extension-alert">
                    <div>
                        <strong>Extension Request: +{{ $pendingExt->duration_value }} {{ $pendingExt->duration_type === 'hourly' ? 'hr(s)' : 'day(s)' }}</strong>
                        <p>New expected checkout: {{ $extEndLabel }} · +₱{{ number_format((float) $pendingExt->additional_price, 2) }}@if ($pendingExt->reason) · "{{ $pendingExt->reason }}"@endif</p>
                    </div>
                    <div class="admin-booking-actions">
                        <form method="POST" action="{{ route('admin.extensions.review', ['extension' => $pendingExt->id]) }}">
                            @csrf
                            <input type="hidden" name="status" value="approved">
                            <button class="admin-booking-approve" type="submit">Approve Extension</button>
                        </form>
                        <form method="POST" action="{{ route('admin.extensions.review', ['extension' => $pendingExt->id]) }}">
                            @csrf
                            <input type="hidden" name="status" value="rejected">
                            <button class="admin-booking-reject" type="submit">Reject</button>
                        </form>
                    </div>
                </div>
            @endif

            <footer class="admin-booking-card-footer">
                <div class="admin-booking-total">
                    <span>Total</span>
                    <strong>₱{{ number_format((float) $booking->total_price, 2) }}</strong>
                    <span>Payment</span>
                    <strong>{{ ucfirst(str_replace('_', ' ', $booking->payment_status)) }}</strong>
                </div>

                @if ($booking->status === 'pending' && $booking->cancellation_status === 'pending')
                    <span class="admin-booking-reviewed">Resolve the cancellation/refund request first</span>
                @elseif ($booking->status === 'pending')
                    <div class="admin-booking-actions">
                        <form method="POST" action="{{ route('admin.bookings.status', array_filter(['booking' => $booking->id, 'category' => $category, 'status' => $status], static fn ($v) => $v !== null)) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="approved">
                            <button
                                class="admin-booking-approve"
                                type="submit"
                                @disabled(!$bookingFullyPaid)
                                @if (!$bookingFullyPaid) aria-describedby="booking-payment-note-{{ $booking->id }}" @endif
                            >Approve</button>
                        </form>
                        @if (!$bookingFullyPaid)
                            <span id="booking-payment-note-{{ $booking->id }}" class="admin-booking-reviewed">Full payment required before approval</span>
                        @endif
                        <form method="POST" action="{{ route('admin.bookings.status', array_filter(['booking' => $booking->id, 'category' => $category, 'status' => $status], static fn ($v) => $v !== null)) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <button class="admin-booking-reject" type="submit">Reject</button>
                        </form>
                    </div>
                @elseif (in_array($booking->status, ['approved', 'expired'], true) && $booking->checked_out_at === null)
                    <div class="admin-booking-actions">
                        @if ($booking->status === 'approved' && empty($booking->checked_in_at))
                            <form method="POST" action="{{ route('admin.bookings.check-in', ['booking' => $booking->id]) }}">
                                @csrf
                                <button class="admin-booking-approve" type="submit">Confirm Arrival (Check In)</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.bookings.check-out', ['booking' => $booking->id]) }}">
                            @csrf
                            <button class="booking-checkout-btn" type="submit">Confirm Check Out</button>
                        </form>
                    </div>
                @elseif ($booking->status === 'checked_out' && $booking->checked_out_at)
                    <span class="admin-booking-reviewed">Checked out {{ \Illuminate\Support\Carbon::parse($booking->checked_out_at, 'UTC')->setTimezone($tz)->format('M j, Y g:i A') }}</span>
                @else
                    <span class="admin-booking-reviewed">This request has been reviewed</span>
                @endif
            </footer>
        </article>
    @empty
        <section class="admin-bookings-empty">
            <h2>No booking requests{{ $category !== null || $status !== null ? ' matching this filter' : '' }}</h2>
            <p>New customer reservations matching the selected category and status will appear here.</p>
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
