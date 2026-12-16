@extends('layouts.public')

@section('title', 'Sales Report')
@section('body_class', 'admin-dashboard-page admin-sales-page')

@section('content')
<main class="admin-content admin-dashboard-content" aria-label="Sales report">
    <header class="admin-requests-heading admin-dashboard-header">
        <div>
            <span class="admin-eyebrow">FINANCIAL RECORDS</span>
            <h1>Sales <em>report</em></h1>
            <p>Filter verified booking payments, print an official summary, or download records as a CSV spreadsheet.</p>
        </div>
        <div class="admin-dashboard-quick-actions admin-sales-toolbar">
            <button class="admin-dashboard-action is-primary" type="button" onclick="window.print()">Print / Save PDF</button>
            <a class="admin-dashboard-action" href="{{ route('admin.sales.export', array_filter($filters)) }}">Download CSV</a>
        </div>
    </header>

    @php
        $salesNowManila = \Illuminate\Support\Carbon::now(\App\Support\BookingMonitoring::DISPLAY_TIMEZONE);
    @endphp
    <div class="admin-print-header" aria-hidden="true">
        <strong>Mitchell's Park Resort &mdash; Sales Report</strong>
        <span>
            Range: {{ $filters['from'] ?? 'Beginning' }} to {{ $filters['to'] ?? 'Present' }}
            &middot; Category: {{ $filters['category'] ? ucfirst($filters['category']) : 'All' }}
            &middot; Printed: {{ $salesNowManila->format('M j, Y g:i A') }}
        </span>
    </div>

    <section class="admin-dashboard-card admin-panel admin-sales-filters" aria-label="Filter sales records">
        <div class="admin-sales-presets">
            <a href="{{ route('admin.sales.index') }}" class="{{ !$filters['from'] && !$filters['to'] ? 'active' : '' }}">All time</a>
            <a href="{{ route('admin.sales.index', ['from' => $salesNowManila->copy()->startOfWeek()->toDateString(), 'to' => $salesNowManila->toDateString(), 'category' => $filters['category']]) }}">This week</a>
            <a href="{{ route('admin.sales.index', ['from' => $salesNowManila->copy()->startOfMonth()->toDateString(), 'to' => $salesNowManila->toDateString(), 'category' => $filters['category']]) }}">This month</a>
            <a href="{{ route('admin.sales.index', ['from' => $salesNowManila->copy()->subDays(29)->toDateString(), 'to' => $salesNowManila->toDateString(), 'category' => $filters['category']]) }}">Last 30 days</a>
        </div>

        <form class="admin-sales-filter-form" method="GET" action="{{ route('admin.sales.index') }}">
            <div class="admin-form-field">
                <label for="sales-from">From</label>
                <input id="sales-from" type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="admin-form-field">
                <label for="sales-to">To</label>
                <input id="sales-to" type="date" name="to" value="{{ $filters['to'] }}">
            </div>
            <div class="admin-form-field">
                <label for="sales-category">Category</label>
                <select id="sales-category" name="category">
                    <option value="">All categories</option>
                    <option value="rooms" @selected($filters['category'] === 'rooms')>Rooms</option>
                    <option value="cottages" @selected($filters['category'] === 'cottages')>Cottages</option>
                    <option value="events" @selected($filters['category'] === 'events')>Event halls</option>
                </select>
            </div>
            <div class="admin-sales-filter-actions">
                <button class="admin-dashboard-action is-primary" type="submit">Apply filter</button>
                @if ($filters['from'] || $filters['to'] || $filters['category'])
                    <a class="admin-dashboard-action" href="{{ route('admin.sales.index') }}">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <section class="admin-kpi-grid admin-sales-summary" aria-label="Sales summary totals">
        <article class="admin-dashboard-card admin-kpi-card is-highlight">
            <span class="admin-kpi-label">Net sales</span>
            <strong class="admin-kpi-value">₱{{ number_format($summary['net_sales'], 2) }}</strong>
            <small class="admin-kpi-meta">Gross paid minus approved refunds</small>
        </article>
        <article class="admin-dashboard-card admin-kpi-card">
            <span class="admin-kpi-label">Gross paid</span>
            <strong class="admin-kpi-value">₱{{ number_format($summary['gross_sales'], 2) }}</strong>
            <small class="admin-kpi-meta">{{ number_format($summary['transactions']) }} verified {{ \Illuminate\Support\Str::plural('payment', $summary['transactions']) }}</small>
        </article>
        <article class="admin-dashboard-card admin-kpi-card {{ $summary['approved_refunds'] > 0 ? 'is-warning' : '' }}">
            <span class="admin-kpi-label">Approved refunds</span>
            <strong class="admin-kpi-value">₱{{ number_format($summary['approved_refunds'], 2) }}</strong>
            <small class="admin-kpi-meta">Fees retained: ₱{{ number_format($summary['inconvenience_fees'], 2) }}</small>
        </article>
    </section>

    <section class="admin-dashboard-card admin-panel" aria-label="Sales transactions table">
        <div class="admin-panel-header">
            <div>
                <span class="admin-panel-eyebrow">TRANSACTIONS</span>
                <h2>Sales ledger</h2>
            </div>
            <span class="admin-panel-pill">{{ number_format($summary['transactions']) }} {{ \Illuminate\Support\Str::plural('record', $summary['transactions']) }}</span>
        </div>

        @if ($records->isEmpty())
            <p class="admin-panel-empty">No paid sales records match the selected filter.</p>
        @else
            <div class="admin-sales-table-wrap">
                <table class="admin-sales-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Booking</th>
                            <th>Customer</th>
                            <th>Unit</th>
                            <th>Reference</th>
                            <th>Status</th>
                            <th class="is-num">Gross</th>
                            <th class="is-num">Refund</th>
                            <th class="is-num">Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $row)
                            <tr>
                                <td>{{ $row->paid_at_date }}<small>{{ $row->paid_at_time }}</small></td>
                                <td>#{{ $row->booking_id }}</td>
                                <td>{{ $row->customer_name }}<small>{{ $row->customer_email }}</small></td>
                                <td>{{ $row->item_name ?? 'Resort booking' }}<small>{{ $row->category_label }}</small></td>
                                <td>{{ $row->reference_code ?: $row->payment_method }}</td>
                                <td><span class="admin-booking-status is-{{ $row->booking_status }}">{{ ucfirst(str_replace('_', ' ', $row->booking_status)) }}</span></td>
                                <td class="is-num">₱{{ number_format((float) $row->gross_amount, 2) }}</td>
                                <td class="is-num">₱{{ number_format((float) $row->refunded_amount, 2) }}</td>
                                <td class="is-num"><strong>₱{{ number_format((float) $row->net_amount, 2) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6">Totals ({{ number_format($summary['transactions']) }} {{ \Illuminate\Support\Str::plural('transaction', $summary['transactions']) }})</th>
                            <th class="is-num">₱{{ number_format($summary['gross_sales'], 2) }}</th>
                            <th class="is-num">₱{{ number_format($summary['approved_refunds'], 2) }}</th>
                            <th class="is-num">₱{{ number_format($summary['net_sales'], 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</main>
@endsection
