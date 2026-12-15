@extends('layouts.public')

@php
    $nameField = $definition['name_field'];
    $isEditing = $item !== null;
@endphp

@section('title', ($isEditing ? 'Edit ' : 'Add ') . $definition['singular'])
@section('body_class', 'admin-workflow-page')

@section('content')
<main class="admin-content admin-workflow-content admin-inventory-form-shell">
    <header class="admin-requests-heading admin-inventory-form-header">
        <div>
            <span class="admin-eyebrow">CATALOG MANAGEMENT</span>
            <h1>{{ $isEditing ? 'Edit' : 'Add' }} {{ strtolower($definition['singular']) }}</h1>
            <p>Changes appear in the customer catalog immediately. Existing bookings are kept.</p>
        </div>
        <a class="admin-form-cancel" href="{{ route('admin.inventory.index', ['category' => $category]) }}">Back to {{ strtolower($definition['label']) }}</a>
    </header>

    @if ($errors->any())
        <p class="admin-request-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form class="admin-workflow-form admin-workflow-form-card admin-inventory-form-card" method="POST" enctype="multipart/form-data"
        action="{{ $isEditing ? route('admin.inventory.update', ['category' => $category, 'item' => $item->id]) : route('admin.inventory.store', ['category' => $category]) }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif
        <div class="admin-form-grid">
            <div class="admin-form-field {{ $category === 'rooms' ? '' : 'admin-form-wide' }}">
                <label for="{{ $nameField }}">Name</label>
                <input id="{{ $nameField }}" name="{{ $nameField }}" value="{{ old($nameField, $item?->{$nameField}) }}" maxlength="100" placeholder="e.g. {{ $category === 'rooms' ? 'Deluxe Ocean Room' : ($category === 'cottages' ? 'Family Bamboo Cottage' : 'Grand Pavilion Hall') }}" required>
                @error($nameField) <small>{{ $message }}</small> @enderror
            </div>
            @if ($category === 'rooms')
                @php
                    $selectedRoomType = old('room_type', $item?->room_type ?? 'Air Conditioned');
                @endphp
                <div class="admin-form-field">
                    <label for="room_type">Room type</label>
                    <select id="room_type" name="room_type" required>
                        <option value="Air Conditioned" @selected($selectedRoomType !== 'Regular')>Air Conditioned</option>
                        <option value="Regular" @selected($selectedRoomType === 'Regular')>Regular</option>
                    </select>
                    @error('room_type') <small>{{ $message }}</small> @enderror
                </div>
            @endif

            <div class="admin-form-wide admin-form-metrics">
                <div class="admin-form-field">
                    <label for="capacity">Guest capacity</label>
                    <input id="capacity" type="number" name="capacity" value="{{ old('capacity', $item?->capacity) }}" min="1" max="10000" placeholder="e.g. 4" required>
                    @error('capacity') <small>{{ $message }}</small> @enderror
                </div>
                <div class="admin-form-field">
                    <label for="price">Price per {{ $definition['price_unit'] }} (₱)</label>
                    <input id="price" type="number" name="price" value="{{ old('price', $item?->price) }}" min="0.01" step="0.01" placeholder="e.g. 3500" required>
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
            </div>

            <div class="admin-form-field admin-form-wide">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="5000" placeholder="Describe the space, highlights, and what guests can expect...">{{ old('description', $item?->description) }}</textarea>
                @error('description') <small>{{ $message }}</small> @enderror
            </div>
            @php
                $initialOffers = old('offers');
                if (! is_array($initialOffers)) {
                    $initialOffers = \App\Support\ResortInventory::parseOffers($item?->offers ?? null);
                }
            @endphp
            <div class="admin-form-field admin-form-wide" data-offers-editor>
                <label for="new-offer-input">Included offers &amp; perks</label>
                <div class="admin-offers-list" data-offers-list>
                    @foreach ($initialOffers as $offerLabel)
                        @if (trim((string) $offerLabel) !== '')
                            <span class="admin-offer-pill">
                                <input type="hidden" name="offers[]" value="{{ trim((string) $offerLabel) }}">
                                <span>{{ trim((string) $offerLabel) }}</span>
                                <button type="button" class="admin-offer-remove" data-remove-offer aria-label="Remove {{ trim((string) $offerLabel) }}">&times;</button>
                            </span>
                        @endif
                    @endforeach
                </div>
                <div class="admin-offer-add-row">
                    <input id="new-offer-input" type="text" maxlength="80" placeholder="Add an offer (e.g. Free Wi-Fi, Breakfast for 2, Pool Access)" data-offer-input>
                    <button class="admin-secondary-button admin-offer-add-btn" type="button" data-add-offer>+ Add offer</button>
                </div>
                <div class="admin-offer-presets" aria-label="Quick offer presets">
                    @foreach (['Free Wi-Fi', 'Pool Access', 'Breakfast Included', 'Private CR', 'Karaoke', 'Extra Bed'] as $presetOffer)
                        <button type="button" class="admin-offer-preset" data-preset-offer="{{ $presetOffer }}">+ {{ $presetOffer }}</button>
                    @endforeach
                </div>
                @error('offers') <small>{{ $message }}</small> @enderror
                @error('offers.*') <small>{{ $message }}</small> @enderror
            </div>
            <div class="admin-form-field admin-form-wide">
                <label for="image">Listing image (JPG, PNG, GIF, or WebP; up to 5 MB)</label>
                <div class="admin-image-upload-box">
                    <input id="image" class="admin-image-file-input" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-image-preview-input>
                    <div class="admin-image-preview-wrap" @if (! $item?->image) hidden @endif data-image-preview-wrap>
                        <img src="{{ $item?->image ? asset($item->image) : '' }}" alt="Listing preview" data-image-preview-img>
                    </div>
                </div>
                @if ($item?->image)
                    <p class="admin-form-hint">Current image: <a href="{{ asset($item->image) }}" target="_blank" rel="noopener">{{ $item->image }}</a></p>
                    <label class="admin-checkbox-label"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                @endif
                @error('image') <small>{{ $message }}</small> @enderror
            </div>
        </div>
        <div class="admin-form-actions">
            <a class="admin-form-cancel" href="{{ route('admin.inventory.index', ['category' => $category]) }}">Cancel</a>
            <button class="admin-primary-link admin-form-submit" type="submit">{{ $isEditing ? 'Save changes' : 'Add listing' }}</button>
        </div>
    </form>
