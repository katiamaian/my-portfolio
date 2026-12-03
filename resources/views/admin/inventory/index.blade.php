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

    <section class="admin-workflow-list admin-inventory-grid">
        @forelse ($items as $item)
            <article class="admin-workflow-card admin-inventory-card">
                @if ($item->image)
                    <img class="admin-inventory-image" src="{{ asset($item->image) }}" alt="{{ $item->{$definition['name_field']} }}">
                @else
                    <div class="admin-inventory-placeholder" aria-hidden="true">{{ strtoupper(substr($definition['singular'], 0, 1)) }}</div>
                @endif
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
                    <div class="admin-workflow-facts">
                        <span>Capacity: <strong>{{ $item->capacity }}</strong></span>
                        <span>Price: <strong>₱{{ number_format((float) $item->price, 2) }} / {{ $definition['price_unit'] }}</strong></span>
                    </div>
                    <a class="admin-secondary-link" href="{{ route('admin.inventory.edit', ['category' => $category, 'item' => $item->id]) }}">Edit listing</a>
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
