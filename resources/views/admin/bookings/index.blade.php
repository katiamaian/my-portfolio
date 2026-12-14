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

    <nav class="admin-booking-filters" aria-label="Filter booking requests">
        @foreach (['all' => 'All', 'rooms' => 'Rooms', 'cottages' => 'Cottages', 'events' => 'Event halls'] as $key => $label)
            <a href="{{ $key === 'all' ? route('admin.bookings.index') : route('admin.bookings.index', ['category' => $key]) }}"
                class="{{ ($status ?? null) === null && ($category ?? 'all') === $key ? 'active' : '' }}"
                @if (($status ?? null) === null && ($category ?? 'all') === $key) aria-current="page" @endif>
                <span>{{ $label }}</span>
                <small>{{ $counts[$key] }}</small>
            </a>
        @endforeach
        <a href="{{ route('admin.bookings.index', ['status' => 'checked_out']) }}"
            class="{{ ($status ?? null) === 'checked_out' ? 'active' : '' }}"
            @if (($status ?? null) === 'checked_out') aria-current="page" @endif>
            <span>Checked out</span>
            <small>{{ $counts['checked_out'] }}</small>
        </a>
    </nav>

    @forelse ($bookings as $booking)
        @php
            $hasPaymentProof = $booking->payment_status === 'pending_verification'
                && \is_string($booking->payment_reference)
                && trim($booking->payment_reference) !== ''
                && \is_string($booking->payment_proof_path)
                && $booking->payment_proof_path !== '';
            $bookingFullyPaid = $hasPaymentProof || (float) $booking->amount_paid >= (float) $booking->total_price;
        @endphp
        <article class="admin-booking-card">
            <header class="admin-booking-card-header">
                <div>
                    <span class="admin-booking-kind">{{ $booking->category_label }} request</span>
                    <h2>{{ $booking->item_name }}</h2>
                    <p>Requested by {{ $booking->customer_name }}</p>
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
                <span class="admin-booking-status is-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
            </header>

            @if ($booking->category_key === 'events')
                <div class="admin-booking-event">
                    <span>EVENT</span>
                    <strong>{{ $booking->event_type }}</strong>
                </div>
                <div class="admin-booking-facts">
                    <div><small>EVENT DATE</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->event_date)->format('Y-m-d') }}</strong></div>
                    <div><small>TIME</small><strong>{{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }}</strong></div>
                    <div><small>GUESTS</small><strong>{{ $booking->guests }}</strong></div>
                </div>
            @else
                <div class="admin-booking-facts">
                    <div><small>CHECK-IN</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_in)->format('Y-m-d') }}</strong></div>
                    <div><small>CHECK-OUT</small><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_out)->format('Y-m-d') }}</strong></div>
                    <div><small>GUESTS</small><strong>{{ $booking->guests }}</strong></div>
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
                        <form method="POST" action="{{ route('admin.bookings.status', ['booking' => $booking->id, 'category' => $category]) }}">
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
                        <form method="POST" action="{{ route('admin.bookings.status', ['booking' => $booking->id, 'category' => $category]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <button class="admin-booking-reject" type="submit">Reject</button>
                        </form>
                    </div>
                @elseif ($booking->status === 'checked_out' && $booking->checked_out_at)
                    <span class="admin-booking-reviewed">Checked out {{ \Illuminate\Support\Carbon::parse($booking->checked_out_at)->format('M j, Y g:i A') }}</span>
                @else
                    <span class="admin-booking-reviewed">This request has been reviewed</span>
                @endif
            </footer>
        </article>
    @empty
        <section class="admin-bookings-empty">
            <h2>No booking requests{{ $category ? ' in this category' : '' }}</h2>
            <p>New customer reservations will appear here for review.</p>
        </section>
    @endforelse
</main>
@endsection
