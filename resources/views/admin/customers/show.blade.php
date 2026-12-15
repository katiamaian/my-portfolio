@extends('layouts.public')

@section('title', 'Customer Profile')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">CUSTOMER PROFILE</span>
        <h1>{{ $customer->name }}</h1>
        <p>Customer #{{ $customer->id }}</p>
        <div class="admin-chat-header-actions">
            <a class="admin-primary-link" href="{{ route('admin.messages.show', ['customer' => $customer->id]) }}">Open chat</a>
            <a class="admin-secondary-link" href="{{ route('admin.customers.index') }}">Back to customers</a>
        </div>
    </header>

    <section class="admin-workflow-card" aria-label="Customer details">
        <div class="customer-profile-photo-preview">
            @if ($customer->profile_photo_path)
                <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="{{ $customer->name }}'s profile photo">
            @else
                <span aria-hidden="true">{{ strtoupper(substr(trim($customer->name), 0, 1)) }}</span>
            @endif
        </div>
        <div class="admin-workflow-card-content">
            <h2>Contact information</h2>
            <p>Email: <a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></p>
            <p>Phone: {{ $customer->phone ?: 'No phone number provided' }}</p>
            <small class="admin-form-hint">Joined {{ $customer->created_at->format('M j, Y') }}</small>
        </div>
    </section>
</main>
@endsection
