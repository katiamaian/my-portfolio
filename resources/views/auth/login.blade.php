@extends('layouts.public')

@section('title', 'Login')
@section('body_class', 'auth-page login-page')

@section('content')
<main class="form-container">
    <a class="auth-brand" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <h1>Mitchell's Park Login</h1>

    @if (session('status'))
        <p class="auth-status" role="status">{{ session('status') }}</p>
    @endif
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
        <div class="auth-meta-row">
            <label class="auth-remember">
                <input type="checkbox" name="remember" value="1">
                <span>Remember me</span>
            </label>
            <a class="auth-forgot-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="submit-btn" type="submit">Login</button>
    </form>

    @include('auth.partials.google-button')

    <p class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create Account</a></p>
</main>
@endsection
