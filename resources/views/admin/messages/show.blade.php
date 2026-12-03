@extends('layouts.public')

@section('title', 'Messages with ' . $customer->name)
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading admin-chat-page-heading">
        <div class="admin-chat-contact">
            <span class="admin-chat-avatar" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                </svg>
            </span>
            <div class="admin-chat-contact-details">
                <span class="admin-eyebrow">CUSTOMER THREAD</span>
                <h1>{{ $customer->name }}</h1>
                <p>{{ $customer->email }}</p>
            </div>
        </div>
        <a class="admin-secondary-link" href="{{ route('admin.messages.index') }}">Back to inbox</a>
    </header>

    @if (session('status'))
        <p class="admin-request-flash" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="admin-chat-thread" aria-label="Conversation">
        @forelse ($messages as $message)
            <article class="admin-chat-message {{ $message->sender_role === 'admin' ? 'is-admin' : 'is-customer' }}">
                <span>{{ $message->sender_role === 'admin' ? 'Resort team' : $customer->name }}</span>
                <p>{{ $message->message }}</p>
                <small>{{ \Illuminate\Support\Carbon::parse($message->created_at)->format('M j, Y g:i A') }}</small>
            </article>
        @empty
            <p class="admin-form-hint">No messages in this thread yet.</p>
        @endforelse
    </section>

    <form class="admin-workflow-form admin-chat-reply" method="POST" action="{{ route('admin.messages.store', ['customer' => $customer->id]) }}">
        @csrf
        <div class="admin-form-field">
            <label for="message">Reply</label>
            <textarea id="message" name="message" rows="4" maxlength="5000" placeholder="Write your reply..." required>{{ old('message') }}</textarea>
            @error('message') <small>{{ $message }}</small> @enderror
        </div>
        <button class="admin-primary-link" type="submit">Send reply</button>
    </form>
</main>
@endsection
