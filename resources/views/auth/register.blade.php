@extends('layouts.public')

@section('title', 'Create Account')
@section('body_class', 'auth-page')

@section('content')
<main class="form-container">
    <a class="auth-brand" href="{{ route('home') }}">MITCHELL'S <span>PARK</span></a>
    <h1>Create Account</h1>

    @if ($errors->any())
        <ul class="auth-error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="form-group">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone number</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="submit-btn" type="submit">Create Account</button>
    </form>

    @include('auth.partials.google-button')

    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Login</a></p>
</main>
@endsection
