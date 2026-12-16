@extends('layouts.public')

@php
    $name = $item->{$definition['name_field']};
@endphp

@section('title', $name)

@section('content')
<main class="booking-main">
    <a class="booking-back-link" href="{{ route($category) }}">&larr; Back to {{ strtolower($definition['label']) }}</a>

    <div class="booking-layout inventory-detail-layout">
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
                <span class="booking-summary-label">{{ $definition['label'] }}</span>
                <h1>{{ $name }}</h1>
                <p class="booking-summary-description">{{ $item->description ?: 'More information about this option is available from the resort.' }}</p>
                @php
                    $showRates = \App\Support\StayDurationCalculator::pricingRules($item);
                @endphp
                <div class="booking-summary-facts">
                    <span>Up to {{ $item->capacity }} guests</span>
                    <strong>₱{{ number_format($showRates['daily_rate'], 2) }}<small> / day · ₱{{ number_format($showRates['hourly_rate'], 2) }} / hr</small></strong>
                </div>
                <p class="guest-availability-badge {{ $item->status === 'available' ? 'is-available' : 'is-unavailable' }}">
                    {{ $item->status === 'available' ? 'Available to request' : 'Currently unavailable' }}
                </p>
                @if ($item->status === 'available')
                    @auth
                        <a class="btn inventory-detail-book" href="{{ route('booking.create', ['category' => $category, 'item' => $item->id]) }}">Book this {{ strtolower($definition['singular']) }}</a>
                    @else
                        <a class="btn inventory-detail-book" href="{{ route('login') }}">Log in to book</a>
                    @endauth
                @endif
            </div>
        </aside>

        <section class="booking-form-card inventory-detail-information">
            <span class="booking-eyebrow">LISTING DETAILS</span>
            <h2>About this {{ strtolower($definition['singular']) }}</h2>
            <p>{{ $item->description ?: 'No additional notes have been added for this listing yet.' }}</p>
            @if ($definition['type_field'])
                <p><strong>Type:</strong> {{ $item->{$definition['type_field']} }}</p>
            @endif
            <p><strong>Capacity:</strong> Up to {{ $item->capacity }} guests</p>
            <p><strong>Hourly Rate:</strong> ₱{{ number_format($showRates['hourly_rate'], 2) }} / hour ({{ $showRates['min_hours'] }}–{{ $showRates['max_hours'] }} hours)</p>
            <p><strong>Daily Rate:</strong> ₱{{ number_format($showRates['daily_rate'], 2) }} / day ({{ $showRates['min_days'] }}–{{ $showRates['max_days'] }} days)</p>
            @if ($showRates['overnight_rate'] !== null)
                <p><strong>Optional Overnight Rate:</strong> ₱{{ number_format($showRates['overnight_rate'], 2) }}</p>
            @endif
            @if ($showRates['additional_charge'] > 0)
                <p><strong>Additional Charges:</strong> ₱{{ number_format($showRates['additional_charge'], 2) }}</p>
            @endif
            @if ($showRates['cleaning_buffer_minutes'] > 0)
                <p><strong>Cleaning / Prep Buffer:</strong> {{ $showRates['cleaning_buffer_minutes'] }} minutes between bookings</p>
            @endif
            @php
                $itemOffers = \App\Support\ResortInventory::parseOffers($item->offers ?? null);
            @endphp
            @if ($itemOffers !== [])
                <div class="listing-detail-offers">
                    <strong>Included offers:</strong>
                    <div class="listing-offers-row" aria-label="Included offers">
                        @foreach ($itemOffers as $offerLabel)
                            <span class="listing-offer-tag">{{ $offerLabel }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
            <a class="booking-back-link" href="{{ route('booking.start') }}">Browse booking options</a>
        </section>
    </div>
</main>
@endsection
