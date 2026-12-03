@extends('layouts.public')

@section('title', 'Messages')
@section('body_class', 'customer-messages-page')

@section('content')
<main class="booking-history-main customer-messages-main">
    <header class="booking-history-heading">
        <span class="booking-history-eyebrow">CUSTOMER CARE</span>
        <h1>Messages</h1>
        <p>Send a message to the resort team. Replies are stored here; refresh to check for updates.</p>
    </header>

    @if (session('status'))
        <p class="booking-history-notice is-success" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="booking-history-notice is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="customer-chat-thread" aria-label="Conversation with the resort">
        @forelse ($messages as $message)
            <article class="customer-chat-message {{ $message->sender_role === 'customer' ? 'is-customer' : 'is-admin' }}">
                <span>{{ $message->sender_role === 'customer' ? 'You' : "Mitchell's Park team" }}</span>
                <p>{{ $message->message }}</p>
                <small>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('M j, Y g:i A') }}</small>
            </article>
        @empty
            <p>No messages yet. Send your question below to start a conversation.</p>
        @endforelse
    </section>

    <form class="booking-cancellation-form customer-message-form" method="POST" action="{{ route('messages.store') }}">
        @csrf
        <label for="message">Your message</label>
        <textarea id="message" name="message" rows="4" maxlength="5000" required>{{ old('message') }}</textarea>
        @error('message') <small class="booking-field-error">{{ $message }}</small> @enderror
        <button class="booking-history-browse" type="submit">Send message</button>
    </form>
</main>
@endsection
