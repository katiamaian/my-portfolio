@extends('layouts.public')

@section('title', 'Customers')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-requests-heading">
        <div>
            <span class="admin-eyebrow">CUSTOMER DIRECTORY</span>
            <h1>Customers</h1>
            <p>{{ $customerCount }} customer accounts. Search by name, email, or phone.</p>
        </div>
    </header>

    <form class="admin-search-form" method="GET" action="{{ route('admin.customers.index') }}">
        <label class="visually-hidden" for="customer-search">Search customers</label>
        <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search customers">
        <button class="admin-primary-link" type="submit">Search</button>
        @if ($search !== '')
            <a class="admin-secondary-link" href="{{ route('admin.customers.index') }}">Clear</a>
        @endif
    </form>

    <section class="admin-workflow-list">
        @forelse ($customers as $customer)
            <article class="admin-workflow-card">
                <div class="admin-customer-avatar" aria-hidden="true">
                    @if ($customer->profile_photo_path)
                        <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="">
                    @else
                        {{ strtoupper(substr(trim($customer->name), 0, 1)) }}
                    @endif
                </div>
                <div class="admin-workflow-card-content">
                    <div class="admin-workflow-card-heading">
                        <div>
                            <span class="admin-booking-kind">Customer #{{ $customer->id }}</span>
                            <h2>{{ $customer->name }}</h2>
                        </div>
                        <span class="admin-customer-booking-count">{{ $customer->booking_count }} bookings</span>
                    </div>
                    <p><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></p>
                    <p>{{ $customer->phone ?: 'No phone number provided' }}</p>
                    <small class="admin-form-hint">Joined {{ \Illuminate\Support\Carbon::parse($customer->created_at)->format('M j, Y') }}</small>
                    <p><a class="admin-secondary-link" href="{{ route('admin.customers.show', ['customer' => $customer->id]) }}">View profile</a></p>
                </div>
            </article>
        @empty
            <section class="admin-bookings-empty">
                <h2>No customers found</h2>
                <p>Try a different search term.</p>
            </section>
        @endforelse
    </section>
    <div class="admin-pagination">{{ $customers->links() }}</div>
</main>
@endsection
