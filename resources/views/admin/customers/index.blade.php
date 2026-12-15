@extends('layouts.public')

@section('title', 'Customers')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content admin-customers-content">
    <header class="admin-requests-heading admin-customers-header">
        <div>
            <span class="admin-eyebrow">CUSTOMER DIRECTORY</span>
            <h1>Customers</h1>
            <p>{{ $customerCount }} {{ \Illuminate\Support\Str::plural('customer account', $customerCount) }}. Search by name, email, or phone.</p>
        </div>
        <form class="admin-search-form admin-customers-search" method="GET" action="{{ route('admin.customers.index') }}">
            <label class="visually-hidden" for="customer-search">Search customers</label>
            <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Search name, email, or phone...">
            <button class="admin-primary-link" type="submit">Search</button>
            @if ($search !== '')
                <a class="admin-secondary-link" href="{{ route('admin.customers.index') }}">Clear</a>
            @endif
        </form>
    </header>

    <section class="admin-customers-grid" aria-label="Customer directory">
        @forelse ($customers as $customer)
            <article class="admin-workflow-card admin-customer-card">
                <div class="admin-customer-card-head">
                    <div class="admin-customer-identity">
                        <div class="admin-customer-avatar" aria-hidden="true">
                            @if ($customer->profile_photo_path)
                                <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="">
                            @else
                                {{ strtoupper(substr(trim($customer->name), 0, 1)) ?: 'G' }}
                            @endif
                        </div>
                        <div class="admin-customer-title">
                            <span class="admin-booking-kind">Customer #{{ $customer->id }}</span>
                            <h2>{{ $customer->name }}</h2>
                        </div>
                    </div>
                    <span class="admin-customer-booking-count">
                        {{ $customer->booking_count }} {{ \Illuminate\Support\Str::plural('booking', (int) $customer->booking_count) }}
                    </span>
                </div>

                <div class="admin-customer-facts">
                    <div class="admin-customer-fact-row">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                    </div>
                    <div class="admin-customer-fact-row {{ $customer->phone ? '' : 'is-muted' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span>{{ $customer->phone ?: 'No phone number provided' }}</span>
                    </div>
                    <div class="admin-customer-fact-row is-muted">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <span>Joined {{ \Illuminate\Support\Carbon::parse($customer->created_at)->format('M j, Y') }}</span>
                    </div>
                </div>

                <div class="admin-customer-card-actions">
                    <a class="admin-customer-card-btn" href="{{ route('admin.customers.show', ['customer' => $customer->id]) }}">View profile</a>
                    <a class="admin-customer-card-btn is-subtle" href="{{ route('admin.messages.show', ['customer' => $customer->id]) }}">Messages</a>
                </div>
            </article>
        @empty
            <section class="admin-bookings-empty admin-customers-empty">
                <h2>No customers found</h2>
                <p>Try a different search term.</p>
            </section>
        @endforelse
    </section>
    <div class="admin-pagination">{{ $customers->links() }}</div>
</main>
@endsection
