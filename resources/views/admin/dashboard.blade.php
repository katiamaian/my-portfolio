@extends('layouts.public')

@section('title', 'Admin Dashboard')
@section('body_class', 'admin-dashboard-page')

@section('content')
<main
    class="admin-content admin-dashboard-content"
    aria-label="Admin dashboard"
    data-admin-analytics-root
    data-analytics-url="{{ route('admin.dashboard.analytics') }}"
    data-bookings-url="{{ route('admin.bookings.index') }}"
    data-refunds-url="{{ route('admin.refunds.index') }}"
    data-inbox-url="{{ route('admin.messages.index') }}"
>
    <header class="admin-requests-heading admin-dashboard-header">
        <div>
            <span class="admin-eyebrow">OVERVIEW</span>
            <h1>Admin <em>dashboard</em></h1>
            <p>Track revenue, pending approvals, live stays, availability, and guest messages in order.</p>
        </div>
        <nav class="admin-dashboard-jumps" aria-label="Dashboard sections">
            <a href="#dashboard-analytics">Analytics</a>
            <a href="#dashboard-queues">Queues &amp; Snapshot</a>
            <a href="#live-booking-monitoring">Live Monitor</a>
            <a href="#booking-availability-calendar">Availability</a>
            <a href="#dashboard-activity">Check-outs &amp; Inbox</a>
        </nav>
    </header>

    {{-- 00. Period Filter & KPIs --}}
    <section id="dashboard-overview" class="admin-calendar-bar" aria-label="Dashboard calendar date filter" data-calendar-filter>
        <div class="admin-calendar-bar-top">
            <div class="admin-calendar-periods" role="tablist" aria-label="Analytics time period">
                @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $periodKey => $periodLabel)
                    <button
                        type="button"
                        role="tab"
                        class="admin-period-tab {{ $filter['period'] === $periodKey ? 'is-active' : '' }}"
                        aria-selected="{{ $filter['period'] === $periodKey ? 'true' : 'false' }}"
                        data-period-btn="{{ $periodKey }}"
                    >{{ $periodLabel }}</button>
                @endforeach
            </div>

            <div class="admin-calendar-nav">
                <button type="button" class="admin-cal-nav-btn" data-cal-nav="prev" aria-label="Previous period">&larr; Prev</button>

                <label class="admin-cal-picker-wrap" for="admin-cal-date-input" @if ($filter['period'] === 'month') hidden @endif data-date-wrap>
                    <span class="visually-hidden">Select date</span>
                    <input
                        id="admin-cal-date-input"
                        type="date"
                        class="admin-cal-input"
                        value="{{ $filter['date'] }}"
                        data-cal-date-input
                    >
                </label>

                <label class="admin-cal-picker-wrap" for="admin-cal-month-input" @if ($filter['period'] !== 'month') hidden @endif data-month-wrap>
                    <span class="visually-hidden">Select month</span>
                    <input
                        id="admin-cal-month-input"
                        type="month"
                        class="admin-cal-input"
                        value="{{ $filter['month'] }}"
                        data-cal-month-input
                    >
                </label>

                <button type="button" class="admin-cal-nav-btn" data-cal-nav="next" aria-label="Next period">Next &rarr;</button>
                <button type="button" class="admin-cal-today-btn" data-cal-today="{{ $filter['today'] }}">Today</button>
            </div>
        </div>

        <div class="admin-calendar-status">
            <strong class="admin-calendar-range" data-cal-range-label>{{ $filter['label'] }}</strong>
            <span class="admin-calendar-feedback" data-cal-feedback>{{ $filter['timezone'] }} &middot; Synced</span>
        </div>
    </section>

    <section class="admin-kpi-grid" aria-label="Key resort metrics">
        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.sales.index') }}">
            <span class="admin-kpi-label">Total revenue (net)</span>
            <strong class="admin-kpi-value" data-kpi="net_revenue">₱{{ number_format($kpis['net_revenue'], 2) }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="revenue">Gross ₱{{ number_format($kpis['gross_revenue'], 2) }} &middot; Refunded ₱{{ number_format($kpis['approved_refunds'], 2) }}</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.bookings.index') }}">
            <span class="admin-kpi-label">Total transactions</span>
            <strong class="admin-kpi-value" data-kpi="total_transactions">{{ number_format($kpis['total_transactions']) }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="transactions">Bookings created in selected period</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.bookings.index') }}">
            <span class="admin-kpi-label">Completed transactions</span>
            <strong class="admin-kpi-value" data-kpi="completed_transactions">{{ number_format($kpis['completed_transactions']) }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="completed">{{ number_format($kpis['approved_bookings']) }} approved &middot; {{ number_format($kpis['checked_out']) }} checked out</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['pending_bookings'] > 0 ? 'is-highlight' : '' }}" href="{{ route('admin.bookings.index') }}" data-kpi-card="pending_bookings">
            <span class="admin-kpi-label">Pending transactions</span>
            <strong class="admin-kpi-value" data-kpi="pending_bookings">{{ number_format($kpis['pending_bookings']) }}</strong>
            <small class="admin-kpi-meta">Awaiting booking approval</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.bookings.index') }}">
            <span class="admin-kpi-label">Cancelled transactions</span>
            <strong class="admin-kpi-value" data-kpi="cancelled_transactions">{{ number_format($kpis['cancelled_transactions']) }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="cancelled">{{ number_format($kpis['rejected_transactions']) }} rejected in period</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.customers.index') }}">
            <span class="admin-kpi-label">Total customers</span>
            <strong class="admin-kpi-value" data-kpi="customers_total">{{ number_format($kpis['customers_total']) }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="customers">+{{ number_format($kpis['customers']) }} joined in selected period</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['pending_refunds'] > 0 ? 'is-warning' : '' }}" href="{{ route('admin.refunds.index') }}" data-kpi-card="pending_refunds">
            <span class="admin-kpi-label">Pending refunds</span>
            <strong class="admin-kpi-value" data-kpi="pending_refunds">{{ number_format($kpis['pending_refunds']) }}</strong>
            <small class="admin-kpi-meta">Refund requests in period</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['unread_messages'] > 0 ? 'is-highlight' : '' }}" href="{{ route('admin.messages.index') }}" data-kpi-card="unread_messages">
            <span class="admin-kpi-label">Unread messages</span>
            <strong class="admin-kpi-value" data-kpi="unread_messages">{{ number_format($kpis['unread_messages']) }}</strong>
            <small class="admin-kpi-meta">From customer inbox in period</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.inventory.index', ['category' => 'rooms']) }}">
            <span class="admin-kpi-label">Available inventory</span>
            <strong class="admin-kpi-value" data-kpi="inventory">{{ $kpis['available_units'] }} / {{ $kpis['total_units'] }}</strong>
            <small class="admin-kpi-meta" data-kpi-meta="inventory">{{ $kpis['maintenance_units'] }} in maintenance</small>
        </a>
    </section>

    {{-- 01. Revenue & Booking Analytics --}}
    <div id="dashboard-analytics" class="admin-dashboard-section-label">
        <span>01 &middot; Analytics &amp; Revenue</span>
        <i aria-hidden="true"></i>
    </div>

    <section class="admin-dashboard-card admin-panel admin-dynamic-chart-panel" aria-label="Selected period breakdown chart">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow" data-dynamic-eyebrow>
                    {{ $filter['period'] === 'day' ? 'HOURLY BREAKDOWN' : ($filter['period'] === 'week' ? 'MONDAY – SUNDAY BREAKDOWN' : 'DAILY MONTH BREAKDOWN') }}
                </span>
                <h2 data-dynamic-title>
                    {{ $filter['period'] === 'day' ? 'Hourly activity' : ($filter['period'] === 'week' ? 'Daily activity (Mon–Sun)' : 'Daily activity') }} &middot; {{ $filter['label'] }}
                </h2>
            </div>
            <span class="admin-panel-pill" data-dynamic-pill>Period net: ₱{{ number_format($kpis['net_revenue'], 2) }}</span>
        </div>

        <div
            class="admin-bar-chart is-dynamic is-{{ $filter['period'] }}"
            data-dynamic-chart
            role="img"
            aria-label="Revenue and booking breakdown for selected period"
        >
            @foreach ($dynamicSeries as $slot)
                <div class="admin-bar-col {{ $slot['revenue'] > 0 ? 'is-nonzero' : 'is-zero' }}" style="--bar-index: {{ $loop->index }};" title="{{ $slot['full_label'] }}: ₱{{ number_format($slot['revenue'], 2) }} ({{ $slot['bookings'] }} bookings)">
                    <span class="admin-bar-amount">{{ $slot['revenue'] >= 1000 ? '₱'.number_format($slot['revenue'] / 1000, 1).'k' : ($slot['revenue'] > 0 ? '₱'.number_format($slot['revenue'], 0) : ($filter['period'] === 'month' || $filter['period'] === 'day' ? '' : '₱0')) }}</span>
                    <div class="admin-bar-track">
                        <div class="admin-bar-fill" style="height: {{ $slot['revenue_pct'] }}%"></div>
                    </div>
                    <strong class="admin-bar-label">{{ $slot['short_label'] ?? $slot['label'] }}</strong>
                    <small class="admin-bar-count">{{ $filter['period'] === 'week' ? $slot['bookings'].' '.\Illuminate\Support\Str::plural('bk', $slot['bookings']) : ($slot['bookings'] > 0 ? $slot['bookings'].'b' : '') }}</small>
                </div>
            @endforeach
        </div>
    </section>

    <section class="admin-dashboard-grid" aria-label="Weekly and monthly revenue analytics">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">6-WEEK TREND</span>
                    <h2>Weekly revenue</h2>
                </div>
                <span class="admin-panel-pill" data-weekly-pill>Selected week: ₱{{ number_format($kpis['this_week_revenue'], 2) }}</span>
            </div>

            <div class="admin-bar-chart" data-weekly-chart role="img" aria-label="Weekly paid revenue over 6 weeks">
                @foreach ($weeklySeries as $week)
                    <div class="admin-bar-col {{ $week['revenue'] > 0 ? 'is-nonzero' : 'is-zero' }}" style="--bar-index: {{ $loop->index }};" title="{{ $week['full_label'] }}: ₱{{ number_format($week['revenue'], 2) }} ({{ $week['bookings'] }} bookings)">
                        <span class="admin-bar-amount">₱{{ $week['revenue'] >= 1000 ? number_format($week['revenue'] / 1000, 1).'k' : number_format($week['revenue'], 0) }}</span>
                        <div class="admin-bar-track">
                            <div class="admin-bar-fill" style="height: {{ $week['revenue_pct'] }}%"></div>
                        </div>
                        <strong class="admin-bar-label">{{ $week['label'] }}</strong>
                        <small class="admin-bar-count">{{ $week['bookings'] }} {{ \Illuminate\Support\Str::plural('bk', $week['bookings']) }}</small>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">6-MONTH TREND</span>
                    <h2>Monthly revenue</h2>
                </div>
                <span class="admin-panel-pill" data-monthly-pill>Selected month: ₱{{ number_format($kpis['this_month_revenue'], 2) }}</span>
            </div>

            <div class="admin-bar-chart" data-monthly-chart role="img" aria-label="Monthly paid revenue over 6 months">
                @foreach ($monthlySeries as $month)
                    <div class="admin-bar-col {{ $month['revenue'] > 0 ? 'is-nonzero' : 'is-zero' }}" style="--bar-index: {{ $loop->index }};" title="{{ $month['full_label'] }}: ₱{{ number_format($month['revenue'], 2) }} ({{ $month['bookings'] }} bookings)">
                        <span class="admin-bar-amount">₱{{ $month['revenue'] >= 1000 ? number_format($month['revenue'] / 1000, 1).'k' : number_format($month['revenue'], 0) }}</span>
                        <div class="admin-bar-track">
                            <div class="admin-bar-fill" style="height: {{ $month['revenue_pct'] }}%"></div>
                        </div>
                        <strong class="admin-bar-label">{{ $month['label'] }}</strong>
                        <small class="admin-bar-count">{{ $month['bookings'] }} {{ \Illuminate\Support\Str::plural('bk', $month['bookings']) }}</small>
                    </div>
                @endforeach
            </div>
        </article>
    </section>

    <section class="admin-dashboard-card admin-panel admin-category-panel" aria-label="Bookings breakdown by category">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">BY CATEGORY</span>
                <h2>Bookings breakdown</h2>
            </div>
            <a class="admin-panel-link" href="{{ route('admin.bookings.index') }}">View all</a>
        </div>

        <div class="admin-category-list is-horizontal" data-category-breakdown>
            @foreach ($categoryBreakdown as $row)
                <div class="admin-category-row" style="--bar-index: {{ $loop->index }};">
                    <div class="admin-category-meta">
                        <strong>{{ $row['label'] }}</strong>
                        <span>{{ $row['count'] }} {{ \Illuminate\Support\Str::plural('booking', $row['count']) }} ({{ $row['share'] }}%) &middot; ₱{{ number_format($row['approved_total'], 2) }} approved</span>
                    </div>
                    <div class="admin-progress-track">
                        <div class="admin-progress-fill" style="width: {{ $row['share'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 02. Action Queues, Schedule & Period Snapshot --}}
    <div id="dashboard-queues" class="admin-dashboard-section-label">
        <span>02 &middot; Action Queues &amp; Schedule</span>
        <i aria-hidden="true"></i>
    </div>

    <section class="admin-dashboard-grid" aria-label="Pending reviews and scheduled stays">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">NEEDS ATTENTION</span>
                    <h2>Pending approvals &amp; refunds</h2>
                </div>
                <a class="admin-panel-link" href="{{ route('admin.refunds.index') }}">Refund queue</a>
            </div>

            <div data-pending-container>
                @if ($pendingBookings->isEmpty() && $pendingRefunds->isEmpty())
                    <p class="admin-panel-empty">No pending booking or refund requests in this period.</p>
                @else
                    <ul class="admin-activity-list">
                        @foreach ($pendingBookings as $booking)
                            <li class="admin-activity-item">
                                <div>
                                    <span class="admin-queue-tag">Booking</span>
                                    <strong>{{ $booking->item_name ?? 'Resort item' }}</strong>
                                    <p>
                                        {{ $booking->customer_name ?? 'Guest' }} &middot; ₱{{ number_format((float) $booking->total_price, 2) }}
                                        @if ($booking->payment_proof_path)
                                            &middot; <a class="admin-inline-link" href="{{ route('admin.bookings.payment-proof', ['booking' => $booking->id]) }}" target="_blank" rel="noopener">Proof</a>
                                        @endif
                                    </p>
                                </div>
                                <a class="admin-inline-cta" href="{{ route('admin.bookings.index') }}">Review</a>
                            </li>
                        @endforeach

                        @foreach ($pendingRefunds as $refund)
                            <li class="admin-activity-item">
                                <div>
                                    <span class="admin-queue-tag is-refund">Refund</span>
                                    <strong>{{ $refund->item_name ?? 'Booking refund' }}</strong>
                                    <p>{{ $refund->customer_name ?? 'Guest' }} &middot; Requested ₱{{ number_format((float) $refund->requested_amount, 2) }}</p>
                                </div>
                                <a class="admin-inline-cta" href="{{ route('admin.refunds.index') }}">Review</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </article>

        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">OPERATIONS</span>
                    <h2>Scheduled stays &amp; events</h2>
                </div>
                <a class="admin-panel-link" href="{{ route('admin.bookings.index') }}">All bookings</a>
            </div>

            <div data-schedule-container>
                @if ($upcomingBookings->isEmpty())
                    <p class="admin-panel-empty">No approved check-ins or events scheduled in this period.</p>
                @else
                    <ul class="admin-activity-list">
                        @foreach ($upcomingBookings as $booking)
                            <li class="admin-activity-item">
                                <div>
                                    <strong>{{ $booking->item_name ?? 'Resort booking' }}</strong>
                                    <p>{{ $booking->customer_name ?? 'Guest' }} &middot; {{ $booking->guests }} {{ \Illuminate\Support\Str::plural('guest', $booking->guests) }}</p>
                                </div>
                                <div class="admin-activity-meta">
                                    @if ($booking->event_hall_id)
                                        <span class="admin-badge">{{ \Illuminate\Support\Carbon::parse($booking->event_date)->format('M j, Y') }}</span>
                                        <small>{{ substr((string) $booking->start_time, 0, 5) }}–{{ substr((string) $booking->end_time, 0, 5) }}</small>
                                    @else
                                        <span class="admin-badge">{{ \Illuminate\Support\Carbon::parse($booking->check_in)->format('M j') }} – {{ \Illuminate\Support\Carbon::parse($booking->check_out)->format('M j, Y') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </article>
    </section>

    <section class="admin-dashboard-grid" aria-label="Period snapshot and top booked inventory">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">PERIOD SNAPSHOT</span>
                    <h2>Resort activity &amp; payments</h2>
                </div>
                <span class="admin-panel-pill" data-snapshot-pill>{{ $filter['label'] }}</span>
            </div>

            <div class="admin-snapshot-grid">
                <div class="admin-snapshot-stat">
                    <span>Check-ins</span>
                    <strong data-snap="check_ins">{{ $todaySnapshot['check_ins'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Check-outs</span>
                    <strong data-snap="check_outs">{{ $todaySnapshot['check_outs'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Events</span>
                    <strong data-snap="events">{{ $todaySnapshot['events'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Proofs to verify</span>
                    <strong data-snap="pending_verification">{{ $paymentCounts['pending_verification'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Paid bookings</span>
                    <strong data-snap="paid">{{ $paymentCounts['paid'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Refunded / partial</span>
                    <strong data-snap="refunded">{{ $paymentCounts['refunded'] }}</strong>
                </div>
            </div>

            <div class="admin-video-status-bar">
                <div>
                    <span class="admin-panel-eyebrow">LANDING PROMO VIDEO</span>
                    <strong>{{ $promoVideo ? $promoVideo->title : 'No promo video set' }}</strong>
                </div>
                <a class="admin-inline-cta" href="{{ route('admin.video.edit') }}">{{ $promoVideo ? 'Manage video' : 'Add video' }}</a>
            </div>
        </article>

        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">POPULAR INVENTORY</span>
                    <h2>Most booked units</h2>
                </div>
                <a class="admin-panel-link" href="{{ route('admin.inventory.index', ['category' => 'rooms']) }}">Catalog</a>
            </div>

            <div data-top-listings-container>
                @if ($topListings->isEmpty())
                    <p class="admin-panel-empty">No bookings recorded in this period.</p>
                @else
                    <ul class="admin-activity-list">
                        @foreach ($topListings as $listing)
                            <li class="admin-activity-item">
                                <div>
                                    <span class="admin-queue-tag">{{ $listing->category_label }}</span>
                                    <strong>{{ $listing->item_name ?? 'Resort unit' }}</strong>
                                    <p>₱{{ number_format((float) $listing->approved_revenue, 2) }} approved revenue</p>
                                </div>
                                <span class="admin-badge">{{ $listing->booking_count }} {{ \Illuminate\Support\Str::plural('booking', $listing->booking_count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </article>
    </section>

    {{-- 03. Live Monitoring & Real-Time Calendar --}}
    <div id="dashboard-operations" class="admin-dashboard-section-label">
        <span>03 &middot; Live Monitoring &amp; Calendar</span>
        <i aria-hidden="true"></i>
    </div>

    <section
        id="live-booking-monitoring"
        class="admin-dashboard-card admin-panel monitoring-section"
        aria-label="Real-Time Customer Booking Monitoring"
        data-monitoring-root
        data-monitoring-role="admin"
        data-monitoring-feed-url="{{ route('admin.monitoring.feed') }}"
        data-csrf-token="{{ csrf_token() }}"
    >
        <div class="admin-panel-header monitoring-section-head">
            <div>
                <span class="admin-panel-eyebrow">LIVE STAY &amp; EVENT MONITOR</span>
                <h2>Active customer monitoring</h2>
            </div>
            <div class="monitoring-summary-pills" aria-label="Live monitoring status counts">
                <span class="monitoring-pill is-ongoing"><i aria-hidden="true"></i> Ongoing: <strong data-monitoring-count="ongoing">{{ $monitoring['summary']['ongoing'] }}</strong></span>
                <span class="monitoring-pill is-almost_finished"><i aria-hidden="true"></i> Almost Finished: <strong data-monitoring-count="almost_finished">{{ $monitoring['summary']['almost_finished'] }}</strong></span>
                <span class="monitoring-pill is-expired"><i aria-hidden="true"></i> Time Expired: <strong data-monitoring-count="expired">{{ $monitoring['summary']['expired'] }}</strong></span>
            </div>
        </div>

        <div class="monitoring-alerts" data-monitoring-alerts @if (empty($monitoring['alerts'])) hidden @endif></div>

        <div class="monitoring-arrivals-strip" data-monitoring-arrivals @if (empty($monitoring['awaiting_checkin'])) hidden @endif></div>

        <div class="monitoring-grid" data-monitoring-grid>
            @if (empty($monitoring['items']))
                <div class="monitoring-empty-state">
                    <strong>No active approved bookings right now</strong>
                    <p>Approved bookings automatically appear here when their scheduled check-in or event start time arrives.</p>
                </div>
            @endif
        </div>

        <script type="application/json" data-monitoring-initial>@json($monitoring)</script>
    </section>

    <section
        id="booking-availability-calendar"
        class="admin-dashboard-card admin-panel avail-cal-section"
        aria-label="Real-Time Booking Availability Calendar"
        data-avail-cal-root
        data-cal-url="{{ route('admin.calendar.availability') }}"
        data-csrf-token="{{ csrf_token() }}"
    >
        <div class="admin-panel-header avail-cal-header">
            <div>
                <span class="admin-panel-eyebrow">REAL-TIME AVAILABILITY</span>
                <h2>Booking availability calendar</h2>
            </div>
            <div class="avail-cal-views" role="tablist" aria-label="Calendar view mode">
                @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $viewKey => $viewLabel)
                    <button
                        type="button"
                        role="tab"
                        class="avail-view-tab {{ $calendar['view'] === $viewKey ? 'is-active' : '' }}"
                        aria-selected="{{ $calendar['view'] === $viewKey ? 'true' : 'false' }}"
                        data-avail-view="{{ $viewKey }}"
                    >{{ $viewLabel }}</button>
                @endforeach
            </div>
        </div>

        <div class="avail-summary-grid" aria-label="Calendar availability summary">
            <div class="avail-summary-card">
                <span>Total Bookings</span>
                <strong data-cal-sum="total_bookings">{{ $calendar['summary']['total_bookings'] }}</strong>
            </div>
            <div class="avail-summary-card is-available">
                <span>Available Facilities</span>
                <strong data-cal-sum="available_facilities">{{ $calendar['summary']['available_facilities'] }}</strong>
            </div>
            <div class="avail-summary-card is-reserved">
                <span>Reserved Facilities</span>
                <strong data-cal-sum="reserved_facilities">{{ $calendar['summary']['reserved_facilities'] }}</strong>
            </div>
            <div class="avail-summary-card is-pending">
                <span>Pending Reservations</span>
                <strong data-cal-sum="pending_reservations">{{ $calendar['summary']['pending_reservations'] }}</strong>
            </div>
            <div class="avail-summary-card is-occupied">
                <span>Currently Occupied</span>
                <strong data-cal-sum="occupied_facilities">{{ $calendar['summary']['occupied_facilities'] }}</strong>
            </div>
        </div>

        <div class="avail-toolbar">
            <div class="avail-categories" role="tablist" aria-label="Filter calendar by category">
                @foreach ([
                    'all' => 'All Bookings',
                    'rooms' => 'Room Bookings',
                    'cottages' => 'Cottage Bookings',
                    'events' => 'Event Bookings',
                ] as $catKey => $catLabel)
                    <button
                        type="button"
                        role="tab"
                        class="avail-cat-tab {{ $calendar['filters']['category'] === $catKey ? 'is-active' : '' }}"
                        aria-selected="{{ $calendar['filters']['category'] === $catKey ? 'true' : 'false' }}"
                        data-avail-cat="{{ $catKey }}"
                    >{{ $catLabel }}</button>
                @endforeach
            </div>

            <div class="avail-nav-controls">
                <button type="button" class="avail-nav-btn" data-avail-nav="prev" aria-label="Previous calendar period">&larr; Prev</button>
                <input
                    type="date"
                    class="avail-filter-input avail-date-picker"
                    value="{{ $calendar['date'] }}"
                    aria-label="Filter calendar by specific date"
                    data-avail-date-input
                >
                <button type="button" class="avail-nav-btn" data-avail-nav="next" aria-label="Next calendar period">Next &rarr;</button>
                <button type="button" class="avail-nav-btn" data-avail-today="{{ $calendar['today'] }}">Today</button>
            </div>
        </div>

        <div class="avail-filters-row">
            <div class="avail-search-wrap">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input
                    type="search"
                    class="avail-filter-input"
                    value="{{ $calendar['filters']['q'] }}"
                    placeholder="Search customer name or booking ref (BK-...)..."
                    aria-label="Search bookings by customer name or reference"
                    data-avail-search
                >
            </div>

            <select class="avail-filter-input" aria-label="Filter by booking status" data-avail-status-select>
                <option value="all" @selected($calendar['filters']['status'] === 'all')>All Statuses</option>
                <option value="approved" @selected($calendar['filters']['status'] === 'approved')>Confirmed / Approved</option>
                <option value="pending" @selected($calendar['filters']['status'] === 'pending')>Pending Approval</option>
                <option value="occupied" @selected($calendar['filters']['status'] === 'occupied')>Currently Occupied</option>
                <option value="checked_out" @selected($calendar['filters']['status'] === 'checked_out')>Completed / Checked Out</option>
                <option value="cancelled" @selected($calendar['filters']['status'] === 'cancelled')>Cancelled</option>
            </select>

            <select class="avail-filter-input" aria-label="Filter by facility" data-avail-facility-select>
                <option value="all">All Facilities</option>
                @foreach ($calendar['facilities'] as $fac)
                    <option value="{{ $fac['key'] }}" @selected($calendar['filters']['facility'] === $fac['key'])>
                        {{ $fac['category_label'] }}: {{ $fac['name'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="avail-status-bar">
            <strong class="avail-range-label" data-avail-range-label>{{ $calendar['range_label'] }}</strong>
            <div class="avail-legend" aria-label="Booking status color legend">
                <span class="avail-legend-item is-approved"><i aria-hidden="true"></i> Confirmed</span>
                <span class="avail-legend-item is-pending"><i aria-hidden="true"></i> Pending</span>
                <span class="avail-legend-item is-occupied"><i aria-hidden="true"></i> Occupied</span>
                <span class="avail-legend-item is-cancelled"><i aria-hidden="true"></i> Cancelled</span>
                <span class="avail-legend-item is-checked_out"><i aria-hidden="true"></i> Checked Out</span>
            </div>
        </div>

        <div class="avail-calendar-surface" data-avail-canvas></div>

        <section class="avail-facilities-panel" aria-label="Real-time facility availability">
            <div class="avail-facilities-head">
                <strong>Facility availability &amp; slots</strong>
                <small data-avail-facility-date>For {{ \Illuminate\Support\Carbon::parse($calendar['date'])->format('M j, Y') }}</small>
            </div>
            <div class="avail-facilities-grid" data-avail-facilities-grid></div>
        </section>

        <script type="application/json" data-avail-cal-initial>@json($calendar)</script>
    </section>

    {{-- 04. Check-outs, Customer Inbox & Inventory Health --}}
    <div id="dashboard-activity" class="admin-dashboard-section-label">
        <span>04 &middot; Check-outs, Inbox &amp; Maintenance</span>
        <i aria-hidden="true"></i>
    </div>

    <section class="admin-dashboard-card admin-panel admin-category-panel" aria-label="Guest check-outs">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">GUEST CHECK-OUTS</span>
                <h2>Who checked out</h2>
            </div>
            <a class="admin-panel-link" href="{{ route('admin.bookings.index', ['status' => 'checked_out']) }}">View all check-outs</a>
        </div>

        <div data-checkouts-container>
            @if ($recentCheckOuts->isEmpty())
                <p class="admin-panel-empty">No guests checked out in this period.</p>
            @else
                <ul class="admin-activity-list is-two-column">
                    @foreach ($recentCheckOuts as $checkOut)
                        <li class="admin-activity-item">
                            <div>
                                <span class="admin-queue-tag">{{ $checkOut->category_label }}</span>
                                <strong>{{ $checkOut->customer_name }}</strong>
                                <p>{{ $checkOut->item_name ?? 'Resort booking' }} &middot; {{ $checkOut->customer_email }}</p>
                            </div>
                            <div class="admin-activity-meta">
                                <span class="admin-badge">Checked out</span>
                                <small>{{ $checkOut->checked_out_at ? \Illuminate\Support\Carbon::parse($checkOut->checked_out_at)->format('M j, g:i A') : '' }}</small>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="admin-dashboard-card admin-panel admin-category-panel" aria-label="Recent customer messages">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">CUSTOMER INBOX</span>
                <h2>Recent guest inquiries</h2>
            </div>
            <a class="admin-panel-link" href="{{ route('admin.messages.index') }}">Open inbox</a>
        </div>

        <div data-chats-container>
            @if ($recentChats->isEmpty())
                <p class="admin-panel-empty">No customer message activity in this period.</p>
            @else
                <ul class="admin-activity-list is-two-column">
                    @foreach ($recentChats as $thread)
                        <li class="admin-activity-item">
                            <div class="admin-chat-preview-copy">
                                <strong>
                                    {{ $thread->customer_name }}
                                    @if ((int) $thread->unread_count > 0)
                                        <span class="admin-unread-pill">{{ $thread->unread_count }} new</span>
                                    @endif
                                </strong>
                                <p>{{ \Illuminate\Support\Str::limit($thread->last_message ?? 'No messages yet', 72) }}</p>
                            </div>
                            <a class="admin-inline-cta" href="{{ route('admin.messages.show', ['customer' => $thread->customer_id]) }}">Reply</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($maintenanceItems->isNotEmpty())
        <section class="admin-dashboard-card admin-panel admin-maintenance-panel" aria-label="Inventory under maintenance">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">INVENTORY HEALTH</span>
                    <h2>Units currently under maintenance</h2>
                </div>
                <span class="admin-panel-pill">{{ $maintenanceItems->count() }} {{ \Illuminate\Support\Str::plural('unit', $maintenanceItems->count()) }}</span>
            </div>

            <div class="admin-maintenance-list">
                @foreach ($maintenanceItems as $unit)
                    <a class="admin-maintenance-chip" href="{{ route('admin.inventory.edit', ['category' => $unit->category, 'item' => $unit->id]) }}">
                        <span>{{ $unit->category_label }}</span>
                        <strong>{{ $unit->name }}</strong>
                        <small>Edit status &rarr;</small>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Interactive Modals --}}
    <div class="checkout-confirm-modal" id="monitoring-booking-modal" role="dialog" aria-modal="true" aria-labelledby="monitoring-modal-title" hidden>
        <div class="checkout-confirm-backdrop" data-monitoring-modal-close></div>
        <div class="checkout-confirm-dialog monitoring-detail-dialog">
            <div class="monitoring-modal-head">
                <div>
                    <span class="checkout-confirm-eyebrow" data-modal-field="reference">BK-00000</span>
                    <h2 id="monitoring-modal-title" data-modal-field="unit">Booking Details</h2>
                </div>
                <span class="monitoring-status-badge" data-modal-field="status">Ongoing</span>
            </div>
            <dl class="monitoring-detail-list">
                <div><dt>Customer</dt><dd data-modal-field="customer">-</dd></div>
                <div><dt>Contact</dt><dd data-modal-field="contact">-</dd></div>
                <div><dt>Unit &amp; Guests</dt><dd data-modal-field="unit_details">-</dd></div>
                <div><dt>Schedule</dt><dd data-modal-field="schedule">-</dd></div>
                <div><dt>Total Price</dt><dd data-modal-field="total">₱0.00</dd></div>
                <div><dt>Payment</dt><dd data-modal-field="payment">-</dd></div>
            </dl>
            <div class="monitoring-modal-actions">
                <a class="admin-form-cancel" href="#" target="_blank" rel="noopener" data-modal-proof-link hidden>Payment Proof</a>
                <a class="admin-form-cancel" href="#" data-modal-profile-link>View Profile</a>
                <a class="admin-form-cancel" href="#" data-modal-contact-link>Contact Customer</a>
                <button class="checkout-confirm-cancel" type="button" data-monitoring-modal-close>Close</button>
            </div>
        </div>
    </div>

    <div class="checkout-confirm-modal" id="cal-event-modal" role="dialog" aria-modal="true" aria-labelledby="cal-modal-title" hidden>
        <div class="checkout-confirm-backdrop" data-cal-modal-close></div>
        <div class="checkout-confirm-dialog avail-event-dialog">
            <div class="avail-modal-head">
                <div class="avail-modal-person">
                    <span class="monitoring-avatar" data-cal-modal-avatar>G</span>
                    <div>
                        <span class="checkout-confirm-eyebrow" data-cal-modal-field="reference">BK-00000</span>
                        <h2 id="cal-modal-title" data-cal-modal-field="customer_name">Customer</h2>
                        <small data-cal-modal-field="contact"></small>
                    </div>
                </div>
                <span class="avail-status-pill" data-cal-modal-status>Confirmed</span>
            </div>

            <div class="avail-modal-feedback" data-cal-modal-feedback hidden></div>

            <dl class="monitoring-detail-list">
                <div><dt>Category</dt><dd data-cal-modal-field="category_label">-</dd></div>
                <div><dt>Reserved Facility</dt><dd data-cal-modal-field="facility_name">-</dd></div>
                <div><dt>Stay Duration</dt><dd data-cal-modal-field="duration_label">-</dd></div>
                <div><dt>Booking Date</dt><dd data-cal-modal-field="booking_date">-</dd></div>
                <div><dt>Check-In / Start</dt><dd data-cal-modal-field="starts_at_label">-</dd></div>
                <div><dt>Expected Checkout</dt><dd data-cal-modal-field="ends_at_label">-</dd></div>
                <div><dt>Arrival Check-In</dt><dd data-cal-modal-field="checkin_state">-</dd></div>
                <div><dt>Guests</dt><dd data-cal-modal-field="guests">-</dd></div>
                <div><dt>Payment Status</dt><dd data-cal-modal-field="payment_status">-</dd></div>
                <div><dt>Total Price</dt><dd data-cal-modal-field="total_price">₱0.00</dd></div>
            </dl>

            <form class="avail-edit-form" data-cal-edit-form hidden>
                <div class="avail-edit-grid">
                    <div class="avail-edit-field avail-edit-wide">
                        <label for="cal-edit-facility">Facility</label>
                        <select id="cal-edit-facility" name="facility" required data-cal-edit-facility></select>
                    </div>
                    <div class="avail-edit-field" data-cal-edit-stay-wrap>
                        <label for="cal-edit-checkin">Check-in date</label>
                        <input id="cal-edit-checkin" type="date" name="check_in" data-cal-edit-checkin>
                    </div>
                    <div class="avail-edit-field" data-cal-edit-stay-wrap>
                        <label for="cal-edit-checkout">Check-out date</label>
                        <input id="cal-edit-checkout" type="date" name="check_out" data-cal-edit-checkout>
                    </div>
                    <div class="avail-edit-field" data-cal-edit-event-wrap hidden>
                        <label for="cal-edit-eventdate">Event date</label>
                        <input id="cal-edit-eventdate" type="date" name="event_date" data-cal-edit-eventdate>
                    </div>
                    <div class="avail-edit-field" data-cal-edit-event-wrap hidden>
                        <label for="cal-edit-starttime">Start time</label>
                        <input id="cal-edit-starttime" type="time" name="start_time" data-cal-edit-starttime>
                    </div>
                    <div class="avail-edit-field" data-cal-edit-event-wrap hidden>
                        <label for="cal-edit-endtime">End time</label>
                        <input id="cal-edit-endtime" type="time" name="end_time" data-cal-edit-endtime>
                    </div>
                    <div class="avail-edit-field">
                        <label for="cal-edit-guests">Guests</label>
                        <input id="cal-edit-guests" type="number" name="guests" min="1" max="10000" required data-cal-edit-guests>
                    </div>
                </div>
                <div class="avail-edit-actions">
                    <button type="button" class="admin-form-cancel" data-cal-edit-cancel>Back</button>
                    <button type="submit" class="avail-btn-approve" data-cal-edit-save>Save Reservation</button>
                </div>
            </form>

            <div class="avail-modal-actions" data-cal-modal-actions>
                <a class="admin-form-cancel" href="#" data-cal-action-view>View Booking Details</a>
                <button type="button" class="avail-btn-approve" data-cal-action-approve hidden>Approve Booking</button>
                <button type="button" class="avail-btn-approve" data-cal-action-checkin hidden>Confirm Arrival (Check In)</button>
                <button type="button" class="avail-btn-reject" data-cal-action-reject hidden>Reject Booking</button>
                <button type="button" class="admin-form-cancel" data-cal-action-edit hidden>Edit Reservation</button>
                <button type="button" class="avail-btn-reject" data-cal-action-cancel hidden>Cancel Booking</button>
                <button type="button" class="admin-form-cancel" data-cal-modal-close>Close</button>
            </div>
        </div>
    </div>
</main>
<script src="{{ asset('js/admin-dashboard-filter.js').'?v='.filemtime(public_path('js/admin-dashboard-filter.js')) }}" defer></script>
<script src="{{ asset('js/booking-monitoring.js').'?v='.filemtime(public_path('js/booking-monitoring.js')) }}" defer></script>
<script src="{{ asset('js/booking-availability-calendar.js').'?v='.filemtime(public_path('js/booking-availability-calendar.js')) }}" defer></script>
@endsection
