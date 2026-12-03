@extends('layouts.public')

@section('title', 'Refund Requests')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">CANCELLATIONS & REFUNDS</span>
        <h1>Refund requests</h1>
        <p>Review cancellation requests. Any approved refund must be paid manually outside this website.</p>
    </header>

    @if (session('status'))
        <p class="admin-request-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    @forelse ($requests as $refund)
        <article class="admin-workflow-card">
            <div class="admin-workflow-card-content">
                <div class="admin-workflow-card-heading">
                    <div>
                        <span class="admin-booking-kind">Request #{{ $refund->id }} · Booking #{{ $refund->booking_id }}</span>
                        <h2>{{ $refund->customer_name }} · {{ $refund->item_name ?: 'Resort booking' }}</h2>
                    </div>
                    <span class="admin-booking-status is-{{ $refund->status === 'pending' ? 'pending' : ($refund->status === 'approved' ? 'approved' : 'rejected') }}">{{ ucfirst($refund->status) }}</span>
                </div>
                <p>{{ $refund->reason }}</p>
                @if ($refund->payment_reference)
                    <p>Payment reference: {{ $refund->payment_reference }}</p>
                @endif
                @if ($refund->payment_proof_path)
                    <a class="admin-secondary-link" href="{{ route('admin.bookings.payment-proof', ['booking' => $refund->booking_id]) }}" target="_blank" rel="noopener">View payment screenshot</a>
                @endif
                <div class="admin-workflow-facts">
                    <span>Paid/requested: <strong>₱{{ number_format((float) $refund->requested_amount, 2) }}</strong></span>
                    <span>Booking: <strong>{{ ucfirst($refund->booking_status) }}</strong></span>
                    <span>Payment: <strong>{{ ucfirst(str_replace('_', ' ', $refund->payment_status)) }}</strong></span>
                </div>
                @if ($refund->status === 'pending')
                    <form class="admin-refund-review" method="POST" action="{{ route('admin.refunds.update', ['refund' => $refund->id]) }}">
                        @csrf
                        @method('PATCH')
                        <div class="admin-form-grid">
                            <div class="admin-form-field">
                                <label for="approved-amount-{{ $refund->id }}">Manual refund (₱)</label>
                                <input id="approved-amount-{{ $refund->id }}" type="number" name="approved_amount" value="{{ old('approved_amount', number_format((float) $refund->requested_amount, 2, '.', '')) }}" min="0" max="{{ $refund->requested_amount }}" step="0.01">
                            </div>
                            <div class="admin-form-field">
                                <label for="fee-{{ $refund->id }}">Inconvenience fee (₱)</label>
                                <input id="fee-{{ $refund->id }}" type="number" name="inconvenience_fee" value="{{ old('inconvenience_fee', '0.00') }}" min="0" max="{{ $refund->requested_amount }}" step="0.01">
                            </div>
                            <div class="admin-form-field admin-form-wide">
                                <label for="admin-note-{{ $refund->id }}">Admin note (optional)</label>
                                <textarea id="admin-note-{{ $refund->id }}" name="admin_note" rows="2" maxlength="2000">{{ old('admin_note') }}</textarea>
                            </div>
                        </div>
                        <div class="admin-form-actions">
                            <button class="admin-primary-link" type="submit" name="status" value="approved">Approve refund</button>
                            <button class="admin-secondary-button" type="submit" name="status" value="rejected">Decline</button>
                        </div>
                    </form>
                @else
                    <p class="admin-form-hint">
                        {{ ucfirst($refund->status) }} by {{ $refund->reviewer_name ?: 'administrator' }}.
                        @if ($refund->status === 'approved')
                            Manual refund recorded: ₱{{ number_format((float) $refund->approved_amount, 2) }}; inconvenience fee: ₱{{ number_format((float) $refund->inconvenience_fee, 2) }}.
                        @endif
                    </p>
                    @if ($refund->admin_note)<p>Note: {{ $refund->admin_note }}</p>@endif
                @endif
            </div>
        </article>
    @empty
        <section class="admin-bookings-empty"><h2>No refund requests</h2><p>Customer cancellation requests will appear here.</p></section>
    @endforelse
</main>
@endsection
