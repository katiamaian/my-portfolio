@extends('layouts.public')

@section('title', $category)
@section('body_class', 'guest-catalog inventory-grid-page')

@section('content')
<main>
    <header class="guest-catalog-heading">
        <span class="guest-catalog-eyebrow">{{ $eyebrow }}</span>
        <h1>{{ $heading }}</h1>
        <p>{{ $description }}</p>
        <span class="guest-catalog-count">{{ $items->count() }} {{ Str::lower($items->count() === 1 ? Str::singular($category) : Str::plural($category)) }} to discover</span>

        @php
            $todayManila = \Illuminate\Support\Carbon::now(\App\Support\BookingMonitoring::DISPLAY_TIMEZONE)->toDateString();
        @endphp
        <form class="guest-availability-search guest-flex-search" method="GET" action="{{ route($categorySlug) }}">
            @if ($categorySlug === 'rooms' && ($roomTypeFilter ?? 'all') !== 'all')
                <input type="hidden" name="room_type" value="{{ $roomTypeFilter }}">
            @endif
            <div class="guest-date-field">
                <label for="check_in">Check-in date</label>
                <input id="check_in" type="date" name="check_in" min="{{ $todayManila }}" value="{{ $availabilityFilters['check_in'] ?? $todayManila }}">
            </div>
            <div class="guest-date-field">
                <label for="start_time">Start time</label>
                <input id="start_time" type="time" name="start_time" value="{{ $availabilityFilters['start_time'] ?? ($categorySlug === 'events' ? '09:00' : '14:00') }}">
            </div>
            <div class="guest-date-field">
                <label for="duration_type">Stay type</label>
                <select id="duration_type" name="duration_type">
                    <option value="hourly" @selected(($availabilityFilters['duration_type'] ?? ($categorySlug === 'events' ? 'hourly' : 'daily')) === 'hourly')>Hourly</option>
                    <option value="daily" @selected(($availabilityFilters['duration_type'] ?? ($categorySlug === 'events' ? 'hourly' : 'daily')) === 'daily')>Daily</option>
                </select>
            </div>
            <div class="guest-date-field">
                <label for="duration_value">Hours / Days</label>
                <input id="duration_value" type="number" name="duration_value" min="1" max="365" value="{{ $availabilityFilters['duration_value'] ?? ($categorySlug === 'events' ? 4 : 1) }}">
            </div>
            <button type="submit">Check availability</button>
            @if ($hasAvailabilitySearch)
                <a href="{{ route($categorySlug, $categorySlug === 'rooms' && ($roomTypeFilter ?? 'all') !== 'all' ? ['room_type' => $roomTypeFilter] : []) }}">Clear</a>
            @endif
        </form>

        @if ($categorySlug === 'rooms')
            <nav class="guest-room-type-filters" aria-label="Filter rooms by type">
                @foreach (['all' => 'All Rooms', 'air_conditioned' => 'Air Conditioned', 'regular' => 'Regular'] as $typeKey => $typeLabel)
                    @php
                        $typeQuery = array_filter([
                            'check_in' => $availabilityFilters['check_in'] ?? null,
                            'check_out' => $availabilityFilters['check_out'] ?? null,
                            'room_type' => $typeKey === 'all' ? null : $typeKey,
                        ]);
                    @endphp
                    <a
                        href="{{ route('rooms', $typeQuery) }}"
                        class="{{ ($roomTypeFilter ?? 'all') === $typeKey ? 'is-active' : '' }}"
                        @if (($roomTypeFilter ?? 'all') === $typeKey) aria-current="page" @endif
                    >{{ $typeLabel }}</a>
                @endforeach
            </nav>
        @endif

        @if ($errors->any())
            <p class="guest-search-error" role="alert">{{ $errors->first() }}</p>
        @endif
    </header>

    <div class="room-container">
        @forelse ($items as $item)
            @php
                $name = $item->{$nameField};
                $isAvailable = $item->status === 'available';
                $allItemImages = \App\Support\ResortInventory::allImages($item);
                $coverImage = $allItemImages[0] ?? null;
                $photoCount = count($allItemImages);
            @endphp
            <article class="room-card guest-inventory-card">
                <div class="guest-card-photo">
                    @if ($coverImage)
                        <img src="{{ asset($coverImage) }}" alt="{{ $name }}">
                    @else
                        <span class="guest-photo-placeholder" aria-hidden="true">⌂</span>
                        <span class="guest-photo-caption">Your stay awaits</span>
                    @endif
                    <span class="guest-photo-tag">{{ $typeField ? $item->{$typeField} : $category }}</span>
                    @if ($photoCount > 1)
                        <span class="listing-photo-count-badge" aria-label="{{ $photoCount }} photos">{{ $photoCount }} photos</span>
                    @endif
                    <span class="guest-availability-badge {{ $isAvailable ? 'is-available' : 'is-unavailable' }}">
                        <span aria-hidden="true"></span>{{ $isAvailable ? 'Available' : 'Maintenance' }}
                    </span>
                </div>
                <div class="room-content">
                    <h2>{{ $name }}</h2>
                    <p class="guest-card-description">{{ $item->description }}</p>
                    @php
                        $itemOffers = \App\Support\ResortInventory::parseOffers($item->offers ?? null);
                    @endphp
                    @if ($itemOffers !== [])
                        <div class="listing-offers-row" aria-label="Included offers">
                            @foreach (array_slice($itemOffers, 0, 4) as $offerLabel)
                                <span class="listing-offer-tag">{{ $offerLabel }}</span>
                            @endforeach
                        </div>
                    @endif
                    @php
                        $itemRates = \App\Support\StayDurationCalculator::pricingRules($item);
                    @endphp
                    <div class="guest-card-details">
                        <span>Up to {{ $item->capacity }} guests</span>
                        <span class="price">₱{{ number_format($itemRates['daily_rate'], 2) }}<small> / day · ₱{{ number_format($itemRates['hourly_rate'], 2) }} / hr</small></span>
                    </div>
                    <a class="btn" href="{{ route('inventory.show', ['category' => $categorySlug, 'item' => $item->id]) }}">View full details</a>
                </div>
            </article>
        @empty
            <div class="guest-empty-state">
                <span class="guest-empty-icon" aria-hidden="true">⌂</span>
                @if ($hasAvailabilitySearch || (($roomTypeFilter ?? 'all') !== 'all'))
                    <h2>No {{ Str::lower($category) }} match your selected filters</h2>
                    <p>Try a different room type or date.</p>
                @else
                    <h2>No {{ Str::lower($category) }} listed yet</h2>
                    <p>Resort inventory will appear here after it is added to the SQLite database.</p>
                @endif
            </div>
        @endforelse
    </div>
</main>
@endsection
