@extends('layouts.public')

@section('title', $definition['label'] . ' Inventory')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-requests-heading">
        <div>
            <span class="admin-eyebrow">CATALOG MANAGEMENT</span>
            <h1>{{ $definition['label'] }} <em>inventory</em></h1>
            <p>Update listing details and availability without deleting booking history.</p>
        </div>
        <a class="admin-primary-link" href="{{ route('admin.inventory.create', ['category' => $category]) }}">Add {{ strtolower($definition['singular']) }}</a>
    </header>

    @if (session('status'))
        <p class="admin-request-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <nav class="admin-booking-filters" aria-label="Inventory categories">
        @foreach (\App\Support\ResortInventory::categories() as $key => $categoryDefinition)
            <a href="{{ route('admin.inventory.index', ['category' => $key]) }}" class="{{ $category === $key ? 'active' : '' }}" @if ($category === $key) aria-current="page" @endif>
                {{ $categoryDefinition['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($category === 'rooms')
        <nav class="admin-booking-filters admin-room-type-filters" aria-label="Filter rooms by type">
            @foreach (['all' => 'All Types', 'air_conditioned' => 'Air Conditioned', 'regular' => 'Regular'] as $typeKey => $typeLabel)
                <a
                    href="{{ route('admin.inventory.index', ['category' => 'rooms', 'room_type' => $typeKey === 'all' ? null : $typeKey]) }}"
                    class="{{ ($roomTypeFilter ?? 'all') === $typeKey ? 'active' : '' }}"
                    @if (($roomTypeFilter ?? 'all') === $typeKey) aria-current="page" @endif
                >{{ $typeLabel }}</a>
            @endforeach
        </nav>
    @endif

    <section class="admin-workflow-list admin-inventory-grid">
        @forelse ($items as $item)
            @php
                $allItemImages = \App\Support\ResortInventory::allImages($item);
                $coverImage = $allItemImages[0] ?? null;
                $photoCount = count($allItemImages);
            @endphp
            <article class="admin-workflow-card admin-inventory-card">
                <div class="admin-inventory-media">
                    @if ($coverImage)
                        <img class="admin-inventory-image" src="{{ asset($coverImage) }}" alt="{{ $item->{$definition['name_field']} }}">
                    @else
                        <div class="admin-inventory-placeholder" aria-hidden="true">{{ strtoupper(substr($definition['singular'], 0, 1)) }}</div>
                    @endif
                    @if ($photoCount > 1)
                        <span class="listing-photo-count-badge" aria-label="{{ $photoCount }} photos">{{ $photoCount }} photos</span>
                    @endif
                </div>
                <div class="admin-workflow-card-content">
                    <div class="admin-workflow-card-heading">
                        <div>
                            <span class="admin-booking-kind">{{ $definition['singular'] }} #{{ $item->id }}</span>
                            <h2>{{ $item->{$definition['name_field']} }}</h2>
                        </div>
                        <span class="admin-booking-status is-{{ $item->status === 'available' ? 'approved' : 'rejected' }}">{{ ucfirst($item->status) }}</span>
                    </div>
                    @if ($category === 'rooms')
                        <p>{{ $item->room_type }}</p>
                    @endif
                    <p>{{ $item->description ?: 'No description provided.' }}</p>
                    @php
                        $itemOffers = \App\Support\ResortInventory::parseOffers($item->offers ?? null);
                    @endphp
                    @if ($itemOffers !== [])
                        <div class="listing-offers-row" aria-label="Included offers">
                            @foreach ($itemOffers as $offerLabel)
                                <span class="listing-offer-tag">{{ $offerLabel }}</span>
                            @endforeach
                        </div>
                    @endif
                    @php
                        $itemRates = \App\Support\StayDurationCalculator::pricingRules($item);
                    @endphp
                    <div class="admin-workflow-facts">
                        <span>Capacity: <strong>{{ $item->capacity }}</strong></span>
                        <span>Daily: <strong>₱{{ number_format($itemRates['daily_rate'], 2) }}</strong></span>
                        <span>Hourly: <strong>₱{{ number_format($itemRates['hourly_rate'], 2) }}</strong></span>
                        @if ($itemRates['overnight_rate'] !== null)
                            <span>Overnight: <strong>₱{{ number_format($itemRates['overnight_rate'], 2) }}</strong></span>
                        @endif
                        @if ($itemRates['cleaning_buffer_minutes'] > 0)
                            <span>Prep buffer: <strong>{{ $itemRates['cleaning_buffer_minutes'] }}m</strong></span>
                        @endif
                    </div>
                    <div class="admin-inventory-actions">
                        <a class="admin-secondary-link" href="{{ route('admin.inventory.edit', ['category' => $category, 'item' => $item->id]) }}">Edit listing</a>
                        <form
                            method="POST"
                            action="{{ route('admin.inventory.destroy', ['category' => $category, 'item' => $item->id]) }}"
                            data-admin-confirm-form
                            data-confirm-eyebrow="CONFIRM DELETE"
                            data-confirm-title="Delete {{ strtolower($definition['singular']) }}?"
                            data-confirm-item="{{ $item->{$definition['name_field']} }}"
                            data-confirm-action="Yes, Delete"
                        >
                            @csrf
                            @method('DELETE')
                            <button class="admin-secondary-button admin-delete-button" type="submit" value="rejected">Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <section class="admin-bookings-empty">
                <h2>No {{ strtolower($definition['label']) }} listed yet</h2>
                <p>Add the first item to make it available in the customer catalog.</p>
                <a class="admin-primary-link" href="{{ route('admin.inventory.create', ['category' => $category]) }}">Add {{ strtolower($definition['singular']) }}</a>
            </section>
        @endforelse
    </section>
</main>
@endsection
