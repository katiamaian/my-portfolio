@extends('layouts.public')

@section('title', 'Customer Profile · ' . $customer->name)
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content admin-customer-profile-shell">
    <header class="admin-requests-heading admin-customer-profile-header">
        <div>
            <span class="admin-eyebrow">CUSTOMER PROFILE</span>
            <h1>{{ $customer->name }}</h1>
            <p>Customer #{{ $customer->id }} &middot; Joined {{ $customer->created_at->format('M j, Y') }}</p>
        </div>
        <div class="admin-chat-header-actions">
            <a class="admin-primary-link" href="{{ route('admin.messages.show', ['customer' => $customer->id]) }}">Contact customer</a>
            <a class="admin-form-cancel" href="{{ route('admin.customers.index') }}">Back to customers</a>
        </div>
    </header>

    @if (session('status'))
        <p class="admin-request-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="admin-workflow-card admin-customer-profile-card" aria-label="Customer details">
        <div class="customer-profile-photo-preview">
            @if ($customer->profile_photo_path)
                <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="{{ $customer->name }}'s profile photo">
            @else
                <span aria-hidden="true">{{ strtoupper(substr(trim($customer->name), 0, 1)) ?: 'G' }}</span>
            @endif
        </div>
        <div class="admin-workflow-card-content">
            <h2>Contact information</h2>
            <div class="admin-customer-facts">
                <div class="admin-customer-fact-row">
                    <span>Email:</span>
                    <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                </div>
                <div class="admin-customer-fact-row {{ $customer->phone ? '' : 'is-muted' }}">
                    <span>Phone:</span>
                    @if ($customer->phone)
                        <a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>
                    @else
                        <span>No phone number provided</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="admin-customer-history-stats">
            <div>
                <span>Total</span>
                <strong>{{ $historySummary['all'] }}</strong>
            </div>
            <div>
                <span>Active / Pending</span>
                <strong>{{ $historySummary['active'] }}</strong>
            </div>
            <div>
                <span>Checked Out</span>
                <strong>{{ $historySummary['completed'] }}</strong>
            </div>
            <div>
                <span>Cancelled</span>
                <strong>{{ $historySummary['cancelled'] }}</strong>
            </div>
        </div>
    </section>

    <section class="admin-customer-history-section" aria-label="Customer booking history and check-in records">
        <div class="admin-customer-history-head">
            <div>
                <span class="admin-eyebrow">BOOKING HISTORY</span>
                <h2>Reservations &amp; check-out records</h2>
            </div>
            <nav class="admin-booking-filters" aria-label="Filter customer booking history">
                @foreach ([
                    'all' => 'All (' . $historySummary['all'] . ')',
                    'active' => 'Active / Pending (' . $historySummary['active'] . ')',
                    'completed' => 'Completed (' . $historySummary['completed'] . ')',
                    'cancelled' => 'Cancelled (' . $historySummary['cancelled'] . ')',
                ] as $tabKey => $tabLabel)
                    <a
                        href="{{ route('admin.customers.show', ['customer' => $customer->id, 'history' => $tabKey]) }}"
                        class="{{ $historyFilter === $tabKey ? 'active' : '' }}"
                        @if ($historyFilter === $tabKey) aria-current="page" @endif
                    >{{ $tabLabel }}</a>
                @endforeach
            </nav>
        </div>

        @forelse ($bookings as $booking)
            <article class="admin-booking-card">
                <header class="admin-booking-card-header">
                    <div>
                        <span class="admin-booking-kind">{{ $booking->category_label }} &middot; BK-{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</span>
                        <h3>{{ $booking->item_name ?? 'Resort booking' }}</h3>
                        @if ($booking->payment_reference)
                            <p>Payment reference: {{ $booking->payment_reference }}</p>
                        @endif
                    </div>
                    <span class="admin-booking-status is-{{ $booking->status }}">
                        {{ $booking->status === 'expired' ? 'Time Expired' : ucfirst(str_replace('_', ' ', $booking->status)) }}
                    </span>
                </header>

                <div class="admin-booking-facts">
                    @if ($booking->event_hall_id)
                        <div><small>EVENT DATE</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->event_date)->format('M j, Y') }}</strong></div>
                        <div><small>SCHEDULE</small><strong>{{ substr((string) $booking->start_time, 0, 5) }} – {{ substr((string) $booking->end_time, 0, 5) }}</strong></div>
                    @else
                        <div><small>CHECK-IN</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_in)->format('M j, Y') }}</strong></div>
                        <div><small>CHECK-OUT</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_out)->format('M j, Y') }}</strong></div>
                    @endif
                    <div><small>GUESTS</small><strong>{{ $booking->guests }}</strong></div>
                    <div>
                        <small>CHECK-OUT LOG</small>
                        <strong>
                            {{ $booking->checked_out_at ? \Illuminate\Support\Carbon::parse($booking->checked_out_at)->timezone('Asia/Manila')->format('M j, Y g:i A') : 'Not checked out' }}
                        </strong>
                    </div>
                </div>

                <footer class="admin-booking-card-footer">
                    <div class="admin-booking-total">
                        <span>Total</span>
                        <strong>₱{{ number_format((float) $booking->total_price, 2) }}</strong>
                        <span>Paid</span>
                        <strong>₱{{ number_format((float) $booking->amount_paid, 2) }}</strong>
                    </div>
                    <div class="admin-booking-actions">
                        @if (in_array($booking->status, ['approved', 'expired'], true) && $booking->checked_out_at === null && $booking->cancellation_status !== 'pending')
                            <form
                                method="POST"
                                action="{{ route('admin.bookings.check-out', ['booking' => $booking->id]) }}"
                                data-admin-confirm-form
                                data-confirm-eyebrow="CONFIRM CHECK-OUT"
                                data-confirm-title="Confirm customer check-out?"
                                data-confirm-item="{{ $customer->name }} · {{ $booking->item_name ?? 'Booking #'.$booking->id }}"
                                data-confirm-action="Yes, Check Out"
                            >
                                @csrf
                                <button class="admin-booking-approve" type="submit">Check Out</button>
                            </form>
                        @endif
                    </div>
                </footer>
            </article>
        @empty
            <section class="admin-bookings-empty">
                <h3>No booking records in this filter</h3>
                <p>Reservations, completed check-outs, and cancelled records for {{ $customer->name }} will appear here.</p>
            </section>
        @endforelse
    </section>
</main>
@endsection
