<?php

namespace App\Http\Controllers;

use App\Support\BookingPaymentSummary;
use App\Support\ResortInventory;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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

        return view('booking.create', [
            'category' => $category,
            'definition' => $definition,
            'item' => $inventoryItem,
        ]);
    }

    public function store(Request $request, string $category, int $item): RedirectResponse
    {
        $definition = ResortInventory::definition($category);
        $inventoryItem = ResortInventory::item($category, $item);

        abort_unless($inventoryItem->status === 'available', 404);

        $rules = [
            'guests' => ['required', 'integer', 'min:1', 'max:'.$inventoryItem->capacity],
        ];

        if ($category === 'events') {
            $rules += [
                'event_type' => ['required', 'string', 'max:100'],
                'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ];
        } else {
            $rules += [
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            ];
        }
        $rules += [
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        $validated = Validator::make($request->all(), $rules)->validate();
        $paymentProofPath = $request->file('payment_proof')->store('payment-proofs', 'local');
        if (! \is_string($paymentProofPath)) {
            throw new \RuntimeException('The payment screenshot could not be stored.');
        }

        $bookingColumn = $definition['booking_column'];

        $bookingData = [
            'user_id' => Auth::id(),
            'room_id' => $category === 'rooms' ? $item : null,
            'cottage_id' => $category === 'cottages' ? $item : null,
            'event_hall_id' => $category === 'events' ? $item : null,
            'event_type' => $validated['event_type'] ?? null,
            'check_in' => $validated['check_in'] ?? null,
            'check_out' => $validated['check_out'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'guests' => $validated['guests'],
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'payment_reference' => trim($validated['payment_reference']),
            'payment_proof_path' => $paymentProofPath,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        try {
            DB::transaction(function () use ($category, $bookingColumn, $item, $validated, $inventoryItem, $bookingData): void {
                $overlap = DB::table('bookings')
                    ->where($bookingColumn, $item)
                    ->whereIn('status', ['pending', 'approved']);

                if ($category === 'events') {
                    $overlap
                        ->where('event_date', $validated['event_date'])
                        ->where('start_time', '<', $validated['end_time'])
                        ->where('end_time', '>', $validated['start_time']);

                    if ($overlap->exists()) {
                        throw ValidationException::withMessages([
                            'event_date' => 'This venue is already reserved for part of that time.',
                        ]);
                    }

                    $bookingData['total_price'] = (float) $inventoryItem->price;
                } else {
                    $overlap
                        ->where('check_in', '<', $validated['check_out'])
                        ->where('check_out', '>', $validated['check_in']);

                    if ($overlap->exists()) {
                        throw ValidationException::withMessages([
                            'check_in' => 'This item is already reserved for part of those dates.',
                        ]);
                    }

                    $nights = (int) Carbon::parse($validated['check_in'])
                        ->diffInDays(Carbon::parse($validated['check_out']));
                    $bookingData['total_price'] = round($nights * (float) $inventoryItem->price, 2);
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
            ->with('status', 'Your booking request was sent and is pending resort review.');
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
                } elseif ($row->status === 'approved') {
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
            $query->where('bookings.status', 'approved');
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

            if ($record->status !== 'approved') {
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
}
