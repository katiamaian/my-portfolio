<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StayDurationCalculator
{
    public const DISPLAY_TIMEZONE = BookingMonitoring::DISPLAY_TIMEZONE;

    public static function suggestedHourlyRate(float $dailyRate): float
    {
        if ($dailyRate <= 0) {
            return 0.0;
        }

        // Profitable hourly rate (~daily/15 rounded to nearest ₱10) that stays well below 1-day rate up to ~14 hours.
        $raw = max(50.0, round(($dailyRate / 15) / 10) * 10);

        return round(min($dailyRate, $raw), 2);
    }

    /**
     * Compute hourly base price while capping each 24-hour block at the configured daily rate.
     */
    public static function calculateHourlyAmount(int $hours, float $hourlyRate, float $dailyRate): array
    {
        $fullDays = intdiv($hours, 24);
        $remHours = $hours % 24;
        $rawRemAmount = round($remHours * $hourlyRate, 2);
        $cappedRemAmount = $dailyRate > 0 ? min($rawRemAmount, $dailyRate) : $rawRemAmount;
        $capped = ($dailyRate > 0 && $rawRemAmount > $dailyRate);
        $baseAmount = round(($fullDays * $dailyRate) + $cappedRemAmount, 2);

        return [$baseAmount, $capped];
    }

    /**
     * Extract normalized pricing and duration constraints for a catalog facility.
     *
     * @return array{
     *     hourly_rate: float,
     *     daily_rate: float,
     *     overnight_rate: ?float,
     *     additional_charge: float,
     *     min_hours: int,
     *     max_hours: int,
     *     min_days: int,
     *     max_days: int,
     *     cleaning_buffer_minutes: int
     * }
     */
    public static function pricingRules(object $item): array
    {
        $dailyRate = isset($item->daily_rate) && $item->daily_rate !== null
            ? (float) $item->daily_rate
            : (float) ($item->price ?? 0);

        // Use configured hourly_rate (never above daily_rate) or sensible profit default.
        $hourlyRate = isset($item->hourly_rate) && $item->hourly_rate !== null && (float) $item->hourly_rate > 0
            ? min($dailyRate > 0 ? $dailyRate : (float) $item->hourly_rate, (float) $item->hourly_rate)
            : self::suggestedHourlyRate($dailyRate);

        $overnightRate = isset($item->overnight_rate) && $item->overnight_rate !== null && (float) $item->overnight_rate > 0
            ? (float) $item->overnight_rate
            : null;

        $additionalCharge = max(0.0, (float) ($item->additional_charge ?? 0));
        $minHours = max(1, (int) ($item->min_hours ?? 1));
        $maxHours = max($minHours, (int) ($item->max_hours ?? 72));
        $minDays = max(1, (int) ($item->min_days ?? 1));
        $maxDays = max($minDays, (int) ($item->max_days ?? 60));
        $cleaningBuffer = max(0, (int) ($item->cleaning_buffer_minutes ?? 0));

        return [
            'hourly_rate' => round($hourlyRate, 2),
            'daily_rate' => round($dailyRate, 2),
            'overnight_rate' => $overnightRate !== null ? round($overnightRate, 2) : null,
            'additional_charge' => round($additionalCharge, 2),
            'min_hours' => $minHours,
            'max_hours' => $maxHours,
            'min_days' => $minDays,
            'max_days' => $maxDays,
            'cleaning_buffer_minutes' => $cleaningBuffer,
        ];
    }

    /**
     * Compute check-in/check-out timestamps (Asia/Manila -> UTC) and backend-validated totals.
     *
     * @return array<string, mixed>
     */
    public static function calculateStay(
        object $item,
        string $durationType,
        int $durationValue,
        string $checkInDate,
        string $startTime,
        bool $useOvernightRate = false
    ): array {
        if (! \in_array($durationType, ['hourly', 'daily'], true)) {
            throw ValidationException::withMessages([
                'duration_type' => 'Select either Hourly Booking or Daily Booking.',
            ]);
        }

        $rules = self::pricingRules($item);
        $tz = self::DISPLAY_TIMEZONE;
        $normalizedTime = substr(trim($startTime), 0, 5);

        try {
            $startsAt = Carbon::createFromFormat('Y-m-d H:i', $checkInDate.' '.$normalizedTime, $tz);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'check_in' => 'Enter a valid check-in date and start time.',
            ]);
        }

        if ($startsAt === false) {
            throw ValidationException::withMessages([
                'check_in' => 'Enter a valid check-in date and start time.',
            ]);
        }

        if ($durationType === 'hourly') {
            if ($durationValue < $rules['min_hours'] || $durationValue > $rules['max_hours']) {
                throw ValidationException::withMessages([
                    'duration_value' => "Hourly stay must be between {$rules['min_hours']} and {$rules['max_hours']} hours for this facility.",
                ]);
            }

            $endsAt = $startsAt->copy()->addHours($durationValue);
            $unitRate = $rules['hourly_rate'];
            [$baseAmount, $isCappedAtDaily] = self::calculateHourlyAmount($durationValue, $unitRate, $rules['daily_rate']);
            $rateLabel = $isCappedAtDaily ? 'Hourly Rate (Capped at Daily Rate)' : 'Hourly Rate';
            $useOvernight = false;
            $durationLabel = $durationValue.' '.($durationValue === 1 ? 'hour' : 'hours');
        } else {
            if ($durationValue < $rules['min_days'] || $durationValue > $rules['max_days']) {
                throw ValidationException::withMessages([
                    'duration_value' => "Daily stay must be between {$rules['min_days']} and {$rules['max_days']} days for this facility.",
                ]);
            }

            // Preserve the agreed start time when adding days across months/years.
            $endsAt = $startsAt->copy()->addDays($durationValue);
            if ($useOvernightRate && $rules['overnight_rate'] !== null && $durationValue === 1) {
                $unitRate = $rules['overnight_rate'];
                $baseAmount = round($unitRate, 2);
                $rateLabel = 'Overnight Rate';
                $useOvernight = true;
            } else {
                $unitRate = $rules['daily_rate'];
                $baseAmount = round($durationValue * $unitRate, 2);
                $rateLabel = 'Daily Rate';
                $useOvernight = false;
            }
            $durationLabel = $durationValue.' '.($durationValue === 1 ? 'day' : 'days').($useOvernight ? ' (Overnight)' : '');
        }

        $additionalCharge = $rules['additional_charge'];
        $totalPrice = round($baseAmount + $additionalCharge, 2);

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'scheduled_start_at' => $startsAt->copy()->utc()->toDateTimeString(),
            'scheduled_end_at' => $endsAt->copy()->utc()->toDateTimeString(),
            'check_in' => $startsAt->toDateString(),
            'check_out' => $endsAt->toDateString(),
            'start_time' => $startsAt->format('H:i:s'),
            'end_time' => $endsAt->format('H:i:s'),
            'duration_type' => $durationType,
            'duration_value' => $durationValue,
            'duration_label' => $durationLabel,
            'use_overnight_rate' => $useOvernight,
            'rate_label' => $rateLabel,
            'unit_rate' => $unitRate,
            'base_amount' => $baseAmount,
            'additional_charge' => $additionalCharge,
            'total_price' => $totalPrice,
            'cleaning_buffer_minutes' => $rules['cleaning_buffer_minutes'],
        ];
    }

    /**
     * Compute extension window & pricing from a booking's current checkout timestamp.
     *
     * @return array<string, mixed>
     */
    public static function calculateExtension(
        object $booking,
        object $item,
        string $durationType,
        int $durationValue
    ): array {
        if (! \in_array($durationType, ['hourly', 'daily'], true)) {
            throw ValidationException::withMessages([
                'duration_type' => 'Extension must be hourly or daily.',
            ]);
        }

        $rules = self::pricingRules($item);
        [, $currentEndsAt] = BookingMonitoring::resolveSchedule($booking);
        if ($currentEndsAt === null) {
            throw ValidationException::withMessages([
                'duration_value' => 'Unable to determine the current checkout time for this booking.',
            ]);
        }

        if ($durationType === 'hourly') {
            if ($durationValue < 1 || $durationValue > $rules['max_hours']) {
                throw ValidationException::withMessages([
                    'duration_value' => "Extension hours must be between 1 and {$rules['max_hours']} hours.",
                ]);
            }
            $requestedEndsAt = $currentEndsAt->copy()->addHours($durationValue);
            [$additionalPrice] = self::calculateHourlyAmount($durationValue, $rules['hourly_rate'], $rules['daily_rate']);
            $durationLabel = $durationValue.' '.($durationValue === 1 ? 'hour' : 'hours');
        } else {
            if ($durationValue < 1 || $durationValue > $rules['max_days']) {
                throw ValidationException::withMessages([
                    'duration_value' => "Extension days must be between 1 and {$rules['max_days']} days.",
                ]);
            }
            $requestedEndsAt = $currentEndsAt->copy()->addDays($durationValue);
            $additionalPrice = round($durationValue * $rules['daily_rate'], 2);
            $durationLabel = $durationValue.' '.($durationValue === 1 ? 'day' : 'days');
        }

        return [
            'previous_end_at' => $currentEndsAt,
            'requested_end_at' => $requestedEndsAt,
            'previous_end_utc' => $currentEndsAt->copy()->utc()->toDateTimeString(),
            'requested_end_utc' => $requestedEndsAt->copy()->utc()->toDateTimeString(),
            'duration_type' => $durationType,
            'duration_value' => $durationValue,
            'duration_label' => $durationLabel,
            'additional_price' => $additionalPrice,
            'cleaning_buffer_minutes' => $rules['cleaning_buffer_minutes'],
        ];
    }

    /**
     * Detect any overlapping booking (including cleaning/preparation buffer & un-checked-out holds).
     */
    public static function findOverlap(
        string $category,
        int $facilityId,
        Carbon $windowStartManila,
        Carbon $windowEndManila,
        int $targetBufferMinutes = 0,
        ?int $excludeBookingId = null,
        bool $onlyConfirmed = false
    ): ?object {
        $definition = ResortInventory::definition($category);
        $col = $definition['booking_column'];
        $nowManila = Carbon::now(self::DISPLAY_TIMEZONE);
        $newEffectiveEnd = $windowEndManila->copy()->addMinutes(max(0, $targetBufferMinutes));

        $query = DB::table('bookings')
            ->where($col, $facilityId)
            ->whereIn('status', $onlyConfirmed ? ['approved', 'expired'] : ['pending', 'approved', 'expired'])
            ->whereNull('checked_out_at')
            ->where(function ($q): void {
                $q->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved');
            });

        if ($excludeBookingId !== null) {
            $query->where('id', '!=', $excludeBookingId);
        }

        $candidates = $query->get();

        foreach ($candidates as $row) {
            [$exStart, $exEnd] = BookingMonitoring::resolveSchedule($row);
            if ($exStart === null || $exEnd === null) {
                continue;
            }

            $exBuffer = max(0, (int) ($row->cleaning_buffer_minutes ?? $targetBufferMinutes));
            $exEffectiveEnd = $exEnd->copy()->addMinutes($exBuffer);

            // Unreleased facility hold: if stay time expired and admin hasn't confirmed checkout yet, keep holding until now.
            if ($row->status === 'expired' && $row->checked_out_at === null && $exStart->lte($nowManila)) {
                $overdueHoldEnd = $nowManila->copy()->addMinutes($exBuffer);
                if ($overdueHoldEnd->gt($exEffectiveEnd)) {
                    $exEffectiveEnd = $overdueHoldEnd;
                }
            }

            if ($exStart->lt($newEffectiveEnd) && $exEffectiveEnd->gt($windowStartManila)) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Format a human-readable duration string for display across dashboards and cards.
     */
    public static function formatDurationLabel(object $booking): string
    {
        if (! empty($booking->scheduled_start_at) && ! empty($booking->scheduled_end_at)) {
            $type = (string) ($booking->duration_type ?? 'daily');
            $val = max(1, (int) ($booking->duration_value ?? 1));
            if ($type === 'hourly') {
                return $val.' '.($val === 1 ? 'hour' : 'hours');
            }

            $suffix = ! empty($booking->use_overnight_rate) ? ' (Overnight)' : '';

            return $val.' '.($val === 1 ? 'day' : 'days').$suffix;
        }

        if (! empty($booking->event_hall_id) && $booking->start_time && $booking->end_time) {
            try {
                $s = Carbon::parse($booking->event_date.' '.$booking->start_time, self::DISPLAY_TIMEZONE);
                $e = Carbon::parse($booking->event_date.' '.$booking->end_time, self::DISPLAY_TIMEZONE);
                $hours = max(1, (int) round($s->diffInMinutes($e) / 60));

                return $hours.' '.($hours === 1 ? 'hour' : 'hours');
            } catch (\Throwable) {
                return 'Event slot';
            }
        }

        if (! empty($booking->check_in) && ! empty($booking->check_out)) {
            try {
                $days = max(1, (int) Carbon::parse($booking->check_in)->diffInDays(Carbon::parse($booking->check_out)));

                return $days.' '.($days === 1 ? 'day' : 'days');
            } catch (\Throwable) {
                return 'Stay';
            }
        }

        return 'Standard stay';
    }
}
