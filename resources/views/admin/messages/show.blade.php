@extends('layouts.public')

@section('title', 'Messages with ' . $customer->name)
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-requests-heading">
        <div>
            <span class="admin-eyebrow">CUSTOMER THREAD</span>
            <h1>Messages</h1>
            <p>Review customer questions and 24/7 assistant replies, or respond directly from the resort front desk.</p>
        </div>
    </header>

    @if (session('status'))
        <p class="admin-request-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="customer-chat-shell admin-chat-shell">
        <div class="customer-chat-shell-header">
            <div class="customer-chat-shell-brand">
                <span class="customer-chat-shell-avatar admin-chat-avatar" aria-hidden="true">
                    @if ($customer->profile_photo_path)
                        <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="{{ $customer->name }}">
                    @else
                        {{ strtoupper(substr(trim((string) $customer->name), 0, 1)) ?: 'G' }}
                    @endif
                </span>
                <div>
                    <strong>{{ $customer->name }}</strong>
                    <small>{{ $customer->email }}</small>
                </div>
            </div>
            <div class="admin-chat-shell-actions">
                <a class="admin-chat-shell-link" href="{{ route('admin.customers.show', ['customer' => $customer->id]) }}">View profile</a>
                <a class="admin-chat-shell-link" href="{{ route('admin.messages.index') }}">Back to inbox</a>
            </div>
        </div>

        <section class="admin-chat-thread" aria-label="Conversation" data-admin-chat-thread>
            @forelse ($messages as $message)
                <article class="admin-chat-message {{ in_array($message->sender_role, ['admin', 'bot'], true) ? 'is-admin' : 'is-customer' }}">
                    <span>{{ $message->sender_role === 'admin' ? 'Resort team' : ($message->sender_role === 'bot' ? "Mitchell's Park Assistant (24/7)" : $customer->name) }}</span>
                    <p>{{ $message->message }}</p>
                    <small>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('M j, Y g:i A') }}</small>
                </article>
            @empty
                <div class="customer-chat-empty">
                    <strong>No messages yet</strong>
                    <p>Send a message below to start replying to {{ $customer->name }}.</p>
                </div>
            @endforelse
        </section>

        <form class="customer-message-form admin-chat-reply" method="POST" action="{{ route('admin.messages.store', ['customer' => $customer->id]) }}">
            @csrf
            <div class="customer-message-composer">
                <label class="visually-hidden" for="message">Reply</label>
                <textarea
                    id="message"
                    name="message"
                    rows="1"
                    maxlength="5000"
                    placeholder="Write your reply to {{ $customer->name }}..."
                    required
                >{{ old('message') }}</textarea>
                <button class="customer-message-send" type="submit">
                    <span>Send reply</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7.2 18-3.5-7.3L3 10.2 21 3Zm-10.7 10.7L21 3"></path></svg>
                </button>
            </div>
            @error('message') <small class="booking-field-error">{{ $message }}</small> @enderror
        </form>
    </div>

    <script>
        (function () {
            var thread = document.querySelector("[data-admin-chat-thread]");
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
            }
        })();
    </script>
</main>
@endsection
