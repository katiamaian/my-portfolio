<?php

namespace App\Http\Controllers;

use App\Support\BookingMonitoring;
use App\Support\BookingPaymentSummary;
use App\Support\ResortInventory;
use App\Support\StayDurationCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function start(): View
    {
        return view('booking.start', [
            'categories' => ResortInventory::categories(),
        ]);
    }

    public function create(string $category, int $item): View
    {
        $definition = ResortInventory::definition($category);
        $inventoryItem = ResortInventory::item($category, $item);

        abort_unless($inventoryItem->status === 'available', 404);

        $allFacilities = [];
        foreach (ResortInventory::categories() as $catKey => $catDef) {
            $rows = DB::table($catDef['table'])
                ->where('status', 'available')
                ->orderBy($catDef['name_field'])
                ->get();
            foreach ($rows as $row) {
                $allFacilities[] = [
                    'category' => $catKey,
                    'category_label' => $catDef['singular'],
                    'id' => (int) $row->id,
                    'name' => (string) $row->{$catDef['name_field']},
                    'capacity' => (int) $row->capacity,
                    'url' => route('booking.create', ['category' => $catKey, 'item' => $row->id]),
                    'selected' => $catKey === $category && (int) $row->id === (int) $item,
                ];
            }
        }

        return view('booking.create', [
            'category' => $category,
            'definition' => $definition,
            'item' => $inventoryItem,
            'pricingRules' => StayDurationCalculator::pricingRules($inventoryItem),
            'allFacilities' => $allFacilities,
            'timezone' => BookingMonitoring::DISPLAY_TIMEZONE,
        ]);
    }

    public function availabilityCheck(Request $request): JsonResponse
    {
        $todayManila = Carbon::now(BookingMonitoring::DISPLAY_TIMEZONE)->toDateString();

        $validated = $request->validate([
            'category' => ['required', Rule::in(['rooms', 'cottages', 'events'])],
            'item_id' => ['required', 'integer', 'min:1'],
            'duration_type' => ['required', Rule::in(['hourly', 'daily'])],
            'duration_value' => ['required', 'integer', 'min:1', 'max:720'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
            'start_time' => ['required', 'date_format:H:i'],
            'use_overnight_rate' => ['sometimes', 'boolean'],
        ]);

        $category = (string) $validated['category'];
        $itemId = (int) $validated['item_id'];
        $inventoryItem = ResortInventory::item($category, $itemId);

        $calc = StayDurationCalculator::calculateStay(
            $inventoryItem,
            (string) $validated['duration_type'],
            (int) $validated['duration_value'],
            (string) $validated['check_in'],
            (string) $validated['start_time'],
            (bool) ($validated['use_overnight_rate'] ?? false)
        );

        $nowManila = Carbon::now(BookingMonitoring::DISPLAY_TIMEZONE);
        if ($calc['starts_at']->lt($nowManila->copy()->subMinutes(5))) {
            throw ValidationException::withMessages([
                'start_time' => 'Choose a check-in date and start time in the present or future.',
            ]);
        }

        $conflict = $inventoryItem->status !== 'available'
            ? (object) ['id' => 0]
            : StayDurationCalculator::findOverlap(
                $category,
                $itemId,
                $calc['starts_at'],
                $calc['ends_at'],
                $calc['cleaning_buffer_minutes']
            );

        $isAvailable = $inventoryItem->status === 'available' && $conflict === null;

        $alternatives = [];
        if (! $isAvailable) {
            $def = ResortInventory::definition($category);
            $sameCategory = DB::table($def['table'])
                ->where('status', 'available')
                ->where('id', '!=', $itemId)
                ->orderBy($def['name_field'])
                ->get();

            foreach ($sameCategory as $cand) {
                try {
                    $candCalc = StayDurationCalculator::calculateStay(
                        $cand,
                        (string) $validated['duration_type'],
                        (int) $validated['duration_value'],
                        (string) $validated['check_in'],
                        (string) $validated['start_time'],
                        (bool) ($validated['use_overnight_rate'] ?? false)
                    );
                } catch (\Throwable) {
                    continue;
                }

                if (StayDurationCalculator::findOverlap($category, (int) $cand->id, $candCalc['starts_at'], $candCalc['ends_at'], $candCalc['cleaning_buffer_minutes']) === null) {
                    $alternatives[] = [
                        'id' => (int) $cand->id,
                        'name' => (string) $cand->{$def['name_field']},
                        'url' => route('booking.create', ['category' => $category, 'item' => $cand->id]),
                        'total_price' => $candCalc['total_price'],
                    ];
                }
            }
        }

        return response()->json([
            'available' => $isAvailable,
            'message' => $isAvailable
                ? 'Facility is available for your entire '.$calc['duration_label'].' stay.'
                : ($inventoryItem->status !== 'available'
                    ? 'This facility is currently under maintenance.'
                    : 'This facility is unavailable for part of your selected stay (including cleaning/preparation buffer).'),
            'duration_label' => $calc['duration_label'],
            'start_label' => $calc['starts_at']->format('M j, Y · g:i A'),
            'expected_checkout_label' => $calc['ends_at']->format('M j, Y · g:i A'),
            'expected_checkout_date' => $calc['ends_at']->toDateString(),
            'expected_checkout_time' => $calc['ends_at']->format('g:i A'),
            'buffer_minutes' => $calc['cleaning_buffer_minutes'],
            'pricing' => [
                'rate_label' => $calc['rate_label'],
                'unit_rate' => $calc['unit_rate'],
                'base_amount' => $calc['base_amount'],
                'additional_charge' => $calc['additional_charge'],
                'total_price' => $calc['total_price'],
            ],
            'alternatives' => $alternatives,
        ]);
    }

    public function store(Request $request, string $category, int $item): RedirectResponse
    {
        $definition = ResortInventory::definition($category);
        $inventoryItem = ResortInventory::item($category, $item);

        abort_unless($inventoryItem->status === 'available', 404);

        $todayManila = Carbon::now(BookingMonitoring::DISPLAY_TIMEZONE)->toDateString();
        $isFlexible = $request->filled('duration_type');

        $rules = [
            'guests' => ['required', 'integer', 'min:1', 'max:'.$inventoryItem->capacity],
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($category === 'events') {
            $rules['event_type'] = ['required', 'string', 'max:100'];
        }

        if ($isFlexible) {
            $rules += [
                'duration_type' => ['required', Rule::in(['hourly', 'daily'])],
                'duration_value' => ['required', 'integer', 'min:1', 'max:720'],
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
                'start_time' => ['required', 'date_format:H:i'],
                'use_overnight_rate' => ['sometimes', 'boolean'],
            ];
        } elseif ($category === 'events') {
            $rules += [
                'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ];
        } else {
            $rules += [
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$todayManila],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            ];
        }

        $validated = Validator::make($request->all(), $rules)->validate();

        // Compute and validate duration, expected checkout, and price on backend before uploading file.
        if ($isFlexible) {
            $calc = StayDurationCalculator::calculateStay(
                $inventoryItem,
                (string) $validated['duration_type'],
                (int) $validated['duration_value'],
                (string) $validated['check_in'],
                (string) $validated['start_time'],
                (bool) ($validated['use_overnight_rate'] ?? false)
            );
            $nowManila = Carbon::now(BookingMonitoring::DISPLAY_TIMEZONE);
            if ($calc['starts_at']->lt($nowManila->copy()->subMinutes(5))) {
                throw ValidationException::withMessages([
                    'start_time' => 'Please select a check-in date and start time in the present or future.',
                ]);
            }
        } elseif ($category === 'events') {
            $tz = BookingMonitoring::DISPLAY_TIMEZONE;
            $s = Carbon::parse($validated['event_date'].' '.$validated['start_time'], $tz);
            $e = Carbon::parse($validated['event_date'].' '.$validated['end_time'], $tz);
            $hours = max(1, (int) ceil($s->diffInMinutes($e) / 60));
            $pricing = StayDurationCalculator::pricingRules($inventoryItem);
            $calc = [
                'starts_at' => $s,
                'ends_at' => $e,
                'scheduled_start_at' => $s->copy()->utc()->toDateTimeString(),
                'scheduled_end_at' => $e->copy()->utc()->toDateTimeString(),
                'check_in' => $s->toDateString(),
                'check_out' => $e->toDateString(),
                'start_time' => $s->format('H:i:s'),
                'end_time' => $e->format('H:i:s'),
                'duration_type' => 'hourly',
                'duration_value' => $hours,
                'use_overnight_rate' => false,
                'cleaning_buffer_minutes' => $pricing['cleaning_buffer_minutes'],
                'total_price' => round($hours * $pricing['hourly_rate'] + $pricing['additional_charge'], 2),
            ];
        } else {
            $tz = BookingMonitoring::DISPLAY_TIMEZONE;
            $s = Carbon::parse($validated['check_in'].' 14:00:00', $tz);
            $e = Carbon::parse($validated['check_out'].' 14:00:00', $tz);
            $days = max(1, (int) Carbon::parse($validated['check_in'])->diffInDays(Carbon::parse($validated['check_out'])));
            $pricing = StayDurationCalculator::pricingRules($inventoryItem);
            $calc = [
                'starts_at' => $s,
                'ends_at' => $e,
                'scheduled_start_at' => $s->copy()->utc()->toDateTimeString(),
                'scheduled_end_at' => $e->copy()->utc()->toDateTimeString(),
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'start_time' => '14:00:00',
                'end_time' => '14:00:00',
                'duration_type' => 'daily',
                'duration_value' => $days,
                'use_overnight_rate' => false,
                'cleaning_buffer_minutes' => $pricing['cleaning_buffer_minutes'],
                'total_price' => round($days * $pricing['daily_rate'] + $pricing['additional_charge'], 2),
            ];
        }

        $paymentProofPath = $request->file('payment_proof')->store('payment-proofs', 'local');
        if (! \is_string($paymentProofPath)) {
            throw new \RuntimeException('The payment screenshot could not be stored.');
        }

        $bookingData = [
            'user_id' => Auth::id(),
            'room_id' => $category === 'rooms' ? $item : null,
            'cottage_id' => $category === 'cottages' ? $item : null,
            'event_hall_id' => $category === 'events' ? $item : null,
            'event_type' => $validated['event_type'] ?? null,
            'check_in' => $calc['check_in'],
            'check_out' => $calc['check_out'],
            'event_date' => $category === 'events' ? $calc['check_in'] : null,
            'start_time' => $calc['start_time'],
            'end_time' => $calc['end_time'],
            'duration_type' => $calc['duration_type'],
            'duration_value' => $calc['duration_value'],
            'use_overnight_rate' => $calc['use_overnight_rate'],
            'cleaning_buffer_minutes' => $calc['cleaning_buffer_minutes'],
            'scheduled_start_at' => $calc['scheduled_start_at'],
            'scheduled_end_at' => $calc['scheduled_end_at'],
            'guests' => $validated['guests'],
            'total_price' => $calc['total_price'],
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'payment_reference' => trim($validated['payment_reference']),
            'payment_proof_path' => $paymentProofPath,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        try {
            DB::transaction(function () use ($definition, $category, $item, $calc, $bookingData): void {
                $lockedFacility = DB::table($definition['table'])
                    ->where('id', $item)
                    ->lockForUpdate()
                    ->first();

                if ($lockedFacility === null || $lockedFacility->status !== 'available') {
                    throw ValidationException::withMessages([
                        'check_in' => 'This facility is currently unavailable for booking.',
                    ]);
                }

                $overlap = StayDurationCalculator::findOverlap(
                    $category,
                    $item,
                    $calc['starts_at'],
                    $calc['ends_at'],
                    $calc['cleaning_buffer_minutes']
                );

                if ($overlap !== null) {
                    throw ValidationException::withMessages([
                        'check_in' => 'This facility is already reserved for part of your selected dates/times (including cleaning/preparation buffer).',
                    ]);
                }

                DB::table('bookings')->insert($bookingData);
            });
        } catch (\Throwable $exception) {
            $disk = Storage::disk('local');
            if ($disk->exists($paymentProofPath) && ! $disk->delete($paymentProofPath)) {
                throw new \RuntimeException(
                    'The booking could not be saved, and the payment screenshot could not be removed.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Your booking request was sent and is pending admin verification.');
    }

    public function index(Request $request): View
    {
        DB::table('bookings')
            ->where('user_id', Auth::id())
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNull('customer_notification_read_at')
            ->update(['customer_notification_read_at' => now()]);

        $categoryColumns = [
            'rooms' => 'room_id',
            'cottages' => 'cottage_id',
            'events' => 'event_hall_id',
        ];
        $statusAliases = [
            'pending' => 'pending',
            'confirmed' => 'confirmed',
            'approved' => 'confirmed',
            'checked_out' => 'checked_out',
            'cancelled' => 'cancelled',
            'rejected' => 'cancelled',
        ];

        $category = $request->query('category');
        $rawStatus = $request->query('status');

        abort_if(
            $category !== null && (! \is_string($category) || ! \array_key_exists($category, $categoryColumns)),
            404
        );
        abort_if(
            $rawStatus !== null && (! \is_string($rawStatus) || ! \array_key_exists($rawStatus, $statusAliases)),
            404
        );

        $status = $rawStatus !== null ? $statusAliases[$rawStatus] : null;

        $groupedTotals = DB::table('bookings')
            ->where('user_id', Auth::id())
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
        foreach (array_keys($categoryColumns) as $catKey) {
            $categoryCounts[$catKey] = [
                'all' => 0,
                'pending' => 0,
                'confirmed' => 0,
                'checked_out' => 0,
                'cancelled' => 0,
            ];
        }

        $totalBookings = 0;
        foreach ($groupedTotals as $row) {
            $catKey = (string) $row->category_key;
            $qty = (int) $row->aggregate;
            $totalBookings += $qty;
            if (isset($categoryCounts[$catKey])) {
                $categoryCounts[$catKey]['all'] += $qty;
                if ($row->status === 'pending') {
                    $categoryCounts[$catKey]['pending'] += $qty;
                } elseif (\in_array($row->status, ['approved', 'expired'], true)) {
                    $categoryCounts[$catKey]['confirmed'] += $qty;
                } elseif ($row->status === 'checked_out') {
                    $categoryCounts[$catKey]['checked_out'] += $qty;
                } elseif (\in_array($row->status, ['cancelled', 'rejected'], true)) {
                    $categoryCounts[$catKey]['cancelled'] += $qty;
                }
            }
        }

        $counts = [
            'all' => $totalBookings,
            'rooms' => $categoryCounts['rooms']['all'],
            'cottages' => $categoryCounts['cottages']['all'],
            'events' => $categoryCounts['events']['all'],
        ];

        $query = DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.user_id', Auth::id());

        if ($category !== null) {
            $query->whereNotNull('bookings.'.$categoryColumns[$category]);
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
            DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
        )
            ->selectSub(BookingPaymentSummary::paidAmountSubquery(), 'amount_paid')
            ->orderByDesc('bookings.created_at')
            ->get();

        $extensionsByBooking = DB::table('booking_extensions')
            ->whereIn('booking_id', $bookings->pluck('id')->all() ?: [0])
            ->orderByDesc('id')
            ->get()
            ->groupBy('booking_id');

        $bookings = $bookings->map(static function (object $b) use ($extensionsByBooking): object {
            $list = $extensionsByBooking->get($b->id, collect());
            $b->pending_extension = $list->firstWhere('status', 'pending');
            $b->latest_extension = $list->first();

            return $b;
        });

        $categoryLabels = [
            'rooms' => 'Room',
            'cottages' => 'Cottage',
            'events' => 'Event',
        ];
        $heading = $category === null
            ? 'My Bookings'
            : 'My '.$categoryLabels[$category].' Bookings';

        return view('booking.index', [
            'bookings' => $bookings,
            'category' => $category,
            'status' => $status,
            'counts' => $counts,
            'categoryCounts' => $categoryCounts,
            'heading' => $heading,
        ]);
    }

    public function checkOut(Request $request, int $booking): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 404);

        DB::transaction(function () use ($request, $booking): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if ($record->status === 'checked_out') {
                throw ValidationException::withMessages([
                    'checkout' => 'You have already checked out of this booking.',
                ]);
            }

            if (! \in_array($record->status, ['approved', 'expired'], true)) {
                throw ValidationException::withMessages([
                    'checkout' => 'Only approved bookings can be checked out.',
                ]);
            }

            if ($record->cancellation_status === 'pending') {
                throw ValidationException::withMessages([
                    'checkout' => 'Please wait until your pending cancellation/refund request is reviewed.',
                ]);
            }

            $now = now();
            DB::table('bookings')->where('id', $record->id)->update([
                'status' => 'checked_out',
                'checked_out_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('status', "You have checked out of your booking. Thank you for staying at Mitchell's Park!");
    }

    public function checkExtension(Request $request, int $booking): JsonResponse
    {
        $validated = $request->validate([
            'duration_type' => ['required', Rule::in(['hourly', 'daily'])],
            'duration_value' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $record = DB::table('bookings')
            ->where('id', $booking)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if($record === null, 404);

        if (! \in_array($record->status, ['approved', 'expired'], true) || $record->checked_out_at !== null) {
            return response()->json([
                'available' => false,
                'message' => 'Only active bookings can be extended.',
            ], 422);
        }

        $category = $record->room_id ? 'rooms' : ($record->cottage_id ? 'cottages' : 'events');
        $facilityId = (int) ($record->room_id ?: ($record->cottage_id ?: $record->event_hall_id));
        $item = ResortInventory::item($category, $facilityId);

        $extCalc = StayDurationCalculator::calculateExtension(
            $record,
            $item,
            (string) $validated['duration_type'],
            (int) $validated['duration_value']
        );

        $conflict = StayDurationCalculator::findOverlap(
            $category,
            $facilityId,
            $extCalc['previous_end_at'],
            $extCalc['requested_end_at'],
            $extCalc['cleaning_buffer_minutes'],
            (int) $record->id
        );

        return response()->json([
            'available' => $conflict === null,
            'message' => $conflict === null
                ? 'Facility is available for your +'.$extCalc['duration_label'].' extension.'
                : 'Cannot extend: another reservation overlaps that time window.',
            'duration_label' => $extCalc['duration_label'],
            'previous_end_label' => $extCalc['previous_end_at']->format('M j, Y · g:i A'),
            'requested_end_label' => $extCalc['requested_end_at']->format('M j, Y · g:i A'),
            'additional_price' => $extCalc['additional_price'],
        ]);
    }

    public function requestExtension(Request $request, int $booking): RedirectResponse|JsonResponse
    {
        abort_if($request->user()->isAdmin(), 404);

        $validated = $request->validate([
            'duration_type' => ['required', Rule::in(['hourly', 'daily'])],
            'duration_value' => ['required', 'integer', 'min:1', 'max:365'],
            'reason' => ['nullable', 'string', 'max:500'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $extId = DB::transaction(function () use ($request, $booking, $validated): int {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);

            if (! \in_array($record->status, ['approved', 'expired'], true) || $record->checked_out_at !== null) {
                throw ValidationException::withMessages([
                    'duration_value' => 'Only active approved or expired bookings can request an extension.',
                ]);
            }

            if ($record->cancellation_status === 'pending') {
                throw ValidationException::withMessages([
                    'duration_value' => 'Cannot extend a booking with a pending cancellation request.',
                ]);
            }

            $hasPending = DB::table('booking_extensions')
                ->where('booking_id', $record->id)
                ->where('status', 'pending')
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'duration_value' => 'You already have a pending extension request for this booking.',
                ]);
            }

            $category = $record->room_id ? 'rooms' : ($record->cottage_id ? 'cottages' : 'events');
            $facilityId = (int) ($record->room_id ?: ($record->cottage_id ?: $record->event_hall_id));
            $item = ResortInventory::item($category, $facilityId);

            $extCalc = StayDurationCalculator::calculateExtension(
                $record,
                $item,
                (string) $validated['duration_type'],
                (int) $validated['duration_value']
            );

            $conflict = StayDurationCalculator::findOverlap(
                $category,
                $facilityId,
                $extCalc['previous_end_at'],
                $extCalc['requested_end_at'],
                $extCalc['cleaning_buffer_minutes'],
                (int) $record->id
            );

            if ($conflict !== null) {
                throw ValidationException::withMessages([
                    'duration_value' => 'Cannot extend stay: another reservation is already scheduled during that extended time.',
                ]);
            }

            return (int) DB::table('booking_extensions')->insertGetId([
                'booking_id' => $record->id,
                'user_id' => $request->user()->id,
                'duration_type' => $extCalc['duration_type'],
                'duration_value' => $extCalc['duration_value'],
                'previous_end_at' => $extCalc['previous_end_utc'],
                'requested_end_at' => $extCalc['requested_end_utc'],
                'additional_price' => $extCalc['additional_price'],
                'payment_reference' => isset($validated['payment_reference']) && trim($validated['payment_reference']) !== ''
                    ? trim($validated['payment_reference'])
                    : null,
                'reason' => isset($validated['reason']) && trim($validated['reason']) !== ''
                    ? trim($validated['reason'])
                    : null,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $msg = 'Extension request submitted and awaiting Admin approval.';
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'extension_id' => $extId,
                'message' => $msg,
            ]);
        }

        return back()->with('status', $msg);
    }
}
