@extends('layouts.public')

@section('title', 'Edit Profile')

@section('content')
<main class="account-dashboard customer-profile-page" aria-label="Edit customer profile">
    <header class="account-dashboard-heading">
        <h1>Edit your profile</h1>
        <p>Update your contact details and profile photo.</p>
    </header>

    @if (session('status'))
        <p class="customer-profile-status" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <p class="customer-profile-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="account-dashboard-note customer-profile-card">
        <form class="customer-profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="customer-profile-photo-field">
                <div class="customer-profile-photo-preview">
                    @if ($user->profile_photo_path)
                        <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Current profile photo">
                    @else
                        <span aria-hidden="true">{{ strtoupper(substr(trim($user->name), 0, 1)) }}</span>
                    @endif
                </div>
                <div class="customer-profile-field">
                    <label for="profile_photo">Profile photo</label>
                    <input id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG, or WebP; maximum 2 MB.</small>
                    @error('profile_photo') <small class="customer-profile-field-error">{{ $message }}</small> @enderror
                </div>
            </div>

            <div class="customer-profile-field">
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required>
                @error('name') <small class="customer-profile-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="customer-profile-field">
                <label for="phone">Phone number</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel">
                @error('phone') <small class="customer-profile-field-error">{{ $message }}</small> @enderror
            </div>

            <div class="customer-profile-field">
                <label for="email">Email address</label>
                <input id="email" type="email" value="{{ $user->email }}" autocomplete="email" readonly>
                <small>Email changes aren’t available here.</small>
            </div>

            <div class="customer-profile-actions">
                <button class="submit-btn" type="submit">Save changes</button>
                <a href="{{ route('dashboard') }}">Cancel</a>
            </div>
        </form>
    </section>
</main>
@endsection
