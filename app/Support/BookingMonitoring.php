<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingMonitoring
{
    public const DISPLAY_TIMEZONE = 'Asia/Manila';
    public const WARNING_SECONDS = 900; // 15 minutes
    public const DEFAULT_CHECKOUT_HOUR = 12;

    /**
     * Synchronize approved bookings whose scheduled end time has elapsed into 'expired' status
     * without marking them checked out, then return active monitoring cards & alerts.
     *
     * @return array{
     *     server_now_ms: int,
     *     timezone: string,
     *     items: array<int, array<string, mixed>>,
     *     alerts: array<int, array<string, mixed>>,
     *     summary: array{total: int, ongoing: int, almost_finished: int, expired: int}
     * }
     */
    public static function snapshot(?int $onlyUserId = null): array
    {
        $nowManila = Carbon::now(self::DISPLAY_TIMEZONE);
        $nowMs = $nowManila->getTimestampMs();
        $dbNow = $nowManila->copy()->utc();

        $query = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->whereIn('bookings.status', ['approved', 'expired'])
            ->whereNull('bookings.checked_out_at')
            ->where(function ($q): void {
                $q->whereNull('bookings.cancellation_status')
                    ->orWhere('bookings.cancellation_status', '!=', 'approved');
            });

        if ($onlyUserId !== null) {
            $query->where('bookings.user_id', $onlyUserId);
        }

        $rows = $query->select(
            'bookings.id',
            'bookings.user_id',
            'bookings.room_id',
            'bookings.cottage_id',
            'bookings.event_hall_id',
            'bookings.event_type',
            'bookings.check_in',
            'bookings.check_out',
            'bookings.event_date',
            'bookings.start_time',
            'bookings.end_time',
            'bookings.duration_type',
            'bookings.duration_value',
            'bookings.use_overnight_rate',
            'bookings.cleaning_buffer_minutes',
            'bookings.scheduled_start_at',
            'bookings.scheduled_end_at',
            'bookings.checked_in_at',
            'bookings.checked_out_at',
            'bookings.guests',
            'bookings.total_price',
            'bookings.status',
            'bookings.payment_status',
            'bookings.payment_reference',
            'bookings.payment_proof_path',
            'bookings.cancellation_status',
            'bookings.created_at',
            'users.name as customer_name',
            'users.email as customer_email',
            'users.phone as customer_phone',
            'users.profile_photo_path as customer_photo',
            'rooms.room_type as room_type',
            DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
        )
            ->orderBy('bookings.id')
            ->get();

        $expiredIdsToSync = [];
        $items = [];
        $awaitingCheckIn = [];
        $alerts = [];
        $summary = [
            'total' => 0,
            'ongoing' => 0,
            'almost_finished' => 0,
            'expired' => 0,
            'awaiting_checkin' => 0,
        ];

        $pendingExtensions = DB::table('booking_extensions')
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get()
            ->groupBy('booking_id');

        foreach ($rows as $row) {
            [$startsAt, $endsAt, $categoryKey, $categoryLabel] = self::resolveSchedule($row);

            if ($startsAt === null || $endsAt === null) {
                continue;
            }

            $isFlexibleBooking = ! empty($row->scheduled_start_at);
            $hasCheckedIn = ! empty($row->checked_in_at);

            // Legacy bookings start at scheduled time; flexible bookings wait for Admin arrival check-in.
            if (! $isFlexibleBooking && $startsAt->gt($nowManila)) {
                continue;
            }

            $bookingRef = 'BK-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT);
            $itemName = (string) ($row->item_name ?? 'Resort Booking');
            $durationLabel = StayDurationCalculator::formatDurationLabel($row);
            $scheduleSummary = $startsAt->format('M j, Y g:i A').' – '.$endsAt->format('M j, Y g:i A');

            $extRow = isset($pendingExtensions[$row->id]) ? $pendingExtensions[$row->id]->first() : null;
            $extensionPending = null;
            if ($extRow !== null) {
                $extEndManila = Carbon::parse($extRow->requested_end_at, 'UTC')->setTimezone(self::DISPLAY_TIMEZONE);
                $extensionPending = [
                    'id' => (int) $extRow->id,
                    'duration_type' => (string) $extRow->duration_type,
                    'duration_value' => (int) $extRow->duration_value,
                    'duration_label' => $extRow->duration_value.' '.($extRow->duration_type === 'hourly'
                        ? ((int) $extRow->duration_value === 1 ? 'hour' : 'hours')
                        : ((int) $extRow->duration_value === 1 ? 'day' : 'days')),
                    'requested_end_label' => $extEndManila->format('M j, Y g:i A'),
                    'additional_price' => (float) $extRow->additional_price,
                    'reason' => $extRow->reason ? (string) $extRow->reason : null,
                    'review_url' => route('admin.extensions.review', ['extension' => $extRow->id]),
                ];
            }

            if ($isFlexibleBooking && ! $hasCheckedIn) {
                $summary['awaiting_checkin']++;
                $awaitingCheckIn[] = [
                    'id' => (int) $row->id,
                    'reference' => $bookingRef,
                    'user_id' => (int) $row->user_id,
                    'customer_name' => (string) $row->customer_name,
                    'customer_email' => (string) $row->customer_email,
                    'customer_phone' => $row->customer_phone ? (string) $row->customer_phone : null,
                    'customer_photo_url' => $row->customer_photo ? asset('storage/'.$row->customer_photo) : null,
                    'customer_initial' => strtoupper(substr(trim((string) $row->customer_name), 0, 1)) ?: 'G',
                    'category_key' => $categoryKey,
                    'category_label' => $categoryLabel,
                    'item_name' => $itemName,
                    'duration_label' => $durationLabel,
                    'unit_details' => trim($durationLabel.' · '.$row->guests.' '.\Illuminate\Support\Str::plural('guest', (int) $row->guests)),
                    'starts_at_label' => $startsAt->format('M j, Y g:i A'),
                    'ends_at_label' => $endsAt->format('M j, Y g:i A'),
                    'schedule_summary' => $scheduleSummary,
                    'total_price' => (float) $row->total_price,
                    'payment_status' => (string) $row->payment_status,
                    'check_in_url' => route('admin.bookings.check-in', ['booking' => $row->id]),
                    'profile_url' => route('admin.customers.show', ['customer' => $row->user_id]),
                    'contact_url' => route('admin.messages.show', ['customer' => $row->user_id]),
                    'bookings_url' => route('admin.bookings.index', ['category' => $categoryKey]),
                ];
                continue;
            }

            $remainingSeconds = $nowManila->diffInSeconds($endsAt, false);
            $effectiveStatus = $row->status;

            if ($remainingSeconds <= 0 && $effectiveStatus === 'approved') {
                $expiredIdsToSync[] = (int) $row->id;
                $effectiveStatus = 'expired';
            }

            if ($remainingSeconds <= 0 || $effectiveStatus === 'expired') {
                $timerState = 'expired';
                $statusLabel = 'Time Expired';
                $summary['expired']++;
            } elseif ($remainingSeconds <= self::WARNING_SECONDS) {
                $timerState = 'almost_finished';
                $statusLabel = 'Almost Finished';
                $summary['almost_finished']++;
            } else {
                $timerState = 'ongoing';
                $statusLabel = 'Ongoing';
                $summary['ongoing']++;
            }

            $summary['total']++;

            if (! $isFlexibleBooking && $categoryKey !== 'events') {
                $scheduleSummary = $startsAt->format('M j, Y').' – '.$endsAt->format('M j, Y · g:i A');
            } elseif (! $isFlexibleBooking && $categoryKey === 'events') {
                $scheduleSummary = $endsAt->format('M j, Y').' · '.$startsAt->format('g:i A').' – '.$endsAt->format('g:i A');
            }

            $checkedInLabel = $hasCheckedIn
                ? Carbon::parse($row->checked_in_at, 'UTC')->setTimezone(self::DISPLAY_TIMEZONE)->format('M j, Y g:i A')
                : null;

            $itemPayload = [
                'id' => (int) $row->id,
                'reference' => $bookingRef,
                'user_id' => (int) $row->user_id,
                'customer_name' => (string) $row->customer_name,
                'customer_email' => (string) $row->customer_email,
                'customer_phone' => $row->customer_phone ? (string) $row->customer_phone : null,
                'customer_photo_url' => $row->customer_photo ? asset('storage/'.$row->customer_photo) : null,
                'customer_initial' => strtoupper(substr(trim((string) $row->customer_name), 0, 1)) ?: 'G',
                'category_key' => $categoryKey,
                'category_label' => $categoryLabel,
                'item_name' => $itemName,
                'duration_label' => $durationLabel,
                'unit_details' => trim($durationLabel.' · '.($row->room_type ? $row->room_type.' · ' : ($row->event_type ? $row->event_type.' · ' : '')).$row->guests.' '.\Illuminate\Support\Str::plural('guest', (int) $row->guests)),
                'guests' => (int) $row->guests,
                'total_price' => (float) $row->total_price,
                'payment_status' => (string) $row->payment_status,
                'payment_reference' => $row->payment_reference ? (string) $row->payment_reference : null,
                'cancellation_status' => (string) ($row->cancellation_status ?? 'none'),
                'db_status' => $effectiveStatus,
                'timer_state' => $timerState,
                'status_label' => $statusLabel,
                'checked_in_at_label' => $checkedInLabel,
                'starts_at_ms' => $startsAt->getTimestampMs(),
                'ends_at_ms' => $endsAt->getTimestampMs(),
                'starts_at_label' => $startsAt->format('M j, Y g:i A'),
                'ends_at_label' => $endsAt->format('M j, Y g:i A'),
                'schedule_summary' => $scheduleSummary,
                'remaining_seconds' => $remainingSeconds,
                'extension_pending' => $extensionPending,
                'extend_url' => route('bookings.extend', ['booking' => $row->id]),
                'extend_check_url' => route('bookings.extend.check', ['booking' => $row->id]),
                'profile_url' => route('admin.customers.show', ['customer' => $row->user_id]),
                'contact_url' => route('admin.messages.show', ['customer' => $row->user_id]),
                'checkout_url' => route('admin.bookings.check-out', ['booking' => $row->id]),
                'bookings_url' => route('admin.bookings.index', ['category' => $categoryKey]),
                'payment_proof_url' => $row->payment_proof_path ? route('admin.bookings.payment-proof', ['booking' => $row->id]) : null,
            ];

            $items[] = $itemPayload;

            if ($onlyUserId === null && $extensionPending !== null) {
                $alerts[] = [
                    'booking_id' => (int) $row->id,
                    'level' => 'warning',
                    'title' => "{$row->customer_name} requested a +{$extensionPending['duration_label']} extension",
                    'message' => "{$bookingRef} ({$itemName}) new expected checkout: {$extensionPending['requested_end_label']} (+₱".number_format($extensionPending['additional_price'], 2).').',
                    'customer_url' => $itemPayload['bookings_url'],
                ];
            }

            if ($timerState === 'almost_finished') {
                $minsLeft = max(1, (int) ceil($remainingSeconds / 60));
                $alerts[] = [
                    'booking_id' => (int) $row->id,
                    'level' => 'warning',
                    'title' => $onlyUserId !== null
                        ? "Booking ending in {$minsLeft} ".($minsLeft === 1 ? 'minute' : 'minutes')
                        : "{$row->customer_name} ({$itemName}) ends in {$minsLeft} min",
                    'message' => $onlyUserId !== null
                        ? "Your {$itemName} ({$bookingRef}) ends at {$endsAt->format('g:i A')}. Please prepare for check-out."
                        : "{$bookingRef} has {$minsLeft} ".($minsLeft === 1 ? 'minute' : 'minutes')." remaining before scheduled end ({$endsAt->format('g:i A')}).",
                    'customer_url' => $itemPayload['contact_url'],
                ];
            } elseif ($timerState === 'expired') {
                $alerts[] = [
                    'booking_id' => (int) $row->id,
                    'level' => 'danger',
                    'title' => $onlyUserId !== null
                        ? 'Booking time expired — pending check-out'
                        : "{$row->customer_name} ({$itemName}) time expired — checkout not completed",
                    'message' => $onlyUserId !== null
                        ? "Your scheduled time for {$itemName} ({$bookingRef}) ended at {$endsAt->format('M j, g:i A')}. Please complete your check-out."
                        : "{$bookingRef} ended at {$endsAt->format('M j, g:i A')} and still requires checkout confirmation.",
                    'customer_url' => $itemPayload['contact_url'],
                ];
            }
        }

        if ($expiredIdsToSync !== []) {
            DB::table('bookings')
                ->whereIn('id', $expiredIdsToSync)
                ->where('status', 'approved')
                ->whereNull('checked_out_at')
                ->update([
                    'status' => 'expired',
                    'updated_at' => $dbNow,
                ]);
        }

        // Sort urgency: Expired first, then Almost Finished, then Ongoing (soonest ending first)
        usort($items, static function (array $a, array $b): int {
            $order = ['expired' => 0, 'almost_finished' => 1, 'ongoing' => 2];
            $cmp = ($order[$a['timer_state']] ?? 3) <=> ($order[$b['timer_state']] ?? 3);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['ends_at_ms'] <=> $b['ends_at_ms'];
        });

        return [
            'server_now_ms' => $nowMs,
            'timezone' => self::DISPLAY_TIMEZONE,
            'items' => $items,
            'awaiting_checkin' => $awaitingCheckIn,
            'alerts' => $alerts,
            'summary' => $summary,
        ];
    }

    /**
     * Resolve exact Asia/Manila start and end Carbon instances for a booking row.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string, 3: string}
     */
    public static function resolveSchedule(object $booking): array
    {
        $tz = self::DISPLAY_TIMEZONE;
        $categoryKey = ! empty($booking->event_hall_id)
            ? 'events'
            : (! empty($booking->room_id) ? 'rooms' : 'cottages');
        $categoryLabel = $categoryKey === 'events' ? 'Event' : ($categoryKey === 'rooms' ? 'Room' : 'Cottage');

        if (! empty($booking->scheduled_start_at) && ! empty($booking->scheduled_end_at)) {
            try {
                $startsAt = Carbon::parse((string) $booking->scheduled_start_at, 'UTC')->setTimezone($tz);
                $endsAt = Carbon::parse((string) $booking->scheduled_end_at, 'UTC')->setTimezone($tz);

                return [$startsAt, $endsAt, $categoryKey, $categoryLabel];
            } catch (\Throwable) {
                // Fall back to legacy columns below
            }
        }

        if ($categoryKey === 'events') {
            $date = (string) ($booking->event_date ?? '');
            $startTime = (string) ($booking->start_time ?? '08:00:00');
            $endTime = (string) ($booking->end_time ?? '17:00:00');
            if ($date === '') {
                return [null, null, 'events', 'Event'];
            }

            $startsAt = Carbon::parse($date.' '.$startTime, $tz);
            $endsAt = Carbon::parse($date.' '.$endTime, $tz);
            if ($endsAt->lte($startsAt)) {
                $endsAt = $startsAt->copy()->addHours(4);
            }

            return [$startsAt, $endsAt, 'events', 'Event'];
        }

        $categoryKey = ! empty($booking->room_id) ? 'rooms' : 'cottages';
        $categoryLabel = $categoryKey === 'rooms' ? 'Room' : 'Cottage';
        $checkIn = (string) ($booking->check_in ?? '');
        $checkOut = (string) ($booking->check_out ?? '');

        if ($checkIn === '' || $checkOut === '') {
            return [null, null, $categoryKey, $categoryLabel];
        }

        $startsAt = Carbon::parse($checkIn.' 00:00:00', $tz);
        $endsAt = Carbon::parse(
            sprintf('%s %02d:00:00', $checkOut, self::DEFAULT_CHECKOUT_HOUR),
            $tz
        );

        return [$startsAt, $endsAt, $categoryKey, $categoryLabel];
    }
}
