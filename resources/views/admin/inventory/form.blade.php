@extends('layouts.public')

@php
    $nameField = $definition['name_field'];
    $isEditing = $item !== null;
@endphp

@section('title', ($isEditing ? 'Edit ' : 'Add ') . $definition['singular'])
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content">
    <header class="admin-page-heading">
        <span class="admin-eyebrow">CATALOG MANAGEMENT</span>
        <h1>{{ $isEditing ? 'Edit' : 'Add' }} {{ strtolower($definition['singular']) }}</h1>
        <p>Changes appear in the customer catalog immediately. Existing bookings are kept.</p>
    </header>

    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form class="admin-workflow-form" method="POST" enctype="multipart/form-data"
        action="{{ $isEditing ? route('admin.inventory.update', ['category' => $category, 'item' => $item->id]) : route('admin.inventory.store', ['category' => $category]) }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif
        <div class="admin-form-grid">
            <div class="admin-form-field admin-form-wide">
                <label for="{{ $nameField }}">Name</label>
                <input id="{{ $nameField }}" name="{{ $nameField }}" value="{{ old($nameField, $item?->{$nameField}) }}" maxlength="100" required>
                @error($nameField) <small>{{ $message }}</small> @enderror
            </div>
            @if ($category === 'rooms')
                <div class="admin-form-field">
                    <label for="room_type">Room type</label>
                    <input id="room_type" name="room_type" value="{{ old('room_type', $item?->room_type) }}" maxlength="50" required>
                    @error('room_type') <small>{{ $message }}</small> @enderror
                </div>
            @endif
            <div class="admin-form-field">
                <label for="capacity">Guest capacity</label>
                <input id="capacity" type="number" name="capacity" value="{{ old('capacity', $item?->capacity) }}" min="1" max="10000" required>
                @error('capacity') <small>{{ $message }}</small> @enderror
            </div>
            <div class="admin-form-field">
                <label for="price">Price per {{ $definition['price_unit'] }} (₱)</label>
                <input id="price" type="number" name="price" value="{{ old('price', $item?->price) }}" min="0.01" step="0.01" required>
                @error('price') <small>{{ $message }}</small> @enderror
            </div>
            <div class="admin-form-field">
                <label for="status">Availability</label>
                <select id="status" name="status" required>
                    <option value="available" @selected(old('status', $item?->status ?? 'available') === 'available')>Available</option>
                    <option value="maintenance" @selected(old('status', $item?->status) === 'maintenance')>Maintenance</option>
                </select>
                @error('status') <small>{{ $message }}</small> @enderror
            </div>
            <div class="admin-form-field admin-form-wide">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5" maxlength="5000">{{ old('description', $item?->description) }}</textarea>
                @error('description') <small>{{ $message }}</small> @enderror
            </div>
            <div class="admin-form-field admin-form-wide">
                <label for="image">Listing image (JPG, PNG, GIF, or WebP; up to 5 MB)</label>
                <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                @if ($item?->image)
                    <p class="admin-form-hint">Current image: <a href="{{ asset($item->image) }}" target="_blank" rel="noopener">{{ $item->image }}</a></p>
                    <label class="admin-checkbox-label"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                @endif
                @error('image') <small>{{ $message }}</small> @enderror
            </div>
        </div>
        <div class="admin-form-actions">
            <button class="admin-primary-link" type="submit">{{ $isEditing ? 'Save changes' : 'Add listing' }}</button>
            <a class="admin-secondary-link" href="{{ route('admin.inventory.index', ['category' => $category]) }}">Cancel</a>
        </div>
    </form>
</main>
@endsection
