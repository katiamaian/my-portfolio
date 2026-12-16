@extends('layouts.public')

@php
    $name = $item->{$definition['name_field']};
    $isEvent = $category === 'events';
    $manilaNow = \Illuminate\Support\Carbon::now($timezone);
    $preferredHour = $isEvent ? 9 : 14;
    $suggestedStart = $manilaNow->copy()->setTime($preferredHour, 0, 0);
    if ($suggestedStart->lte($manilaNow)) {
        $suggestedStart = $manilaNow->hour < 23
            ? $manilaNow->copy()->addHour()->startOfHour()
            : $manilaNow->copy()->addDay()->setTime($preferredHour, 0, 0);
    }
    $defaultDate = old('check_in', $suggestedStart->toDateString());
    $defaultTime = old('start_time', $suggestedStart->format('H:i'));
    $defaultDurationType = old('duration_type', $isEvent ? 'hourly' : 'daily');
    $defaultDurationValue = old('duration_value', $defaultDurationType === 'hourly' ? max($pricingRules['min_hours'], 3) : max($pricingRules['min_days'], 1));
@endphp

@section('title', 'Book ' . $name)
@section('body_class', 'guest-catalog booking-page')

@section('content')
<main class="booking-main">
    <a class="booking-back-link" href="{{ route('inventory.show', ['category' => $category, 'item' => $item->id]) }}">&larr; Back to details</a>
    <header class="booking-heading">
        <span class="booking-eyebrow">FLEXIBLE BOOKING REQUEST</span>
        <h1>Request this <em>{{ strtolower($definition['singular']) }}</em></h1>
        <p>Choose your check-in date, start time, and exact hourly or multi-day stay duration. Availability, checkout schedule, and total price update live.</p>
    </header>

    <div class="booking-layout">
        <aside class="booking-summary">
            <div class="booking-summary-photo">
                @if ($item->image)
                    <img src="{{ asset($item->image) }}" alt="{{ $name }}">
                @else
                    <span aria-hidden="true">⌂</span>
                @endif
                <span class="booking-summary-tag">{{ $definition['singular'] }}</span>
            </div>
            <div class="booking-summary-content">
                <span class="booking-summary-label">YOUR SELECTION</span>
                <h2>{{ $name }}</h2>
                <p class="booking-summary-description">{{ $item->description ?: 'More information about this option is available from the resort.' }}</p>
                <div class="booking-summary-facts">
                    <span>Up to {{ $item->capacity }} guests</span>
                    <strong>₱{{ number_format($pricingRules['daily_rate'], 2) }}<small> / day</small></strong>
                </div>

                <dl class="flex-pricing-summary-list">
                    <div>
                        <dt>Hourly Rate</dt>
                        <dd>₱{{ number_format($pricingRules['hourly_rate'], 2) }} / hr</dd>
                    </div>
                    <div>
                        <dt>Daily Rate</dt>
                        <dd>₱{{ number_format($pricingRules['daily_rate'], 2) }} / day</dd>
                    </div>
                    @if ($pricingRules['overnight_rate'] !== null)
                        <div>
                            <dt>Overnight Rate (1 day)</dt>
                            <dd>₱{{ number_format($pricingRules['overnight_rate'], 2) }}</dd>
                        </div>
                    @endif
                    @if ($pricingRules['additional_charge'] > 0)
                        <div>
                            <dt>Additional Charges</dt>
                            <dd>₱{{ number_format($pricingRules['additional_charge'], 2) }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Hourly Range</dt>
                        <dd>{{ $pricingRules['min_hours'] }}–{{ $pricingRules['max_hours'] }} hrs</dd>
                    </div>
                    <div>
                        <dt>Daily Range</dt>
                        <dd>{{ $pricingRules['min_days'] }}–{{ $pricingRules['max_days'] }} days</dd>
                    </div>
                    @if ($pricingRules['cleaning_buffer_minutes'] > 0)
                        <div>
                            <dt>Prep / Cleaning Buffer</dt>
                            <dd>{{ $pricingRules['cleaning_buffer_minutes'] }} mins</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </aside>

        <section class="booking-form-card" aria-labelledby="booking-form-title">
            <div class="booking-form-heading">
                <span class="booking-step">01</span>
                <div>
                    <h2 id="booking-form-title">Select facility, duration &amp; payment</h2>
                    <p>Timezone: {{ $timezone }} · Final price and double-booking checks are verified on the server.</p>
                </div>
            </div>

            @if ($errors->any())
                <p class="booking-history-notice is-error" role="alert">{{ $errors->first() }}</p>
            @endif

            <form
                method="POST"
                action="{{ route('booking.store', ['category' => $category, 'item' => $item->id]) }}"
                class="booking-form"
                enctype="multipart/form-data"
                data-booking-payment-form
                data-availability-url="{{ route('booking.availability-check') }}"
                data-category="{{ $category }}"
                data-item-id="{{ $item->id }}"
                data-hourly-rate="{{ number_format($pricingRules['hourly_rate'], 2, '.', '') }}"
                data-daily-rate="{{ number_format($pricingRules['daily_rate'], 2, '.', '') }}"
                data-overnight-rate="{{ $pricingRules['overnight_rate'] !== null ? number_format($pricingRules['overnight_rate'], 2, '.', '') : '' }}"
                data-additional-charge="{{ number_format($pricingRules['additional_charge'], 2, '.', '') }}"
                data-min-hours="{{ $pricingRules['min_hours'] }}"
                data-max-hours="{{ $pricingRules['max_hours'] }}"
                data-min-days="{{ $pricingRules['min_days'] }}"
                data-max-days="{{ $pricingRules['max_days'] }}"
                data-is-event="{{ $isEvent ? 'true' : 'false' }}"
            >
                @csrf

                <div class="form-group">
                    <label for="facility-switcher">Room, Cottage, or Event Facility</label>
                    <select id="facility-switcher" class="flex-select-input" data-facility-switcher aria-label="Switch selected facility">
                        @foreach (['rooms' => 'Rooms', 'cottages' => 'Cottages', 'events' => 'Event Facilities'] as $grpKey => $grpLabel)
                            @php
                                $grpFacilities = array_filter($allFacilities, static fn (array $f): bool => $f['category'] === $grpKey);
                            @endphp
                            @if ($grpFacilities !== [])
                                <optgroup label="{{ $grpLabel }}">
                                    @foreach ($grpFacilities as $fac)
                                        <option value="{{ $fac['url'] }}" @selected($fac['selected'])>
                                            {{ $fac['name'] }} (up to {{ $fac['capacity'] }} guests)
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>

                @if ($isEvent)
                    <div class="form-group">
                        <label for="event_type">What are you celebrating?</label>
                        <input id="event_type" name="event_type" value="{{ old('event_type') }}" maxlength="100" placeholder="e.g. Birthday, Wedding Reception, Family Reunion" required>
                        @error('event_type') <small class="booking-field-error">{{ $message }}</small> @enderror
                    </div>
                @endif

                <div class="booking-date-fields">
                    <div class="form-group">
                        <label for="check_in">Check-in date</label>
                        <input id="check_in" type="date" name="check_in" min="{{ $manilaNow->toDateString() }}" value="{{ $defaultDate }}" required>
                        @error('check_in') <small class="booking-field-error">{{ $message }}</small> @enderror
                    </div>
                    <div class="form-group">
                        <label for="start_time">Start time</label>
                        <input id="start_time" type="time" name="start_time" value="{{ $defaultTime }}" required>
                        @error('start_time') <small class="booking-field-error">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label>Duration option</label>
                    <input type="hidden" name="duration_type" value="{{ $defaultDurationType }}" data-duration-type-input>
                    <div class="flex-duration-tabs" role="tablist" aria-label="Choose hourly or daily stay">
                        <button
                            type="button"
                            role="tab"
                            class="flex-duration-tab {{ $defaultDurationType === 'hourly' ? 'is-active' : '' }}"
                            aria-selected="{{ $defaultDurationType === 'hourly' ? 'true' : 'false' }}"
                            data-duration-tab="hourly"
                        >
                            <strong>Hourly Booking</strong>
                            <small>₱{{ number_format($pricingRules['hourly_rate'], 2) }} / hour</small>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            class="flex-duration-tab {{ $defaultDurationType === 'daily' ? 'is-active' : '' }}"
                            aria-selected="{{ $defaultDurationType === 'daily' ? 'true' : 'false' }}"
                            data-duration-tab="daily"
                        >
                            <strong>Daily Booking</strong>
                            <small>₱{{ number_format($pricingRules['daily_rate'], 2) }} / day</small>
                        </button>
                    </div>
                    @error('duration_type') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="duration_value" data-duration-input-label>
                        {{ $defaultDurationType === 'hourly' ? 'Number of hours' : 'Number of days' }}
                    </label>
                    <div class="flex-duration-input-row">
                        <input
                            id="duration_value"
                            type="number"
                            name="duration_value"
                            min="{{ $defaultDurationType === 'hourly' ? $pricingRules['min_hours'] : $pricingRules['min_days'] }}"
                            max="{{ $defaultDurationType === 'hourly' ? $pricingRules['max_hours'] : $pricingRules['max_days'] }}"
                            step="1"
                            value="{{ $defaultDurationValue }}"
                            required
                            data-duration-value-input
                        >
                        <span class="flex-duration-unit-badge" data-duration-unit-badge>
                            {{ $defaultDurationType === 'hourly' ? 'hours' : 'days' }}
                        </span>
                    </div>
                    <div class="flex-quick-presets" data-duration-presets aria-label="Quick duration examples"></div>
                    <small class="booking-field-hint" data-duration-range-hint>
                        Allowed range: {{ $defaultDurationType === 'hourly' ? $pricingRules['min_hours'].'–'.$pricingRules['max_hours'].' hours (hourly total capped at daily rate per 24h)' : $pricingRules['min_days'].'–'.$pricingRules['max_days'].' days' }}.
                    </small>
                    @error('duration_value') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                @if ($pricingRules['overnight_rate'] !== null)
                    <div class="form-group flex-overnight-row" data-overnight-row @if ($defaultDurationType !== 'daily' || (int) $defaultDurationValue !== 1) hidden @endif>
                        <label class="flex-overnight-check">
                            <input type="checkbox" name="use_overnight_rate" value="1" @checked(old('use_overnight_rate')) data-overnight-checkbox>
                            <span>Use optional <strong>Overnight Rate</strong> (₱{{ number_format($pricingRules['overnight_rate'], 2) }} for 1 day instead of ₱{{ number_format($pricingRules['daily_rate'], 2) }})</span>
                        </label>
                    </div>
                @endif

                <div class="form-group">
                    <label for="guests">Number of guests</label>
                    <input id="guests" type="number" name="guests" min="1" max="{{ $item->capacity }}" value="{{ old('guests', 1) }}" required>
                    <small class="booking-field-hint">Maximum {{ $item->capacity }} guests.</small>
                    @error('guests') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <div class="flex-checkout-preview" aria-live="polite">
                    <div class="flex-preview-grid">
                        <div>
                            <span>Selected Duration</span>
                            <strong data-preview-duration>—</strong>
                        </div>
                        <div>
                            <span>Expected Checkout</span>
                            <strong data-preview-checkout>—</strong>
                        </div>
                    </div>
                    <div class="flex-avail-banner is-checking" data-availability-banner>
                        <span data-availability-text>Checking live availability for your entire requested stay...</span>
                        <div class="flex-alt-links" data-availability-alternatives hidden></div>
                    </div>
                </div>

                <div class="booking-payment-estimate flex-price-breakdown" aria-live="polite">
                    <div class="flex-price-rows" data-price-breakdown></div>
                    <div class="flex-price-total-row">
                        <span>Estimated Full Total</span>
                        <strong data-booking-payment-total>₱0.00</strong>
                    </div>
                </div>

                <div class="form-group">
                    <label for="payment_reference">Payment reference number</label>
                    <input id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100" required>
                    @error('payment_reference') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="payment_proof">Payment screenshot</label>
                    <input id="payment_proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required>
                    <small class="booking-field-hint">Upload a screenshot showing the completed full payment (JPEG, PNG, or WebP; max 5 MB).</small>
                    @error('payment_proof') <small class="booking-field-error">{{ $message }}</small> @enderror
                </div>

                <p class="booking-field-error" data-booking-submit-note hidden></p>
                <button class="submit-btn booking-submit" type="submit" data-booking-submit-btn>Submit booking for review <span aria-hidden="true">→</span></button>
                <p class="booking-form-footnote">This website does not process online card payments automatically. Pay the exact estimated total through the resort's payment instructions, then attach your reference number and screenshot above. Your request remains pending until verified by the resort admin.</p>
            </form>
        </section>
    </div>
</main>
<script src="{{ asset('js/booking-payment-estimate.js').'?v='.filemtime(public_path('js/booking-payment-estimate.js')) }}" defer></script>
@endsection
