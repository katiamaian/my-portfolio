<?php

namespace App\Http\Controllers;

use App\Support\BookingAvailabilityCalendar;
use App\Support\BookingMonitoring;
use App\Support\BookingPaymentSummary;
use App\Support\ResortInventory;
use App\Support\StayDurationCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminBookingController extends Controller
{
    private const CATEGORY_COLUMNS = [
        'rooms' => 'room_id',
        'cottages' => 'cottage_id',
        'events' => 'event_hall_id',
    ];

    private const STATUS_ALIASES = [
        'pending' => 'pending',
        'confirmed' => 'confirmed',
        'approved' => 'confirmed',
        'checked_out' => 'checked_out',
        'cancelled' => 'cancelled',
        'rejected' => 'cancelled',
    ];

    public function index(Request $request): View
    {
        $category = $request->query('category');
        $rawStatus = $request->query('status');
        abort_if(
            $category !== null && (! \is_string($category) || ! \array_key_exists($category, self::CATEGORY_COLUMNS)),
            404
        );
        abort_if(
            $rawStatus !== null && (! \is_string($rawStatus) || ! \array_key_exists($rawStatus, self::STATUS_ALIASES)),
            404
        );

        $status = $rawStatus !== null ? self::STATUS_ALIASES[$rawStatus] : null;

        $groupedTotals = DB::table('bookings')
            ->selectRaw("
                CASE
                    WHEN room_id IS NOT NULL THEN 'rooms'
                    WHEN cottage_id IS NOT NULL THEN 'cottages'
                    ELSE 'events'
                END AS category_key,
                status,
                COUNT(*) AS aggregate
            ")
            ->groupBy('category_key', 'status')
            ->get();

        $categoryCounts = [];
        foreach (array_keys(self::CATEGORY_COLUMNS) as $catKey) {
            $categoryCounts[$catKey] = [
                'all' => 0,
                'pending' => 0,
                'confirmed' => 0,
                'checked_out' => 0,
                'cancelled' => 0,
            ];
        }

        $totalBookings = 0;
        $totalCheckedOut = 0;
        $totalPending = 0;

        foreach ($groupedTotals as $row) {
            $catKey = (string) $row->category_key;
            $qty = (int) $row->aggregate;
            $totalBookings += $qty;

            if (isset($categoryCounts[$catKey])) {
                $categoryCounts[$catKey]['all'] += $qty;
            }

            if ($row->status === 'pending') {
                $totalPending += $qty;
                $categoryCounts[$catKey]['pending'] += $qty;
            } elseif (\in_array($row->status, ['approved', 'expired'], true)) {
                $categoryCounts[$catKey]['confirmed'] += $qty;
            } elseif ($row->status === 'checked_out') {
                $totalCheckedOut += $qty;
                $categoryCounts[$catKey]['checked_out'] += $qty;
            } elseif (\in_array($row->status, ['cancelled', 'rejected'], true)) {
                $categoryCounts[$catKey]['cancelled'] += $qty;
            }
        }

        $counts = [
            'all' => $totalBookings,
            'rooms' => $categoryCounts['rooms']['all'],
            'cottages' => $categoryCounts['cottages']['all'],
            'events' => $categoryCounts['events']['all'],
            'checked_out' => $totalCheckedOut,
        ];

        $query = DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id');

        if ($category !== null) {
            $query->whereNotNull('bookings.'.self::CATEGORY_COLUMNS[$category]);
        }
        if ($status === 'pending') {
            $query->where('bookings.status', 'pending');
        } elseif ($status === 'confirmed') {
            $query->whereIn('bookings.status', ['approved', 'expired']);
        } elseif ($status === 'checked_out') {
            $query->where('bookings.status', 'checked_out');
        } elseif ($status === 'cancelled') {
            $query->whereIn('bookings.status', ['cancelled', 'rejected']);
        }

        $bookings = $query->select(
            'bookings.*',
            'users.name as customer_name',
            'users.email as customer_email',
            'users.profile_photo_path as customer_photo',
            DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
        )
            ->selectSub(BookingPaymentSummary::paidAmountSubquery(), 'amount_paid')
            ->orderByDesc($status === 'checked_out' ? 'bookings.checked_out_at' : 'bookings.created_at')
            ->get();

        $pendingExtensions = DB::table('booking_extensions')
            ->whereIn('booking_id', $bookings->pluck('id')->all() ?: [0])
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get()
            ->keyBy('booking_id');

        $bookings = $bookings->map(static function (object $booking) use ($pendingExtensions): object {
            $booking->category_key = $booking->room_id
                ? 'rooms'
                : ($booking->cottage_id ? 'cottages' : 'events');
            $booking->category_label = $booking->category_key === 'events'
                ? 'Event hall'
                : ($booking->category_key === 'rooms' ? 'Room' : 'Cottage');
            $booking->duration_label = StayDurationCalculator::formatDurationLabel($booking);
            $booking->pending_extension = $pendingExtensions->get($booking->id);

            return $booking;
        });

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'category' => $category,
            'status' => $status,
            'counts' => $counts,
            'categoryCounts' => $categoryCounts,
            'pendingCount' => $totalPending,
        ]);
    }

    public function paymentProof(int $booking): BinaryFileResponse
    {
        $path = DB::table('bookings')
            ->where('id', $booking)
            ->value('payment_proof_path');

        abort_unless(\is_string($path) && $path !== '', 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path));
    }

    public function updateStatus(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $updated = DB::transaction(function () use ($booking, $validated, $request): bool {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($record->status !== 'pending') {
                return false;
            }
            if ($record->cancellation_status === 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'This booking has a pending cancellation/refund request.',
                ]);
            }
            $amountPaid = (float) DB::table('payments')
                ->where('booking_id', $booking)
                ->where('status', 'paid')
                ->sum('amount');
            $hasPaymentProof = $record->payment_status === 'pending_verification'
                && \is_string($record->payment_reference)
                && trim($record->payment_reference) !== ''
                && \is_string($record->payment_proof_path)
                && $record->payment_proof_path !== ''
                && Storage::disk('local')->exists($record->payment_proof_path);

            if ($validated['status'] === 'approved') {
                if (BookingAvailabilityCalendar::hasConfirmedOverlapForRecord($record)) {
                    throw ValidationException::withMessages([
                        'status' => 'This facility already has a confirmed reservation overlapping these dates or times.',
                    ]);
                }

                if (! $hasPaymentProof && round($amountPaid, 2) < round((float) $record->total_price, 2)) {
                    throw ValidationException::withMessages([
                        'status' => 'A full payment screenshot and reference number must be verified before approval.',
                    ]);
                }

                if ($hasPaymentProof) {
                    $remainingAmount = max(0, round((float) $record->total_price - $amountPaid, 2));
                    if ($remainingAmount > 0) {
                        DB::table('payments')->insert([
                            'booking_id' => $record->id,
                            'user_id' => $record->user_id,
                            'recorded_by' => $request->user()->id,
                            'amount' => $remainingAmount,
                            'payment_method' => 'Payment proof',
                            'reference_code' => $record->payment_reference,
                            'notes' => 'Verified from customer-submitted payment screenshot.',
                            'status' => 'paid',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            $changed = DB::table('bookings')
                ->where('id', $booking)
                ->where('status', 'pending')
                ->update([
                    'status' => $validated['status'],
                    'payment_status' => $validated['status'] === 'approved' ? 'paid' : $record->payment_status,
                    'customer_notification_read_at' => null,
                    'updated_at' => now(),
                ]);

            return $changed === 1;
        });

        $category = $request->query('category');
        $statusFilter = $request->query('status');
        $redirectParams = [];
        if (\is_string($category) && \array_key_exists($category, self::CATEGORY_COLUMNS)) {
            $redirectParams['category'] = $category;
        }
        if (\is_string($statusFilter) && \array_key_exists($statusFilter, self::STATUS_ALIASES)) {
            $redirectParams['status'] = $statusFilter;
        }
        $redirect = redirect()->route('admin.bookings.index', $redirectParams);

        if (! $updated) {
            throw ValidationException::withMessages([
                'status' => 'This booking request has already been reviewed.',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'booking_id' => $booking,
                'status' => $validated['status'],
                'message' => 'Booking request '.$validated['status'].'.',
            ]);
        }

        return $redirect->with('status', 'Booking request '.$validated['status'].'.');
    }

    public function updateReservation(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        $input = $request->validate([
            'facility' => ['required', 'string', 'regex:/^(rooms|cottages|events):\d+$/'],
            'guests' => ['required', 'integer', 'min:1', 'max:10000'],
            'check_in' => ['nullable', 'date_format:Y-m-d'],
            'check_out' => ['nullable', 'date_format:Y-m-d'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ]);

        [$targetCategory, $facilityIdStr] = explode(':', $input['facility'], 2);
        $facilityId = (int) $facilityIdStr;

        if ($targetCategory === 'events') {
            $request->validate([
                'event_date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ]);
        } else {
            $request->validate([
                'check_in' => ['required', 'date_format:Y-m-d'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after_or_equal:check_in'],
            ]);
        }

        DB::transaction(function () use ($booking, $targetCategory, $facilityId, $input): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if (! \in_array($record->status, ['pending', 'approved', 'expired'], true) || $record->checked_out_at !== null) {
                throw ValidationException::withMessages([
                    'facility' => 'Only active or pending bookings can be edited.',
                ]);
            }

            $item = ResortInventory::item($targetCategory, $facilityId);
            $sameFacility = ($targetCategory === 'rooms' && (int) $record->room_id === $facilityId)
                || ($targetCategory === 'cottages' && (int) $record->cottage_id === $facilityId)
                || ($targetCategory === 'events' && (int) $record->event_hall_id === $facilityId);

            if ($item->status !== 'available' && ! $sameFacility) {
                throw ValidationException::withMessages([
                    'facility' => 'Selected facility is currently under maintenance.',
                ]);
            }

            if ((int) $input['guests'] > (int) $item->capacity) {
                throw ValidationException::withMessages([
                    'guests' => 'Guests exceed the selected facility capacity (max '.$item->capacity.').',
                ]);
            }

            $pricing = StayDurationCalculator::pricingRules($item);
            $tz = BookingMonitoring::DISPLAY_TIMEZONE;
            $isFlexibleRecord = ! empty($record->scheduled_start_at) && ! empty($record->scheduled_end_at);

            if ($targetCategory === 'events') {
                $eventDate = (string) $input['event_date'];
                $startTime = (string) $input['start_time'];
                $endTime = (string) $input['end_time'];
                $checkIn = $isFlexibleRecord ? $eventDate : null;
                $checkOut = $isFlexibleRecord ? $eventDate : null;

                $newStarts = Carbon::parse($eventDate.' '.$startTime, $tz);
                $newEnds = Carbon::parse($eventDate.' '.$endTime, $tz);
                $newDurationType = 'hourly';
                $newDurationValue = max(1, (int) ceil($newStarts->diffInMinutes($newEnds) / 60));
                $useOvernightRate = false;
                [$baseAmount] = StayDurationCalculator::calculateHourlyAmount(
                    $newDurationValue,
                    $pricing['hourly_rate'],
                    $pricing['daily_rate']
                );
                $totalPrice = round($baseAmount + $pricing['additional_charge'], 2);
                $savedStartTime = $newStarts->format('H:i:s');
                $savedEndTime = $newEnds->format('H:i:s');
            } else {
                $checkIn = (string) $input['check_in'];
                $checkOut = (string) $input['check_out'];
                $eventDate = null;

                $origDateSpanDays = null;
                if ($isFlexibleRecord) {
                    $origStartManila = Carbon::parse((string) $record->scheduled_start_at, 'UTC')->setTimezone($tz);
                    $origEndManila = Carbon::parse((string) $record->scheduled_end_at, 'UTC')->setTimezone($tz);
                    $origDateSpanDays = (int) Carbon::parse($origStartManila->toDateString())->diffInDays(Carbon::parse($origEndManila->toDateString()));
                } else {
                    $origStartManila = null;
                }

                $submittedSpanDays = (int) Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut));
                $preserveHourlyStay = $isFlexibleRecord
                    && ($record->duration_type ?? 'daily') === 'hourly'
                    && ($checkOut === $checkIn || $submittedSpanDays === $origDateSpanDays);

                if ($preserveHourlyStay && $origStartManila !== null) {
                    $newDurationType = 'hourly';
                    $newDurationValue = max(1, (int) ($record->duration_value ?? 1));
                    $newStarts = Carbon::parse($checkIn.' '.$origStartManila->format('H:i:s'), $tz);
                    $newEnds = $newStarts->copy()->addHours($newDurationValue);
                    $checkOut = $newEnds->toDateString();
                    $savedStartTime = $newStarts->format('H:i:s');
                    $savedEndTime = $newEnds->format('H:i:s');
                    $useOvernightRate = false;
                    [$baseAmount] = StayDurationCalculator::calculateHourlyAmount(
                        $newDurationValue,
                        $pricing['hourly_rate'],
                        $pricing['daily_rate']
                    );
                    $totalPrice = round($baseAmount + $pricing['additional_charge'], 2);
                } else {
                    if ($checkOut <= $checkIn) {
                        throw ValidationException::withMessages([
                            'check_out' => 'The check-out date must be after the check-in date.',
                        ]);
                    }

                    $days = max(1, $submittedSpanDays);
                    $newDurationType = 'daily';
                    $newDurationValue = $days;
                    $useOvernightRate = $days === 1
                        && (bool) ($record->use_overnight_rate ?? false)
                        && $pricing['overnight_rate'] !== null;

                    $baseAmount = $useOvernightRate
                        ? round($pricing['overnight_rate'], 2)
                        : round($days * $pricing['daily_rate'], 2);
                    $totalPrice = round($baseAmount + $pricing['additional_charge'], 2);

                    if ($isFlexibleRecord && $origStartManila !== null) {
                        $timeOfDay = $origStartManila->format('H:i:s');
                        $newStarts = Carbon::parse($checkIn.' '.$timeOfDay, $tz);
                        $newEnds = $newStarts->copy()->addDays($days);
                        $savedStartTime = $newStarts->format('H:i:s');
                        $savedEndTime = $newEnds->format('H:i:s');
                    } else {
                        $newStarts = Carbon::parse($checkIn.' 00:00:00', $tz);
                        $newEnds = Carbon::parse(
                            sprintf('%s %02d:00:00', $checkOut, BookingMonitoring::DEFAULT_CHECKOUT_HOUR),
                            $tz
                        );
                        $savedStartTime = null;
                        $savedEndTime = null;
                    }
                }
            }

            if (BookingAvailabilityCalendar::hasOverlap(
                $targetCategory,
                $facilityId,
                $checkIn,
                $checkOut,
                $eventDate,
                $savedStartTime,
                $savedEndTime,
                $booking,
                $newStarts,
                $newEnds,
                $pricing['cleaning_buffer_minutes']
            )) {
                throw ValidationException::withMessages([
                    'facility' => 'This facility is already booked during the selected dates or time slots.',
                ]);
            }

            DB::table('bookings')
                ->where('id', $booking)
                ->update([
                    'room_id' => $targetCategory === 'rooms' ? $facilityId : null,
                    'cottage_id' => $targetCategory === 'cottages' ? $facilityId : null,
                    'event_hall_id' => $targetCategory === 'events' ? $facilityId : null,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'event_date' => $eventDate,
                    'start_time' => $savedStartTime,
                    'end_time' => $savedEndTime,
                    'duration_type' => $newDurationType,
                    'duration_value' => $newDurationValue,
                    'use_overnight_rate' => $useOvernightRate,
                    'cleaning_buffer_minutes' => $pricing['cleaning_buffer_minutes'],
                    'scheduled_start_at' => $isFlexibleRecord ? $newStarts->copy()->utc()->toDateTimeString() : null,
                    'scheduled_end_at' => $isFlexibleRecord ? $newEnds->copy()->utc()->toDateTimeString() : null,
                    'guests' => (int) $input['guests'],
                    'total_price' => $totalPrice,
                    'updated_at' => now(),
                ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'booking_id' => $booking,
                'message' => 'Reservation updated successfully.',
            ]);
        }

        return back()->with('status', 'Reservation updated.');
    }

    public function cancel(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        DB::transaction(function () use ($booking): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($record->status === 'checked_out' || $record->checked_out_at !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Completed check-out bookings cannot be cancelled.',
                ]);
            }

            if (\in_array($record->status, ['cancelled', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This booking is already cancelled.',
                ]);
            }

            DB::table('bookings')
                ->where('id', $booking)
                ->update([
                    'status' => 'cancelled',
                    'customer_notification_read_at' => null,
                    'updated_at' => now(),
                ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'booking_id' => $booking,
                'message' => 'Booking #'.$booking.' has been cancelled.',
            ]);
        }

        return back()->with('status', 'Booking #'.$booking.' cancelled.');
    }

    public function checkOut(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        $errorMessage = null;

        DB::transaction(function () use ($booking, &$errorMessage): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($record->status === 'checked_out' || $record->checked_out_at !== null) {
                $errorMessage = 'This booking has already been checked out.';
                return;
            }

            if (! \in_array($record->status, ['approved', 'expired'], true)) {
                $errorMessage = 'Only active approved or expired bookings can be checked out.';
                return;
            }

            if ($record->cancellation_status === 'pending') {
                $errorMessage = 'Resolve the pending cancellation/refund request before checking out.';
                return;
            }

            $now = now();
            DB::table('bookings')
                ->where('id', $record->id)
                ->update([
                    'status' => 'checked_out',
                    'checked_out_at' => $now,
                    'customer_notification_read_at' => null,
                    'updated_at' => $now,
                ]);
        });

        if ($errorMessage !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errorMessage,
                ], 409);
            }

            throw ValidationException::withMessages([
                'checkout' => $errorMessage,
            ]);
        }

        $successMessage = 'Booking #'.$booking.' has been checked out.';
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'booking_id' => $booking,
                'message' => $successMessage,
            ]);
        }

        return back()->with('status', $successMessage);
    }

    public function checkIn(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        $errorMessage = null;

        DB::transaction(function () use ($booking, &$errorMessage): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($record->checked_out_at !== null || $record->status === 'checked_out') {
                $errorMessage = 'Completed bookings cannot be checked in.';
                return;
            }

            if ($record->status !== 'approved') {
                $errorMessage = 'Only approved bookings can be checked in.';
                return;
            }

            if ($record->checked_in_at !== null) {
                $errorMessage = 'Guest arrival has already been confirmed for this booking.';
                return;
            }

            if ($record->cancellation_status === 'pending') {
                $errorMessage = 'Resolve the pending cancellation/refund request before check-in.';
                return;
            }

            $now = now();
            DB::table('bookings')
                ->where('id', $record->id)
                ->update([
                    'checked_in_at' => $now,
                    'customer_notification_read_at' => null,
                    'updated_at' => $now,
                ]);
        });

        if ($errorMessage !== null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMessage], 409);
            }

            throw ValidationException::withMessages(['check_in' => $errorMessage]);
        }

        $successMessage = 'Arrival confirmed for Booking #'.$booking.'. Live stay countdown has started.';
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'booking_id' => $booking,
                'message' => $successMessage,
            ]);
        }

        return back()->with('status', $successMessage);
    }

    public function reviewExtension(Request $request, int $extension): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $extension, $validated): void {
            $ext = DB::table('booking_extensions')
                ->where('id', $extension)
                ->lockForUpdate()
                ->first();

            abort_if($ext === null, 404);

            if ($ext->status !== 'pending') {
                throw ValidationException::withMessages([
                    'extension' => 'This extension request has already been reviewed.',
                ]);
            }

            $booking = DB::table('bookings')
                ->where('id', $ext->booking_id)
                ->lockForUpdate()
                ->first();

            abort_if($booking === null, 404);

            if ($validated['status'] === 'approved') {
                if ($booking->checked_out_at !== null || $booking->status === 'checked_out') {
                    throw ValidationException::withMessages([
                        'extension' => 'Cannot extend a booking that has already checked out.',
                    ]);
                }

                $category = $booking->room_id ? 'rooms' : ($booking->cottage_id ? 'cottages' : 'events');
                $facilityId = (int) ($booking->room_id ?: ($booking->cottage_id ?: $booking->event_hall_id));
                $tz = BookingMonitoring::DISPLAY_TIMEZONE;

                $prevEndManila = Carbon::parse($ext->previous_end_at, 'UTC')->setTimezone($tz);
                $reqEndManila = Carbon::parse($ext->requested_end_at, 'UTC')->setTimezone($tz);
                $buffer = max(0, (int) ($booking->cleaning_buffer_minutes ?? 0));

                $conflict = StayDurationCalculator::findOverlap(
                    $category,
                    $facilityId,
                    $prevEndManila,
                    $reqEndManila,
                    $buffer,
                    (int) $booking->id
                );

                if ($conflict !== null) {
                    throw ValidationException::withMessages([
                        'extension' => 'Cannot approve extension: another reservation now overlaps this extended schedule.',
                    ]);
                }

                $newTotal = round((float) $booking->total_price + (float) $ext->additional_price, 2);
                $newStatus = ($booking->status === 'expired' && $reqEndManila->gt(Carbon::now($tz)))
                    ? 'approved'
                    : $booking->status;

                $updatePayload = [
                    'scheduled_end_at' => $ext->requested_end_at,
                    'check_out' => $reqEndManila->toDateString(),
                    'end_time' => $reqEndManila->format('H:i:s'),
                    'total_price' => $newTotal,
                    'status' => $newStatus,
                    'customer_notification_read_at' => null,
                    'updated_at' => now(),
                ];

                if (($booking->duration_type ?? 'daily') === $ext->duration_type) {
                    $updatePayload['duration_value'] = (int) ($booking->duration_value ?? 1) + (int) $ext->duration_value;
                }

                if (empty($booking->scheduled_start_at)) {
                    [$origStart] = BookingMonitoring::resolveSchedule($booking);
                    if ($origStart !== null) {
                        $updatePayload['scheduled_start_at'] = $origStart->copy()->utc()->toDateTimeString();
                    }
                }

                DB::table('bookings')->where('id', $booking->id)->update($updatePayload);

                if ((float) $ext->additional_price > 0) {
                    DB::table('payments')->insert([
                        'booking_id' => $booking->id,
                        'user_id' => $booking->user_id,
                        'recorded_by' => $request->user()->id,
                        'amount' => (float) $ext->additional_price,
                        'payment_method' => 'Stay extension',
                        'reference_code' => $ext->payment_reference,
                        'notes' => 'Approved stay extension (+'.$ext->duration_value.' '.$ext->duration_type.').',
                        'status' => 'paid',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::table('booking_extensions')
                ->where('id', $extension)
                ->update([
                    'status' => $validated['status'],
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'admin_note' => isset($validated['admin_note']) ? trim($validated['admin_note']) : null,
                    'updated_at' => now(),
                ]);
        });

        $msg = 'Stay extension request '.$validated['status'].'.';
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'extension_id' => $extension,
                'status' => $validated['status'],
                'message' => $msg,
            ]);
        }

        return back()->with('status', $msg);
    }
}
