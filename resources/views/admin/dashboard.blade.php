@extends('layouts.public')

@section('title', 'Admin Dashboard')
@section('body_class', 'admin-dashboard-page')

@section('content')
<main class="admin-content admin-dashboard-content" aria-label="Admin dashboard">
    <header class="admin-requests-heading admin-dashboard-header">
        <div>
            <span class="admin-eyebrow">RESORT OVERVIEW</span>
            <h1>Admin <em>dashboard</em></h1>
            <p>Monitor bookings, verified revenue, upcoming arrivals, and customer requests at a glance.</p>
        </div>
        <div class="admin-dashboard-quick-actions">
            <a class="admin-dashboard-action is-primary" href="{{ route('admin.bookings.index') }}">Review Bookings</a>
            <a class="admin-dashboard-action" href="{{ route('admin.inventory.create', ['category' => 'rooms']) }}">+ Room</a>
            <a class="admin-dashboard-action" href="{{ route('admin.inventory.create', ['category' => 'cottages']) }}">+ Cottage</a>
            <a class="admin-dashboard-action" href="{{ route('admin.inventory.create', ['category' => 'events']) }}">+ Event Hall</a>
            <a class="admin-dashboard-action" href="{{ route('admin.sales.index') }}">Sales Report</a>
            <a class="admin-dashboard-action" href="{{ route('admin.video.edit') }}">Promo Video</a>
            <a class="admin-dashboard-action" href="{{ route('admin.messages.index') }}">Open Chat</a>
        </div>
    </header>

    <section class="admin-kpi-grid" aria-label="Key resort metrics">
        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['pending_bookings'] > 0 ? 'is-highlight' : '' }}" href="{{ route('admin.bookings.index') }}">
            <span class="admin-kpi-label">Pending bookings</span>
            <strong class="admin-kpi-value">{{ number_format($kpis['pending_bookings']) }}</strong>
            <small class="admin-kpi-meta">{{ number_format($kpis['approved_bookings']) }} approved overall</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.sales.index') }}">
            <span class="admin-kpi-label">Net revenue</span>
            <strong class="admin-kpi-value">₱{{ number_format($kpis['net_revenue'], 2) }}</strong>
            <small class="admin-kpi-meta">Gross ₱{{ number_format($kpis['gross_revenue'], 2) }} &middot; Refunded ₱{{ number_format($kpis['approved_refunds'], 2) }}</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['pending_refunds'] > 0 ? 'is-warning' : '' }}" href="{{ route('admin.refunds.index') }}">
            <span class="admin-kpi-label">Pending refunds</span>
            <strong class="admin-kpi-value">{{ number_format($kpis['pending_refunds']) }}</strong>
            <small class="admin-kpi-meta">Cancellation &amp; refund queue</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card {{ $kpis['unread_messages'] > 0 ? 'is-highlight' : '' }}" href="{{ route('admin.messages.index') }}">
            <span class="admin-kpi-label">Unread messages</span>
            <strong class="admin-kpi-value">{{ number_format($kpis['unread_messages']) }}</strong>
            <small class="admin-kpi-meta">From customer inbox</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.customers.index') }}">
            <span class="admin-kpi-label">Customers</span>
            <strong class="admin-kpi-value">{{ number_format($kpis['customers']) }}</strong>
            <small class="admin-kpi-meta">Registered guest accounts</small>
        </a>

        <a class="admin-dashboard-card admin-kpi-card" href="{{ route('admin.inventory.index', ['category' => 'rooms']) }}">
            <span class="admin-kpi-label">Available inventory</span>
            <strong class="admin-kpi-value">{{ $kpis['available_units'] }} / {{ $kpis['total_units'] }}</strong>
            <small class="admin-kpi-meta">{{ $kpis['maintenance_units'] }} in maintenance</small>
        </a>
    </section>

    <section class="admin-dashboard-grid" aria-label="Weekly and monthly revenue analytics">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">LAST 6 WEEKS</span>
                    <h2>Weekly revenue</h2>
                </div>
                <span class="admin-panel-pill">This week: ₱{{ number_format($kpis['this_week_revenue'], 2) }}</span>
            </div>

            <div class="admin-bar-chart" role="img" aria-label="Weekly paid revenue over the last 6 weeks">
                @foreach ($weeklySeries as $week)
                    <div class="admin-bar-col" title="{{ $week['full_label'] }}: ₱{{ number_format($week['revenue'], 2) }} ({{ $week['bookings'] }} bookings)">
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
                    <span class="admin-panel-eyebrow">LAST 6 MONTHS</span>
                    <h2>Monthly revenue</h2>
                </div>
                <span class="admin-panel-pill">This month: ₱{{ number_format($kpis['this_month_revenue'], 2) }}</span>
            </div>

            <div class="admin-bar-chart" role="img" aria-label="Monthly paid revenue over the last 6 months">
                @foreach ($monthlySeries as $month)
                    <div class="admin-bar-col" title="{{ $month['full_label'] }}: ₱{{ number_format($month['revenue'], 2) }} ({{ $month['bookings'] }} bookings)">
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

        <div class="admin-category-list is-horizontal">
            @foreach ($categoryBreakdown as $row)
                <div class="admin-category-row">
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

    <section class="admin-dashboard-grid" aria-label="Upcoming schedule and pending reviews">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">OPERATIONS</span>
                    <h2>Upcoming check-ins &amp; events</h2>
                </div>
                <a class="admin-panel-link" href="{{ route('admin.bookings.index') }}">All bookings</a>
            </div>

            @if ($upcomingBookings->isEmpty())
                <p class="admin-panel-empty">No upcoming approved check-ins or events scheduled.</p>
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
                                    <small>Stay</small>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>

        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">NEEDS ATTENTION</span>
                    <h2>Pending approvals &amp; refunds</h2>
                </div>
                <a class="admin-panel-link" href="{{ route('admin.refunds.index') }}">Refund queue</a>
            </div>

            @if ($pendingBookings->isEmpty() && $pendingRefunds->isEmpty())
                <p class="admin-panel-empty">You are all caught up—no pending booking or refund requests.</p>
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
        </article>
    </section>

    <section class="admin-dashboard-grid" aria-label="Resort operations snapshot and top booked inventory">
        <article class="admin-dashboard-card admin-panel">
            <div class="admin-panel-header">
                <div>
                    <span class="admin-panel-eyebrow">SYSTEM SNAPSHOT</span>
                    <h2>Today's resort activity &amp; payments</h2>
                </div>
                <span class="admin-panel-pill">{{ now()->format('M j, Y') }}</span>
            </div>

            <div class="admin-snapshot-grid">
                <div class="admin-snapshot-stat">
                    <span>Check-ins today</span>
                    <strong>{{ $todaySnapshot['check_ins'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Check-outs today</span>
                    <strong>{{ $todaySnapshot['check_outs'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Events today</span>
                    <strong>{{ $todaySnapshot['events'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Proofs to verify</span>
                    <strong>{{ $paymentCounts['pending_verification'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Paid bookings</span>
                    <strong>{{ $paymentCounts['paid'] }}</strong>
                </div>
                <div class="admin-snapshot-stat">
                    <span>Refunded / partial</span>
                    <strong>{{ $paymentCounts['refunded'] }}</strong>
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

            @if ($topListings->isEmpty())
                <p class="admin-panel-empty">No active bookings yet to rank popular units.</p>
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
        </article>
    </section>

    <section class="admin-dashboard-card admin-panel admin-category-panel" aria-label="Guest check-outs">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">GUEST CHECK-OUTS</span>
                <h2>Who checked out</h2>
            </div>
            <a class="admin-panel-link" href="{{ route('admin.bookings.index', ['status' => 'checked_out']) }}">View all check-outs</a>
        </div>

        @if ($recentCheckOuts->isEmpty())
            <p class="admin-panel-empty">No guests have checked out yet.</p>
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
    </section>

    <section class="admin-dashboard-card admin-panel admin-category-panel" aria-label="Recent customer messages">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">CUSTOMER INBOX</span>
                <h2>Recent guest inquiries</h2>
            </div>
            <a class="admin-panel-link" href="{{ route('admin.messages.index') }}">Open inbox</a>
        </div>

        @if ($recentChats->isEmpty())
            <p class="admin-panel-empty">No customer message threads yet.</p>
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
</main>
@endsection
