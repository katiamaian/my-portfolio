@extends('layouts.public')

@section('title', 'Forgot Password')
@section('body_class', 'auth-page')

@section('content')
<main class="form-container">
    <a class="auth-brand" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <h1>Forgot Password</h1>
    <p class="auth-subtitle">Enter your account email and we will send you a password reset link.</p>

    @if (session('status'))
        <p class="auth-status" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="auth-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <button class="submit-btn" type="submit">Send Reset Link</button>
    </form>

    <p class="auth-switch">Remembered your password? <a href="{{ route('login') }}">Back to Login</a></p>
</main>
@endsection
