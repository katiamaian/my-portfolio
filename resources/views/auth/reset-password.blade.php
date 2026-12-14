@extends('layouts.public')

@section('title', 'Reset Password')
@section('body_class', 'auth-page')

@section('content')
<main class="form-container">
    <a class="auth-brand" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <h1>Reset Password</h1>

    @if ($errors->any())
        <p class="auth-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="submit-btn" type="submit">Reset Password</button>
    </form>

    <p class="auth-switch"><a href="{{ route('login') }}">Back to Login</a></p>
</main>
@endsection
