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

            @php
                $defaultRules = $item ? \App\Support\StayDurationCalculator::pricingRules($item) : [
                    'hourly_rate' => '',
                    'daily_rate' => '',
                    'overnight_rate' => '',
                    'additional_charge' => '0',
                    'min_hours' => 1,
                    'max_hours' => 72,
                    'min_days' => 1,
                    'max_days' => 60,
                    'cleaning_buffer_minutes' => 0,
                ];
            @endphp

            <div class="admin-form-wide admin-form-metrics">
                <div class="admin-form-field">
                    <label for="capacity">Guest capacity</label>
                    <input id="capacity" type="number" name="capacity" value="{{ old('capacity', $item?->capacity) }}" min="1" max="10000" placeholder="e.g. 4" required>
                    @error('capacity') <small>{{ $message }}</small> @enderror
                </div>
                <div class="admin-form-field">
                    <label for="daily_rate">Daily rate (₱ / day)</label>
                    <input id="daily_rate" type="number" name="daily_rate" value="{{ old('daily_rate', old('price', $item ? $defaultRules['daily_rate'] : '')) }}" min="0.01" step="0.01" placeholder="e.g. 3500" required>
                    @error('daily_rate') <small>{{ $message }}</small> @enderror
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

            <div class="admin-form-wide admin-pricing-rules-box">
                <span class="admin-panel-eyebrow">FLEXIBLE STAY PRICING &amp; DURATION RULES</span>
                <div class="admin-form-metrics">
                    <div class="admin-form-field">
                        <label for="hourly_rate">Hourly rate (₱ / hour)</label>
                        <input id="hourly_rate" type="number" name="hourly_rate" value="{{ old('hourly_rate', $defaultRules['hourly_rate']) }}" min="0.01" step="0.01" placeholder="Auto fair profit (~daily/15)">
                        <small class="admin-form-hint">Must not exceed daily rate; leave blank for fair default.</small>
                        @error('hourly_rate') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field">
                        <label for="overnight_rate">Optional overnight rate (₱ / 1 day)</label>
                        <input id="overnight_rate" type="number" name="overnight_rate" value="{{ old('overnight_rate', $defaultRules['overnight_rate']) }}" min="0.01" step="0.01" placeholder="Optional">
                        @error('overnight_rate') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field">
                        <label for="additional_charge">Additional charges (₱)</label>
                        <input id="additional_charge" type="number" name="additional_charge" value="{{ old('additional_charge', $defaultRules['additional_charge']) }}" min="0" step="0.01" placeholder="0.00">
                        @error('additional_charge') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
                <div class="admin-form-metrics">
                    <div class="admin-form-field">
                        <label for="min_hours">Min hourly stay (hrs)</label>
                        <input id="min_hours" type="number" name="min_hours" value="{{ old('min_hours', $defaultRules['min_hours']) }}" min="1" max="720" required>
                        @error('min_hours') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field">
                        <label for="max_hours">Max hourly stay (hrs)</label>
                        <input id="max_hours" type="number" name="max_hours" value="{{ old('max_hours', $defaultRules['max_hours']) }}" min="1" max="720" required>
                        @error('max_hours') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field">
                        <label for="min_days">Min daily stay (days)</label>
                        <input id="min_days" type="number" name="min_days" value="{{ old('min_days', $defaultRules['min_days']) }}" min="1" max="365" required>
                        @error('min_days') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
                <div class="admin-form-metrics">
                    <div class="admin-form-field">
                        <label for="max_days">Max daily stay (days)</label>
                        <input id="max_days" type="number" name="max_days" value="{{ old('max_days', $defaultRules['max_days']) }}" min="1" max="365" required>
                        @error('max_days') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field">
                        <label for="cleaning_buffer_minutes">Cleaning / prep buffer (mins)</label>
                        <input id="cleaning_buffer_minutes" type="number" name="cleaning_buffer_minutes" value="{{ old('cleaning_buffer_minutes', $defaultRules['cleaning_buffer_minutes']) }}" min="0" max="1440">
                        @error('cleaning_buffer_minutes') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="admin-form-field"></div>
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
                <label for="image">Cover photo (main card image · JPG, PNG, GIF, or WebP; up to 5 MB)</label>
                <div class="admin-image-upload-box">
                    <input id="image" class="admin-image-file-input" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-image-preview-input>
                    <div class="admin-image-preview-wrap" @if (! $item?->image) hidden @endif data-image-preview-wrap>
                        <img src="{{ $item?->image ? asset($item->image) : '' }}" alt="Listing cover preview" data-image-preview-img>
                    </div>
                </div>
                @if ($item?->image)
                    <p class="admin-form-hint">Current cover: <a href="{{ asset($item->image) }}" target="_blank" rel="noopener">{{ $item->image }}</a></p>
                    <label class="admin-checkbox-label"><input type="checkbox" name="remove_image" value="1"> Remove current cover photo</label>
                @endif
                @error('image') <small>{{ $message }}</small> @enderror
            </div>

            @php
                $existingGallery = \App\Support\ResortInventory::parseGalleryImages($item?->gallery_images ?? null);
                $maxGallery = \App\Support\ResortInventory::MAX_GALLERY_IMAGES;
                $remainingGallerySlots = max(0, $maxGallery - count($existingGallery));
            @endphp
            <div class="admin-form-field admin-form-wide admin-gallery-field" data-gallery-editor data-max-slots="{{ $remainingGallerySlots }}">
                <div class="admin-gallery-header">
                    <div>
                        <label for="gallery_images">Gallery photos</label>
                        <p class="admin-form-hint">Add extra angles like bed, bathroom, veranda, or pool view (up to {{ $maxGallery }} extra photos).</p>
                    </div>
                    <span class="admin-gallery-slot-pill" data-gallery-slot-pill>{{ count($existingGallery) }} / {{ $maxGallery }} added</span>
                </div>

                @if ($existingGallery !== [])
                    <div class="admin-gallery-grid" aria-label="Current gallery photos">
                        @foreach ($existingGallery as $galleryIndex => $galleryPath)
                            <div class="admin-gallery-item" data-existing-gallery-item>
                                <a class="admin-gallery-thumb" href="{{ asset($galleryPath) }}" target="_blank" rel="noopener" title="Open full image">
                                    <img src="{{ asset($galleryPath) }}" alt="Gallery photo {{ $galleryIndex + 1 }}">
                                    <span class="admin-gallery-state-badge" data-gallery-state-badge hidden></span>
                                </a>
                                <div class="admin-gallery-item-actions">
                                    <label class="admin-gallery-action-btn is-cover" data-gallery-cover-label>
                                        <input type="radio" name="make_cover_image" value="{{ $galleryPath }}" data-gallery-cover-radio>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 16.9 6.6 19.8l1-6.1-4.4-4.3 6.1-.9L12 3z" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/></svg>
                                        <span data-cover-text>Set cover</span>
                                    </label>
                                    <label class="admin-gallery-action-btn is-remove" data-gallery-remove-label>
                                        <input type="checkbox" name="remove_gallery_images[]" value="{{ $galleryPath }}" data-gallery-remove-check>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v5M14 11v5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span data-remove-text>Remove</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="admin-gallery-dropzone" data-gallery-dropzone>
                    <input
                        id="gallery_images"
                        class="admin-gallery-file-native"
                        type="file"
                        name="gallery_images[]"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                        multiple
                        data-gallery-preview-input
                    >
                    <label for="gallery_images" class="admin-gallery-dropzone-trigger">
                        <span class="admin-gallery-dropzone-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="9" cy="10" r="1.5" fill="currentColor"/><path d="M21 15l-4.5-4.5L9 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="admin-gallery-dropzone-copy">
                            <strong>Upload gallery photos</strong>
                            <small>
                                @if ($remainingGallerySlots > 0)
                                    Drag &amp; drop or tap to browse · Up to {{ $remainingGallerySlots }} more (JPG, PNG, WebP · 5 MB max)
                                @else
                                    Gallery is full ({{ $maxGallery }}/{{ $maxGallery }}). Remove a photo above to upload another.
                                @endif
                            </small>
                        </span>
                        <span class="admin-gallery-browse-pill">Choose photos</span>
                    </label>

                    <div class="admin-gallery-pending" data-gallery-pending hidden>
                        <div class="admin-gallery-pending-bar">
                            <span data-gallery-selection-note></span>
                            <button type="button" class="admin-gallery-clear-btn" data-gallery-control data-gallery-clear>Clear selection</button>
                        </div>
                        <div class="admin-gallery-preview-grid" data-gallery-preview-grid></div>
                    </div>
                </div>
                @error('gallery_images') <small>{{ $message }}</small> @enderror
                @error('gallery_images.*') <small>{{ $message }}</small> @enderror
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

        const galleryDropzone = document.querySelector('[data-gallery-dropzone]');
        const galleryInput = document.querySelector('[data-gallery-preview-input]');
        const galleryPending = document.querySelector('[data-gallery-pending]');
        const galleryGrid = document.querySelector('[data-gallery-preview-grid]');
        const galleryNote = document.querySelector('[data-gallery-selection-note]');
        const galleryClearBtn = document.querySelector('[data-gallery-clear]');

        function formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        function renderGallerySelection() {
            if (!galleryInput || !galleryGrid || !galleryPending) return;
            galleryGrid.innerHTML = '';
            const files = Array.from(galleryInput.files || []);
            if (files.length === 0) {
                galleryPending.hidden = true;
                return;
            }
            if (galleryNote) {
                galleryNote.textContent = files.length + ' new ' + (files.length === 1 ? 'photo' : 'photos') + ' ready to save';
            }
            galleryPending.hidden = false;
            files.forEach(function (file, idx) {
                const card = document.createElement('div');
                card.className = 'admin-gallery-preview-card';
                const img = document.createElement('img');
                img.alt = 'New gallery photo ' + (idx + 1);
                const meta = document.createElement('div');
                meta.className = 'admin-gallery-preview-meta';
                const cap = document.createElement('span');
                cap.textContent = file.name;
                const size = document.createElement('small');
                size.textContent = formatBytes(file.size);
                meta.appendChild(cap);
                meta.appendChild(size);
                card.appendChild(img);
                card.appendChild(meta);
                galleryGrid.appendChild(card);

                const reader = new FileReader();
                reader.onload = function (e) {
                    if (e.target && typeof e.target.result === 'string') {
                        img.src = e.target.result;
                    }
                };
                reader.readAsDataURL(file);
            });
        }

        if (galleryInput) {
            galleryInput.addEventListener('change', renderGallerySelection);
        }

        if (galleryClearBtn && galleryInput) {
            galleryClearBtn.addEventListener('click', function () {
                galleryInput.value = '';
                renderGallerySelection();
            });
        }

        if (galleryDropzone && galleryInput) {
            ['dragenter', 'dragover'].forEach(function (evtName) {
                galleryDropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    galleryDropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (evtName) {
                galleryDropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    galleryDropzone.classList.remove('is-dragover');
                });
            });
            galleryDropzone.addEventListener('drop', function (e) {
                const dropped = e.dataTransfer && e.dataTransfer.files;
                if (dropped && dropped.length > 0 && typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    Array.from(dropped).forEach(function (file) {
                        if (file.type && file.type.startsWith('image/')) {
                            dt.items.add(file);
                        }
                    });
                    if (dt.files.length > 0) {
                        galleryInput.files = dt.files;
                        renderGallerySelection();
                    }
                }
            });
        }

        const existingGalleryItems = Array.from(document.querySelectorAll('[data-existing-gallery-item]'));
        function syncExistingGalleryStates() {
            existingGalleryItems.forEach(function (itemEl) {
                const removeCheck = itemEl.querySelector('[data-gallery-remove-check]');
                const coverRadio = itemEl.querySelector('[data-gallery-cover-radio]');
                const badge = itemEl.querySelector('[data-gallery-state-badge]');
                const coverText = itemEl.querySelector('[data-cover-text]');
                const removeText = itemEl.querySelector('[data-remove-text]');

                const isRemoving = Boolean(removeCheck && removeCheck.checked);
                const isNewCover = Boolean(coverRadio && coverRadio.checked);

                itemEl.classList.toggle('is-marked-remove', isRemoving);
                itemEl.classList.toggle('is-selected-cover', isNewCover);

                if (coverText) coverText.textContent = isNewCover ? 'New cover' : 'Set cover';
                if (removeText) removeText.textContent = isRemoving ? 'Undo' : 'Remove';

                if (badge) {
                    if (isRemoving) {
                        badge.textContent = 'Will remove';
                        badge.className = 'admin-gallery-state-badge is-remove';
                        badge.hidden = false;
                    } else if (isNewCover) {
                        badge.textContent = 'New cover';
                        badge.className = 'admin-gallery-state-badge is-cover';
                        badge.hidden = false;
                    } else {
                        badge.hidden = true;
                    }
                }
            });
        }

        existingGalleryItems.forEach(function (itemEl) {
            const removeCheck = itemEl.querySelector('[data-gallery-remove-check]');
            const coverRadio = itemEl.querySelector('[data-gallery-cover-radio]');
            const coverLabel = itemEl.querySelector('[data-gallery-cover-label]');

            if (removeCheck) {
                removeCheck.addEventListener('change', function () {
                    if (removeCheck.checked && coverRadio) {
                        coverRadio.checked = false;
                    }
                    syncExistingGalleryStates();
                });
            }
            if (coverLabel && coverRadio) {
                coverLabel.addEventListener('click', function (e) {
                    if (coverRadio.checked) {
                        e.preventDefault();
                        coverRadio.checked = false;
                        syncExistingGalleryStates();
                    }
                });
                coverRadio.addEventListener('change', function () {
                    if (coverRadio.checked && removeCheck) {
                        removeCheck.checked = false;
                    }
                    syncExistingGalleryStates();
                });
            }
        });
        syncExistingGalleryStates();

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
