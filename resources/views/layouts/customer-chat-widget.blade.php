@php
    $chatCustomer = auth()->check() && ! auth()->user()->isAdmin();
@endphp
<div
    class="customer-chat-widget"
    data-customer-chat-widget
    data-read-url="{{ $chatCustomer ? route('messages.read') : '' }}"
    data-guest-mode="{{ $chatCustomer ? 'false' : 'true' }}"
>
    <section class="customer-chat-panel" id="customer-chat-panel" aria-label="24/7 Resort Support Chat" hidden>
        <header class="customer-chat-widget-heading">
            <span class="customer-chat-widget-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5h-6l-4.5 4v-4h-.5A2.5 2.5 0 0 1 4 13.5z"></path></svg>
            </span>
            <span class="customer-chat-widget-title">
                <strong>Mitchell's Park</strong>
                <small>Front Desk &middot; EN / Tagalog</small>
            </span>
            @if ($chatCustomer)
                <a class="customer-chat-expand" href="{{ route('messages.index') }}" aria-label="Open full message history" title="Open message history">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-8 8M10 20H4v-6M4 20l8-8"></path></svg>
                </a>
            @endif
            <button class="customer-chat-close" type="button" data-chat-close aria-label="Close chat">&times;</button>
        </header>

        <div class="customer-chat-widget-thread" role="log" aria-live="polite" aria-relevant="additions text">
            @forelse ($customerChatMessages as $message)
                <article class="customer-chat-message {{ $message->sender_role === 'customer' ? 'is-customer' : 'is-admin' }}">
                    <span>{{ $message->sender_role === 'customer' ? 'You' : ($message->sender_role === 'bot' ? "Mitchell's Park Assistant (24/7)" : "Mitchell's Park team") }}</span>
                    <p>{{ $message->message }}</p>
                    <small>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('M j, g:i A') }}</small>
                </article>
            @empty
                <article class="customer-chat-message is-admin customer-chat-welcome">
                    <span>Mitchell's Park Front Desk</span>
                    <p>Hi! How can we help with rooms, cottages, rates, or your booking today? (Pwede ring magtanong sa Tagalog.)</p>
                </article>
            @endforelse
        </div>

        <div class="chatbot-chips" aria-label="Quick questions">
            <button class="chatbot-chip" type="button" data-chat-prompt="What are your room and cottage rates?">Room rates</button>
            <button class="chatbot-chip" type="button" data-chat-prompt="Magkano ang cottage?">Magkano cottage?</button>
            <button class="chatbot-chip" type="button" data-chat-prompt="Available ba bukas?">Available bukas?</button>
            <button class="chatbot-chip" type="button" data-chat-prompt="Paano mag-book at magbayad?">Paano mag-book?</button>
        </div>

        @if (session('status'))
            <p class="customer-chat-feedback" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->has('message'))
            <p class="customer-chat-feedback is-error" role="alert">{{ $errors->first('message') }}</p>
        @endif
        <p class="customer-chat-feedback is-error" data-chat-error role="alert" hidden></p>

        <form class="customer-chat-widget-form" method="POST" action="{{ $chatCustomer ? route('messages.store') : route('chatbot.ask') }}">
            @csrf
            <label class="visually-hidden" for="customer-chat-message">Type a message in English or Tagalog</label>
            <textarea id="customer-chat-message" name="message" rows="1" maxlength="5000" placeholder="Ask in English or Tagalog..." required>{{ old('message') }}</textarea>
            <button type="submit" aria-label="Send message">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21 3-7.2 18-3.5-7.3L3 10.2 21 3Zm-10.7 10.7L21 3"></path></svg>
            </button>
        </form>
    </section>

    <button class="customer-chat-launcher" type="button" aria-controls="customer-chat-panel" aria-expanded="false">
        <svg class="customer-chat-launcher-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5h-6l-4.5 4v-4h-.5A2.5 2.5 0 0 1 4 13.5z"></path></svg>
        <svg class="customer-chat-launcher-close" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
        <span>Chat 24/7</span>
    </button>
</div>
