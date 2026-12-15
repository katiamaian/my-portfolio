@extends('layouts.public')

@section('title', 'Customer Messages')
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">INBOX</span>
        <h1>Messages</h1>
        <p>Review guest inquiries, 24/7 bot transcripts, and reply to customer threads.</p>
    </header>

    @if ($threads->isEmpty())
        <section class="admin-bookings-empty">
            <h2>No conversations yet</h2>
            <p>Customer messages will appear in this inbox.</p>
        </section>
    @else
        <section class="admin-inbox-list" aria-label="Customer conversations">
            @foreach ($threads as $thread)
                <a class="admin-inbox-row {{ $thread->unread_count > 0 ? 'is-unread' : '' }}" href="{{ route('admin.messages.show', ['customer' => $thread->customer_id]) }}">
                    <span class="admin-inbox-avatar" aria-hidden="true">
                        @if ($thread->customer_photo)
                            <img src="{{ asset('storage/'.$thread->customer_photo) }}" alt="">
                        @else
                            {{ strtoupper(substr(trim((string) $thread->customer_name), 0, 1)) ?: 'G' }}
                        @endif
                    </span>
                    <div class="admin-inbox-body">
                        <div class="admin-inbox-top">
                            <strong>{{ $thread->customer_name }}</strong>
                            <span class="admin-inbox-email">{{ $thread->customer_email }}</span>
                        </div>
                        <p class="admin-inbox-preview">{{ $thread->last_message ? \Illuminate\Support\Str::limit($thread->last_message, 150) : 'No messages yet.' }}</p>
                    </div>
                    <div class="admin-inbox-meta">
                        @if ($thread->unread_count > 0)
                            <span class="admin-unread-pill">{{ $thread->unread_count }} new</span>
                        @endif
                        <time class="admin-inbox-time">{{ \Illuminate\Support\Carbon::parse($thread->last_activity)->format('M j, g:i A') }}</time>
                        <span class="admin-inbox-arrow" aria-hidden="true">&rarr;</span>
                    </div>
                </a>
            @endforeach
        </section>
    @endif
</main>
@endsection
