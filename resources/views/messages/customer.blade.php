@extends('layouts.public')

@section('title', 'Messages')
@section('body_class', 'customer-messages-page')

@section('content')
<main class="booking-history-main customer-messages-main">
    <header class="booking-history-heading">
        <span class="booking-history-eyebrow">CUSTOMER CARE</span>
        <h1>Messages</h1>
        <p>Chat 24/7 in English or Tagalog for instant answers on rates, availability, and bookings. Our resort team can also reply here.</p>
    </header>

    @if (session('status'))
        <p class="booking-history-notice is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="booking-history-notice is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="customer-chat-shell">
        <div class="customer-chat-shell-header">
            <div class="customer-chat-shell-brand">
                <span class="customer-chat-shell-avatar" aria-hidden="true">MP</span>
                <div>
                    <strong>Mitchell's Park Support</strong>
                    <small>Instant 24/7 Assistant &amp; Resort Front Desk</small>
                </div>
            </div>
            <span class="customer-chat-shell-status">
                <span class="customer-chat-shell-dot" aria-hidden="true"></span>
                Online 24/7
            </span>
        </div>

        <section class="customer-chat-thread" aria-label="Conversation with the resort" data-customer-chat-thread>
            @forelse ($messages as $message)
                <article class="customer-chat-message {{ $message->sender_role === 'customer' ? 'is-customer' : 'is-admin' }}">
                    <span>{{ $message->sender_role === 'customer' ? 'You' : ($message->sender_role === 'bot' ? "Mitchell's Park Assistant (24/7)" : "Mitchell's Park team") }}</span>
                    <p>{{ $message->message }}</p>
                    <small>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('M j, Y g:i A') }}</small>
                </article>
            @empty
                <div class="customer-chat-empty">
                    <strong>Start a conversation</strong>
                    <p>Ask in English or Tagalog about room availability, cottage rates, amenities, or your booking.</p>
                </div>
            @endforelse
        </section>

        <form class="customer-message-form" method="POST" action="{{ route('messages.store') }}">
            @csrf
            <div class="customer-message-composer">
                <label class="visually-hidden" for="message">Your message</label>
                <textarea
                    id="message"
                    name="message"
                    rows="1"
                    maxlength="5000"
                    placeholder="Write a message in English or Tagalog..."
                    required
                >{{ old('message') }}</textarea>
                <button class="customer-message-send" type="submit">
                    <span>Send</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7.2 18-3.5-7.3L3 10.2 21 3Zm-10.7 10.7L21 3"></path></svg>
                </button>
            </div>
            @error('message') <small class="booking-field-error">{{ $message }}</small> @enderror
        </form>
    </div>

    <script>
        (function () {
            var thread = document.querySelector("[data-customer-chat-thread]");
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
            }
        })();
    </script>
</main>
@endsection
