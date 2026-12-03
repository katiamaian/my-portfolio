@extends('layouts.public')

@php
    $name = $item->{$definition['name_field']};
    $isEvent = $category === 'events';
@endphp

@section('title', 'Book ' . $name)
@section('body_class', 'guest-catalog booking-page')

@section('content')
<main class="booking-main">
    <a class="booking-back-link" href="{{ route('inventory.show', ['category' => $category, 'item' => $item->id]) }}">&larr; Back to details</a>
    <header class="booking-heading">
        <span class="booking-eyebrow">BOOKING REQUEST</span>
        <h1>Request this <em>{{ strtolower($definition['singular']) }}</em></h1>
        <p>Pay the full amount before submitting your request. Include the payment reference and screenshot so resort staff can verify it before approving your booking.</p>
    </header>

    <div class="booking-layout">
        <aside class="booking-summary">
            <div class="booking-summary-photo">
                @if ($item->image)
                    <img src="{{ asset($item->image) }}" alt="{{ $name }}">
                @else
                    <span aria-hidden="true">⌂</span>
                @endif
                <span class="booking-summary-tag">{{ $definition['singular'] }}</span>
            </div>
            <div class="booking-summary-content">
                <span class="booking-summary-label">YOUR SELECTION</span>
                <h2>{{ $name }}</h2>
                <p class="booking-summary-description">{{ $item->description ?: 'More information about this option is available from the resort.' }}</p>
                <div class="booking-summary-facts">
                    <span>Up to {{ $item->capacity }} guests</span>
                    <strong>₱{{ number_format((float) $item->price, 2) }}<small> / {{ $definition['price_unit'] }}</small></strong>
                </div>
            </div>
        </aside>

        <section class="booking-form-card" aria-labelledby="booking-form-title">
            <div class="booking-form-heading">
                <span class="booking-step">01</span>
                <div>
                    <h2 id="booking-form-title">Your {{ $isEvent ? 'event' : 'stay' }} details</h2>
                    <p>Price and availability are checked when you submit.</p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('booking.store', ['category' => $category, 'item' => $item->id]) }}"
                class="booking-form"
                enctype="multipart/form-data"
                data-booking-payment-form
                data-unit-price="{{ number_format((float) $item->price, 2, '.', '') }}"
                data-is-event="{{ $isEvent ? 'true' : 'false' }}"
            >
                @csrf
                @if ($isEvent)
                    <div class="form-group">
                        <label for="event_type">What are you celebrating?</label>
                        <input id="event_type" name="event_type" value="{{ old('event_type') }}" maxlength="100" required>
                        @error('event_type') <small class="booking-field-error">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group">
                        <label for="event_date">Event date</label>
                        <input id="event_date" type="date" name="event_date" min="{{ now()->toDateString() }}" value="{{ old('event_date') }}" required>
                        @error('event_date') <small class="booking-field-error">{{ $message }}</small> @enderror
                    </div>
                    <div class="booking-date-fields">
                        <div class="form-group">
                            <label for="start_time">Start time</label>
                            <input id="start_time" type="time" name="start_time" value="{{ old('start_time') }}" required>
                            @error('start_time') <small class="booking-field-error">{{ $message }}</small> @enderror
                        </div>
                        <div class="form-group">
                            <label for="end_time">End time</label>
                            <input id="end_time" type="time" name="end_time" value="{{ old('end_time') }}" required>
                            @error('end_time') <small class="booking-field-error">{{ $message }}</small> @enderror
                        </div>
                    </div>
                @else
                    <div class="booking-date-fields">
                        <div class="form-group">
                            <label for="check_in">Check-in</label>
                            <input id="check_in" type="date" name="check_in" min="{{ now()->toDateString() }}" value="{{ old('check_in') }}" required>
                            @error('check_in') <small class="booking-field-error">{{ $message }}</small> @enderror
                        </div>
                        <div class="form-group">
                            <label for="check_out">Check-out</label>
                            <input id="check_out" type="date" name="check_out" min="{{ now()->addDay()->toDateString() }}" value="{{ old('check_out') }}" required>
                            @error('check_out') <small class="booking-field-error">{{ $message }}</small> @enderror
                        </div>
                    </div>
                @endif

                <div class="form-group">
                    <label for="guests">Number of guests</label>
                    <input id="guests" type="number" name="guests" min="1" max="{{ $item->capacity }}" value="{{ old('guests', 1) }}" required>
                    <small class="booking-field-hint">Maximum {{ $item->capacity }} guests.</small>
                    @error('guests') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <div class="booking-payment-estimate" aria-live="polite">
                    <span>Full payment required</span>
                    <strong data-booking-payment-total>
                        @if ($isEvent)
                            ₱{{ number_format((float) $item->price, 2) }}
                        @else
                            Select your dates to calculate the full amount.
                        @endif
                    </strong>
                </div>

                <div class="form-group">
                    <label for="payment_reference">Payment reference number</label>
                    <input id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100" required>
                    @error('payment_reference') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="payment_proof">Payment screenshot</label>
                    <input id="payment_proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required>
                    <small class="booking-field-hint">Upload a screenshot showing the completed full payment (JPEG, PNG, or WebP; max 5 MB).</small>
                    @error('payment_proof') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <button class="submit-btn booking-submit" type="submit">Submit booking for review <span aria-hidden="true">→</span></button>
                <p class="booking-form-footnote">This website does not take payment. Pay the full amount through the resort's payment instructions, then attach the reference and screenshot above. Your request remains pending until staff verifies the proof.</p>
            </form>
        </section>
    </div>
</main>
<script src="{{ asset('js/booking-payment-estimate.js') }}" defer></script>
@endsection