</main>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const previewInput = document.querySelector('[data-image-preview-input]');
        const previewWrap = document.querySelector('[data-image-preview-wrap]');
        const previewImg = document.querySelector('[data-image-preview-img]');
        if (previewInput && previewWrap && previewImg) {
            previewInput.addEventListener('change', function () {
                const file = previewInput.files && previewInput.files[0];
                if (!file) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    if (e.target && typeof e.target.result === 'string') {
                        previewImg.src = e.target.result;
                        previewWrap.hidden = false;
                    }
                };
                reader.readAsDataURL(file);
            });
        }

        const editor = document.querySelector('[data-offers-editor]');
        if (!editor) {
            return;
        }
        const list = editor.querySelector('[data-offers-list]');
        const input = editor.querySelector('[data-offer-input]');
        const addBtn = editor.querySelector('[data-add-offer]');

        function hasOffer(label) {
            const lower = label.toLowerCase();
            return Array.from(list.querySelectorAll('input[name="offers[]"]')).some(function (el) {
                return el.value.trim().toLowerCase() === lower;
            });
        }

        function addOffer(rawValue) {
            const label = String(rawValue || '').trim();
            if (!label || hasOffer(label)) {
                return;
            }
            const pill = document.createElement('span');
            pill.className = 'admin-offer-pill';

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'offers[]';
            hidden.value = label;

            const text = document.createElement('span');
            text.textContent = label;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'admin-offer-remove';
            removeBtn.setAttribute('data-remove-offer', '');
            removeBtn.setAttribute('aria-label', 'Remove ' + label);
            removeBtn.textContent = '×';

            pill.appendChild(hidden);
            pill.appendChild(text);
            pill.appendChild(removeBtn);
            list.appendChild(pill);
        }

        list.addEventListener('click', function (event) {
            const removeBtn = event.target.closest('[data-remove-offer]');
            if (removeBtn) {
                removeBtn.closest('.admin-offer-pill')?.remove();
            }
        });

        addBtn.addEventListener('click', function () {
            addOffer(input.value);
            input.value = '';
            input.focus();
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                addOffer(input.value);
                input.value = '';
            }
        });

        editor.querySelectorAll('[data-preset-offer]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                addOffer(btn.dataset.presetOffer || '');
            });
        });
    });
</script>
@endsection
