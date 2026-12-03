@extends('layouts.public')

@section('title', 'Login')
@section('body_class', 'auth-page login-page')

@section('content')
<main class="form-container">
    <a class="auth-brand" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <h1>Mitchell's Park Login</h1>

    @if ($errors->any())
        <p class="auth-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <label>
            <input type="checkbox" name="remember" value="1">
            Remember me
        </label>
        <button class="submit-btn" type="submit">Login</button>
    </form>

    <div class="auth-divider"><span>or</span></div>
    <a class="google-signin-btn" href="{{ route('google.redirect') }}">
        <svg class="google-signin-icon" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#4285F4" d="M43.611 20.083H42V20H24v8h11.303c-.522 2.77-2.083 5.12-4.303 6.703v5.258h6.967C42.041 36.24 44 30.549 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            <path fill="#34A853" d="M24 44c5.4 0 9.917-1.787 13.223-4.839l-6.967-5.258C28.41 35.4 26.4 36 24 36c-5.167 0-9.544-3.49-11.1-8.178H5.702v5.419C8.99 39.3 16.12 44 24 44z"/>
            <path fill="#FBBC05" d="M12.9 27.822A12 12 0 0 1 12.25 24c0-1.326.227-2.61.65-3.822V14.76H5.702A19.96 19.96 0 0 0 4 24c0 3.24.775 6.307 2.143 9.019L12.9 27.822z"/>
            <path fill="#EA4335" d="M24 11.6c2.94 0 5.58 1.01 7.65 3.01l5.73-5.73C33.91 5.6 29.4 4 24 4 16.12 4 8.99 8.7 5.702 15.981l7.198 5.419C14.456 16.29 18.833 11.6 24 11.6z"/>
        </svg>
        <span>Continue with Google</span>
    </a>

    <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create Account</a></p>
</main>
@endsection
