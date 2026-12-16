<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingAvailabilityCalendar
{
    public const DISPLAY_TIMEZONE = 'Asia/Manila';

    private const STATUS_META = [
        'occupied' => ['label' => 'Currently Occupied / Ongoing', 'short' => 'Occupied'],
        'approved' => ['label' => 'Confirmed / Approved', 'short' => 'Confirmed'],
        'pending' => ['label' => 'Pending Approval', 'short' => 'Pending'],
        'checked_out' => ['label' => 'Completed / Checked Out', 'short' => 'Checked Out'],
        'cancelled' => ['label' => 'Cancelled', 'short' => 'Cancelled'],
    ];

    /**
     * Build real-time calendar events, facility availability slots, and summary metrics from DB.
     *
     * @return array<string, mixed>
     */
    public static function build(array $params = []): array
    {
        $tz = self::DISPLAY_TIMEZONE;
        $nowManila = Carbon::now($tz);
        $todayStr = $nowManila->toDateString();

        $view = (string) ($params['view'] ?? 'month');
        if (! \in_array($view, ['day', 'week', 'month'], true)) {
            $view = 'month';
        }

        try {
            $rawDate = trim((string) ($params['date'] ?? ''));
            $anchor = $rawDate !== '' ? Carbon::parse($rawDate, $tz)->startOfDay() : $nowManila->copy()->startOfDay();
        } catch (\Throwable) {
            $anchor = $nowManila->copy()->startOfDay();
        }

        $categoryFilter = (string) ($params['category'] ?? 'all');
        if (! \in_array($categoryFilter, ['all', 'rooms', 'cottages', 'events'], true)) {
            $categoryFilter = 'all';
        }

        $statusFilter = (string) ($params['status'] ?? 'all');
        if (! \in_array($statusFilter, ['all', 'approved', 'pending', 'occupied', 'cancelled', 'checked_out'], true)) {
            $statusFilter = 'all';
        }

        $facilityFilter = trim((string) ($params['facility'] ?? 'all'));
        $search = trim((string) ($params['q'] ?? ''));

        if ($view === 'day') {
            $rangeStart = $anchor->copy()->startOfDay();
            $rangeEnd = $anchor->copy()->endOfDay();
            $rangeLabel = $anchor->format('l, M j, Y');
            $prevDate = $anchor->copy()->subDay()->toDateString();
            $nextDate = $anchor->copy()->addDay()->toDateString();
        } elseif ($view === 'week') {
            $rangeStart = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $rangeEnd = $rangeStart->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $rangeLabel = $rangeStart->format('M j').' – '.$rangeEnd->format('M j, Y');
            $prevDate = $rangeStart->copy()->subWeek()->toDateString();
            $nextDate = $rangeStart->copy()->addWeek()->toDateString();
        } else {
            $rangeStart = $anchor->copy()->startOfMonth()->startOfDay();
            $rangeEnd = $anchor->copy()->endOfMonth()->endOfDay();
            $rangeLabel = $anchor->format('F Y');
            $prevDate = $rangeStart->copy()->subMonth()->toDateString();
            $nextDate = $rangeStart->copy()->addMonth()->toDateString();
        }

        $facilities = self::allFacilities();

        // Sync overdue approved -> expired so status badges/occupied flags stay accurate
        BookingMonitoring::snapshot();

        $bookings = DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->select(
                'bookings.*',
                'users.name as customer_name',
                'users.email as customer_email',
                'users.phone as customer_phone',
                'users.profile_photo_path as customer_photo',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->selectSub(BookingPaymentSummary::paidAmountSubquery(), 'amount_paid')
            ->orderBy('bookings.id')
            ->get();

        $events = [];
        $allOverlapBookingsInPeriod = [];
        $currentlyOccupiedFacilityKeys = [];

        foreach ($bookings as $row) {
            [$startsAt, $endsAt, $catKey, $catLabel] = BookingMonitoring::resolveSchedule($row);
            if ($startsAt === null || $endsAt === null) {
                continue;
            }

            $facilityId = (int) ($row->room_id ?: ($row->cottage_id ?: $row->event_hall_id));
            $facilityKey = $catKey.':'.$facilityId;
            $calStatus = self::calendarStatusKey($row, $startsAt, $endsAt, $nowManila);
            $bookingRef = 'BK-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT);

            if ($calStatus === 'occupied') {
                $currentlyOccupiedFacilityKeys[$facilityKey] = true;
            }

            // Does booking touch the visible calendar range [rangeStart, rangeEnd]?
            if ($endsAt->lt($rangeStart) || $startsAt->gt($rangeEnd)) {
                continue;
            }

            if ($calStatus !== 'cancelled' && $calStatus !== 'checked_out') {
                $allOverlapBookingsInPeriod[] = [
                    'facility_key' => $facilityKey,
                    'category_key' => $catKey,
                    'status' => $calStatus,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ];
            }

            if ($categoryFilter !== 'all' && $catKey !== $categoryFilter) {
                continue;
            }
            if ($statusFilter !== 'all' && $calStatus !== $statusFilter) {
                continue;
            }
            if ($facilityFilter !== 'all' && $facilityKey !== $facilityFilter) {
                continue;
            }
            if ($search !== '') {
                $haystack = strtolower($row->customer_name.' '.$bookingRef.' '.$row->id.' '.($row->item_name ?? ''));
                if (! str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $hasProof = \is_string($row->payment_proof_path) && $row->payment_proof_path !== '';
            $amountPaid = (float) ($row->amount_paid ?? 0);
            $canApprove = $row->status === 'pending'
                && $row->cancellation_status !== 'pending'
                && ($hasProof || round($amountPaid, 2) >= round((float) $row->total_price, 2));
            $durationLabel = StayDurationCalculator::formatDurationLabel($row);
            $isFlexible = ! empty($row->scheduled_start_at);
            $canCheckIn = $row->status === 'approved'
                && empty($row->checked_in_at)
                && empty($row->checked_out_at)
                && $row->cancellation_status !== 'pending';

            $events[] = [
                'id' => (int) $row->id,
                'reference' => $bookingRef,
                'user_id' => (int) $row->user_id,
                'customer_name' => (string) $row->customer_name,
                'customer_email' => (string) $row->customer_email,
                'customer_phone' => $row->customer_phone ? (string) $row->customer_phone : null,
                'customer_photo_url' => $row->customer_photo ? asset('storage/'.$row->customer_photo) : null,
                'customer_initial' => strtoupper(substr(trim((string) $row->customer_name), 0, 1)) ?: 'G',
                'category_key' => $catKey,
                'category_label' => $catLabel,
                'facility_id' => $facilityId,
                'facility_key' => $facilityKey,
                'facility_name' => (string) ($row->item_name ?? 'Facility #'.$facilityId),
                'guests' => (int) $row->guests,
                'event_type' => $row->event_type ? (string) $row->event_type : null,
                'duration_type' => $row->duration_type ?? 'daily',
                'duration_value' => (int) ($row->duration_value ?? 1),
                'duration_label' => $durationLabel,
                'use_overnight_rate' => (bool) ($row->use_overnight_rate ?? false),
                'checked_in_at' => $row->checked_in_at ? Carbon::parse((string) $row->checked_in_at, 'UTC')->setTimezone($tz)->format('M j, Y g:i A') : null,
                'can_check_in' => $canCheckIn,
                'check_in_url' => route('admin.bookings.check-in', ['booking' => $row->id]),
                'check_in' => $startsAt->toDateString(),
                'check_out' => $endsAt->toDateString(),
                'event_date' => $row->event_date ?: $startsAt->toDateString(),
                'start_time' => $startsAt->format('H:i'),
                'end_time' => $endsAt->format('H:i'),
                'starts_at_iso' => $startsAt->toIso8601String(),
                'ends_at_iso' => $endsAt->toIso8601String(),
                'start_date' => $startsAt->toDateString(),
                'end_date' => $endsAt->toDateString(),
                'starts_at_label' => $startsAt->format('M j, Y g:i A'),
                'ends_at_label' => $endsAt->format('M j, Y g:i A'),
                'time_label' => $isFlexible
                    ? ($startsAt->toDateString() === $endsAt->toDateString()
                        ? $startsAt->format('g:i A').' – '.$endsAt->format('g:i A').' ('.$durationLabel.')'
                        : $startsAt->format('M j g:i A').' → '.$endsAt->format('M j g:i A'))
                    : ($catKey === 'events'
                        ? $startsAt->format('g:i A').' – '.$endsAt->format('g:i A')
                        : $startsAt->format('M j').' → '.$endsAt->format('M j')),
                'total_price' => (float) $row->total_price,
                'amount_paid' => $amountPaid,
                'payment_status' => (string) $row->payment_status,
                'payment_status_label' => ucfirst(str_replace('_', ' ', (string) $row->payment_status)),
                'payment_reference' => $row->payment_reference ? (string) $row->payment_reference : null,
                'payment_proof_url' => $hasProof ? route('admin.bookings.payment-proof', ['booking' => $row->id]) : null,
                'db_status' => (string) $row->status,
                'cancellation_status' => (string) ($row->cancellation_status ?? 'none'),
                'calendar_status' => $calStatus,
                'status_label' => self::STATUS_META[$calStatus]['label'],
                'status_short' => self::STATUS_META[$calStatus]['short'],
                'can_approve' => $row->status === 'pending' && $row->cancellation_status !== 'pending',
                'has_verified_payment' => $canApprove,
                'can_reject' => $row->status === 'pending' && $row->cancellation_status !== 'pending',
                'can_edit' => \in_array($row->status, ['pending', 'approved', 'expired'], true) && $row->checked_out_at === null,
                'can_cancel' => \in_array($row->status, ['pending', 'approved', 'expired'], true) && $row->checked_out_at === null,
                'profile_url' => route('admin.customers.show', ['customer' => $row->user_id]),
                'contact_url' => route('admin.messages.show', ['customer' => $row->user_id]),
                'bookings_url' => route('admin.bookings.index', ['category' => $catKey]),
            ];
        }

        // Compute Real-Time Facility Availability on the Anchor Date & Period
        $dayStart = $anchor->copy()->startOfDay();
        $dayEnd = $anchor->copy()->endOfDay();
        $reservedInPeriodKeys = [];
        $availableFacilitiesCount = 0;
        $reservedFacilitiesCount = 0;
        $occupiedFacilitiesCount = 0;

        $facilityAvailability = [];
        foreach ($facilities as $fac) {
            if ($categoryFilter !== 'all' && $fac['category_key'] !== $categoryFilter) {
                continue;
            }
            if ($facilityFilter !== 'all' && $fac['key'] !== $facilityFilter) {
                continue;
            }

            $overlapsDay = [];
            $overlapsPeriod = false;
            foreach ($allOverlapBookingsInPeriod as $ov) {
                if ($ov['facility_key'] !== $fac['key']) {
                    continue;
                }
                $overlapsPeriod = true;
                if ($ov['ends_at']->gte($dayStart) && $ov['starts_at']->lte($dayEnd)) {
                    $overlapsDay[] = $ov;
                }
            }

            $isOccupiedNow = isset($currentlyOccupiedFacilityKeys[$fac['key']]);
            if ($isOccupiedNow) {
                $occupiedFacilitiesCount++;
            }

            $hasDayReservation = $overlapsDay !== [];
            if ($overlapsPeriod) {
                $reservedInPeriodKeys[$fac['key']] = true;
            }

            if ($fac['status'] !== 'available') {
                $availState = 'maintenance';
                $availLabel = 'Maintenance';
            } elseif ($isOccupiedNow && ($anchor->isToday() || $hasDayReservation)) {
                $availState = 'occupied';
                $availLabel = 'Currently Occupied';
            } elseif ($hasDayReservation || ($view !== 'day' && $overlapsPeriod)) {
                $availState = 'reserved';
                $availLabel = 'Reserved';
                $reservedFacilitiesCount++;
            } else {
                $availState = 'available';
                $availLabel = 'Available';
                $availableFacilitiesCount++;
            }

            if ($availState === 'occupied') {
                $reservedFacilitiesCount++;
            }

            $slots = self::buildFacilityTimeSlots($fac, $overlapsDay, $anchor);

            $facilityAvailability[] = array_merge($fac, [
                'availability_state' => $availState,
                'availability_label' => $availLabel,
                'occupied_now' => $isOccupiedNow,
                'slots' => $slots,
            ]);
        }

        // Build calendar day cells for Week (7) or Month (Mon-Sun grid covering full month)
        $days = [];
        if ($view === 'day') {
            $days[] = self::makeDayCell($anchor, $anchor, $todayStr);
        } elseif ($view === 'week') {
            $cursor = $rangeStart->copy();
            for ($i = 0; $i < 7; $i++) {
                $days[] = self::makeDayCell($cursor, $anchor, $todayStr);
                $cursor->addDay();
            }
        } else {
            $gridStart = $rangeStart->copy()->startOfWeek(Carbon::MONDAY);
            $gridEnd = $rangeEnd->copy()->endOfWeek(Carbon::SUNDAY);
            $cursor = $gridStart->copy();
            while ($cursor->lte($gridEnd)) {
                $days[] = self::makeDayCell($cursor, $anchor, $todayStr);
                $cursor->addDay();
            }
        }

        // Summary KPIs matching filtered view/period
        $pendingInPeriod = 0;
        foreach ($events as $ev) {
            if ($ev['calendar_status'] === 'pending') {
                $pendingInPeriod++;
            }
        }

        return [
            'view' => $view,
            'date' => $anchor->toDateString(),
            'today' => $todayStr,
            'prev_date' => $prevDate,
            'next_date' => $nextDate,
            'range_start' => $rangeStart->toDateString(),
            'range_end' => $rangeEnd->toDateString(),
            'range_label' => $rangeLabel,
            'timezone' => $tz,
            'filters' => [
                'category' => $categoryFilter,
                'status' => $statusFilter,
                'facility' => $facilityFilter,
                'q' => $search,
            ],
            'summary' => [
                'total_bookings' => count($events),
                'available_facilities' => $availableFacilitiesCount,
                'reserved_facilities' => $reservedFacilitiesCount,
                'pending_reservations' => $pendingInPeriod,
                'occupied_facilities' => $occupiedFacilitiesCount,
            ],
            'days' => $days,
            'events' => $events,
            'facilities' => $facilities,
            'facilityAvailability' => $facilityAvailability,
        ];
    }

    /**
     * Check whether a facility has any overlapping active booking (excluding optional booking ID).
     * Call inside DB::transaction() with appropriate locks.
     */
    public static function hasOverlap(
        string $category,
        int $facilityId,
        ?string $checkIn,
        ?string $checkOut,
        ?string $eventDate,
        ?string $startTime,
        ?string $endTime,
        ?int $excludeBookingId = null,
        ?Carbon $startsAtManila = null,
        ?Carbon $endsAtManila = null,
        int $cleaningBufferMinutes = 0
    ): bool {
        if ($startsAtManila !== null && $endsAtManila !== null) {
            return StayDurationCalculator::findOverlap(
                $category,
                $facilityId,
                $startsAtManila,
                $endsAtManila,
                $cleaningBufferMinutes,
                $excludeBookingId,
                false
            ) !== null;
        }

        $tz = self::DISPLAY_TIMEZONE;
        if ($category === 'events' && $eventDate && $startTime && $endTime) {
            $s = Carbon::parse($eventDate.' '.$startTime, $tz);
            $e = Carbon::parse($eventDate.' '.$endTime, $tz);
            if ($e->lte($s)) {
                $e->addDay();
            }

            return StayDurationCalculator::findOverlap($category, $facilityId, $s, $e, $cleaningBufferMinutes, $excludeBookingId, false) !== null;
        }

        if ($checkIn && $checkOut) {
            $s = Carbon::parse($checkIn.' 00:00:00', $tz);
            $e = Carbon::parse($checkOut.' '.sprintf('%02d:00:00', BookingMonitoring::DEFAULT_CHECKOUT_HOUR), $tz);

            return StayDurationCalculator::findOverlap($category, $facilityId, $s, $e, $cleaningBufferMinutes, $excludeBookingId, false) !== null;
        }

        return false;
    }

    /**
     * Check overlap specifically against confirmed/active (non-pending) reservations when approving a booking.
     */
    public static function hasConfirmedOverlapForRecord(object $record): bool
    {
        $category = $record->room_id ? 'rooms' : ($record->cottage_id ? 'cottages' : 'events');
        $facilityId = (int) ($record->room_id ?: ($record->cottage_id ?: $record->event_hall_id));
        [$startsAt, $endsAt] = BookingMonitoring::resolveSchedule($record);

        if ($startsAt !== null && $endsAt !== null) {
            $buffer = max(0, (int) ($record->cleaning_buffer_minutes ?? 0));

            return StayDurationCalculator::findOverlap(
                $category,
                $facilityId,
                $startsAt,
                $endsAt,
                $buffer,
                (int) $record->id,
                true
            ) !== null;
        }

        return false;
    }

    private static function calendarStatusKey(object $row, Carbon $startsAt, Carbon $endsAt, Carbon $nowManila): string
    {
        if ($row->status === 'checked_out' || $row->checked_out_at !== null) {
            return 'checked_out';
        }
        if (\in_array($row->status, ['cancelled', 'rejected'], true)) {
            return 'cancelled';
        }
        if ($row->status === 'pending') {
            return 'pending';
        }
        if ($row->status === 'expired') {
            return 'occupied';
        }
        if (
            $row->status === 'approved'
            && (! empty($row->checked_in_at) || (empty($row->scheduled_start_at) && $startsAt->lte($nowManila) && $endsAt->gte($nowManila)))
        ) {
            return 'occupied';
        }

        return 'approved';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function allFacilities(): array
    {
        $list = [];
        foreach (ResortInventory::categories() as $catKey => $def) {
            $rows = DB::table($def['table'])
                ->select('id', $def['name_field'].' as name', 'capacity', 'price', 'status')
                ->orderBy($def['name_field'])
                ->get();

            foreach ($rows as $row) {
                $list[] = [
                    'key' => $catKey.':'.$row->id,
                    'id' => (int) $row->id,
                    'category_key' => $catKey,
                    'category_label' => $def['singular'],
                    'name' => (string) $row->name,
                    'capacity' => (int) $row->capacity,
                    'price' => (float) $row->price,
                    'price_unit' => $def['price_unit'],
                    'status' => (string) $row->status,
                ];
            }
        }

        return $list;
    }

    /**
     * @param  array<int, array<string, mixed>>  $overlapsDay
     * @return array<int, array{label: string, available: bool}>
     */
    private static function buildFacilityTimeSlots(array $facility, array $overlapsDay, Carbon $anchor): array
    {
        if ($facility['status'] !== 'available') {
            return [['label' => 'Under maintenance', 'available' => false]];
        }

        $tz = self::DISPLAY_TIMEZONE;
        $dateStr = $anchor->toDateString();

        $windows = $facility['category_key'] === 'events'
            ? [
                ['label' => '08:00 AM – 12:00 PM', 'start' => '08:00:00', 'end' => '12:00:00'],
                ['label' => '12:00 PM – 05:00 PM', 'start' => '12:00:00', 'end' => '17:00:00'],
                ['label' => '05:00 PM – 10:00 PM', 'start' => '17:00:00', 'end' => '22:00:00'],
            ]
            : [
                ['label' => 'Morning (Before 12 PM)', 'start' => '00:00:00', 'end' => '12:00:00'],
                ['label' => 'Check-In (12 PM Onward)', 'start' => '12:00:00', 'end' => '23:59:59'],
            ];

        $result = [];
        foreach ($windows as $win) {
            $winStart = Carbon::parse($dateStr.' '.$win['start'], $tz);
            $winEnd = Carbon::parse($dateStr.' '.$win['end'], $tz);
            $busy = false;
            foreach ($overlapsDay as $ov) {
                if ($ov['starts_at']->lt($winEnd) && $ov['ends_at']->gt($winStart)) {
                    $busy = true;
                    break;
                }
            }
            $result[] = [
                'label' => $win['label'],
                'available' => ! $busy,
            ];
        }

        return $result;
    }

    private static function makeDayCell(Carbon $date, Carbon $anchor, string $todayStr): array
    {
        return [
            'date' => $date->toDateString(),
            'day_num' => $date->day,
            'day_name' => $date->format('D'),
            'label' => $date->format('M j'),
            'is_today' => $date->toDateString() === $todayStr,
            'in_month' => $date->month === $anchor->month,
        ];
    }
}
