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

        @if ($categorySlug === 'events')
            <form class="guest-availability-search guest-event-search" method="GET" action="{{ route($categorySlug) }}">
                <div class="guest-date-field">
                    <label for="event_date">Event date</label>
                    <input id="event_date" type="date" name="event_date" min="{{ today()->toDateString() }}" value="{{ $availabilityFilters['event_date'] ?? '' }}">
                </div>
                <div class="guest-date-field">
                    <label for="start_time">Start time</label>
                    <input id="start_time" type="time" name="start_time" value="{{ $availabilityFilters['start_time'] ?? '' }}">
                </div>
                <div class="guest-date-field">
                    <label for="end_time">End time</label>
                    <input id="end_time" type="time" name="end_time" value="{{ $availabilityFilters['end_time'] ?? '' }}">
                </div>
                <button type="submit">Check availability</button>
                @if ($hasAvailabilitySearch)
                    <a href="{{ route($categorySlug) }}">Clear</a>
                @endif
            </form>
        @else
            <form class="guest-availability-search" method="GET" action="{{ route($categorySlug) }}">
                @if ($categorySlug === 'rooms' && ($roomTypeFilter ?? 'all') !== 'all')
                    <input type="hidden" name="room_type" value="{{ $roomTypeFilter }}">
                @endif
                <div class="guest-date-field">
                    <label for="check_in">Check-in</label>
                    <input id="check_in" type="date" name="check_in" min="{{ today()->toDateString() }}" value="{{ $availabilityFilters['check_in'] ?? '' }}">
                </div>
                <div class="guest-date-field">
                    <label for="check_out">Check-out</label>
                    <input id="check_out" type="date" name="check_out" min="{{ today()->toDateString() }}" value="{{ $availabilityFilters['check_out'] ?? '' }}">
                </div>
                <button type="submit">Check availability</button>
                @if ($hasAvailabilitySearch)
                    <a href="{{ route($categorySlug, $categorySlug === 'rooms' && ($roomTypeFilter ?? 'all') !== 'all' ? ['room_type' => $roomTypeFilter] : []) }}">Clear</a>
                @endif
            </form>
        @endif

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
            @endphp
            <article class="room-card guest-inventory-card">
                <div class="guest-card-photo">
                    @if ($item->image)
                        <img src="{{ asset($item->image) }}" alt="{{ $name }}">
                    @else
                        <span class="guest-photo-placeholder" aria-hidden="true">⌂</span>
                        <span class="guest-photo-caption">Your stay awaits</span>
                    @endif
                    <span class="guest-photo-tag">{{ $typeField ? $item->{$typeField} : $category }}</span>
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
                    <div class="guest-card-details">
                        <span>Up to {{ $item->capacity }} guests</span>
                        <span class="price">₱{{ number_format((float) $item->price, 2) }}<small> / {{ $priceUnit }}</small></span>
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
