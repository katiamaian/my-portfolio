@extends('layouts.public')

@section('title', $heading)
@section('body_class', 'guest-catalog booking-history-page')

@section('content')
<main class="booking-history-main">
    <header class="booking-history-heading">
        <span class="booking-history-eyebrow">YOUR RESORT JOURNAL</span>
        <h1>{{ $heading }}</h1>
        <p>Track the booking requests connected to your account.</p>
    </header>

    @if (session('status'))
        <p class="booking-history-notice is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->has('checkout'))
        <p class="booking-history-notice is-error" role="alert">{{ $errors->first('checkout') }}</p>
    @endif

    @forelse ($bookings as $booking)
        @php
            $category = $booking->room_id ? 'rooms' : ($booking->cottage_id ? 'cottages' : 'events');
            $itemId = $booking->room_id ?: ($booking->cottage_id ?: $booking->event_hall_id);
            $categoryLabel = $category === 'events' ? 'Event venue' : ($category === 'rooms' ? 'Room' : 'Cottage');
            $hasSubmittedPaymentProof = $booking->payment_status === 'pending_verification'
                && $booking->payment_reference
                && $booking->payment_proof_path;
        @endphp
        <article class="booking-history-card">
            <div class="booking-history-card-top">
                <div>
                    <span class="booking-history-kind">{{ $categoryLabel }} request #{{ $booking->id }}</span>
                    <h2>{{ $booking->item_name }}</h2>
                </div>
                <span class="booking-history-status is-{{ $booking->status }}">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
            </div>

            @if ($category === 'events')
                <div class="booking-history-event-title">
                    <span>Event</span>
                    <strong>{{ $booking->event_type }}</strong>
                </div>
                <div class="booking-history-dates">
                    <div><span>EVENT DATE</span><strong>{{ \Illuminate\Support\Carbon::parse($booking->event_date)->format('M j, Y') }}</strong></div>
                    <div><span>TIME</span><strong>{{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }}</strong></div>
                    <div class="booking-history-guests"><span>GUESTS</span><strong>{{ $booking->guests }}</strong></div>
                </div>
            @else
                <div class="booking-history-dates">
                    <div><span>CHECK-IN</span><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_in)->format('M j, Y') }}</strong></div>
                    <div><span>CHECK-OUT</span><strong>{{ \Illuminate\Support\Carbon::parse($booking->check_out)->format('M j, Y') }}</strong></div>
                    <div class="booking-history-guests"><span>GUESTS</span><strong>{{ $booking->guests }}</strong></div>
                </div>
            @endif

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
                    @if ($booking->status === 'approved' && $booking->cancellation_status !== 'pending')
                        <form method="POST" action="{{ route('bookings.check-out', ['booking' => $booking->id]) }}" data-checkout-form data-checkout-item="{{ $booking->item_name ?? 'this booking' }}">
                            @csrf
                            <button class="booking-checkout-btn" type="submit">Check Out</button>
                        </form>
                    @endif
                    <a class="booking-history-browse" href="{{ route('inventory.show', ['category' => $category, 'item' => $itemId]) }}">View item details</a>
                </div>
            </div>

            @if ($booking->status === 'checked_out' && $booking->checked_out_at)
                <p class="booking-history-notice is-success">Checked out on {{ \Illuminate\Support\Carbon::parse($booking->checked_out_at)->format('M j, Y g:i A') }}.</p>
            @endif

            @if ($booking->status === 'pending' && $hasSubmittedPaymentProof)
                <p class="booking-history-notice">Your payment screenshot and reference are awaiting resort staff verification.</p>
            @elseif ($booking->status === 'pending' && (float) $booking->amount_paid < (float) $booking->total_price)
                <p class="booking-history-notice">Full payment of ₱{{ number_format(max(0, (float) $booking->total_price - (float) $booking->amount_paid), 2) }} is required before resort staff can approve this booking. Please pay the resort directly; this website does not process payments.</p>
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
                    <textarea id="reason-{{ $booking->id }}" name="reason" minlength="5" maxlength="2000" required>{{ old('reason') }}</textarea>
                    @error('reason') <small class="booking-field-error">{{ $message }}</small> @enderror
                    <button class="booking-history-browse" type="submit">Send request</button>
                </form>
            @endif
        </article>
    @empty
        <section class="booking-history-empty">
            <h2>No booking requests{{ $category ? ' for ' . strtolower($category) : '' }} yet</h2>
            <p>Browse rooms, cottages, or event venues to send your first request.</p>
            <a class="booking-history-browse" href="{{ route('booking.start') }}">Start a booking</a>
            @if ($category)
                <a class="booking-history-browse" href="{{ route('bookings.index') }}">View all bookings</a>
            @endif
        </section>
    @endforelse
</main>
@endsection
