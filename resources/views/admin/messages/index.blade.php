@extends('layouts.public')

@section('title', 'Customer Messages')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">CUSTOMER CARE</span>
        <h1>Messages</h1>
        <p>Stored customer conversations. This inbox is not live chat; refresh to see new messages.</p>
    </header>

    @forelse ($threads as $thread)
        <a class="admin-workflow-card admin-message-thread-link" href="{{ route('admin.messages.show', ['customer' => $thread->customer_id]) }}">
            <div class="admin-workflow-card-content">
                <div class="admin-workflow-card-heading">
                    <div>
                        <span class="admin-booking-kind">{{ $thread->customer_email }}</span>
                        <h2>{{ $thread->customer_name }}</h2>
                    </div>
                    @if ($thread->unread_count > 0)
                        <span class="admin-unread-count">{{ $thread->unread_count }} new</span>
                    @endif
                </div>
                <p>{{ $thread->last_message ? \Illuminate\Support\Str::limit($thread->last_message, 180) : 'No messages yet.' }}</p>
                <small class="admin-form-hint">Last activity {{ \Illuminate\Support\Carbon::parse($thread->last_activity)->format('M j, Y g:i A') }}</small>
            </div>
        </a>
    @empty
        <section class="admin-bookings-empty"><h2>No conversations yet</h2><p>Customer messages will appear in this inbox.</p></section>
    @endforelse
</main>
@endsection
