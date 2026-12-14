@extends('layouts.public')

@section('title', 'Online Booking')

@section('content')
<main class="account-dashboard">
    <header class="account-dashboard-heading">
        <span class="guest-catalog-eyebrow">PLAN YOUR VISIT</span>
        <h1>Online booking</h1>
        <p>Choose a category, review its details, and send a booking request.</p>
    </header>

    <section class="account-dashboard-grid is-three" aria-label="Book a resort stay or event">
        @foreach ($categories as $slug => $definition)
            <a class="account-dashboard-card" href="{{ route($slug) }}">
                <span class="account-dashboard-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h2>{{ $definition['label'] }}</h2>
                <p>Browse {{ strtolower($definition['label']) }}, check details, and choose an available option.</p>
                <span class="account-dashboard-link">Browse {{ strtolower($definition['label']) }} <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </section>

    <section class="account-dashboard-note">
        <span class="account-dashboard-number">HOW IT WORKS</span>
        <h2>What happens next?</h2>
        <p>Select your dates, upload your payment screenshot and reference number, and submit your request. Resort staff will verify your payment and confirm your reservation—track updates in My Bookings or message us anytime.</p>
    </section>
</main>
@endsection
