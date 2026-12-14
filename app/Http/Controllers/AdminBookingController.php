<?php

namespace App\Http\Controllers;

use App\Support\BookingPaymentSummary;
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

    public function index(Request $request): View
    {
        $category = $request->query('category');
        $status = $request->query('status');
        abort_if(
            $category !== null && (! \is_string($category) || ! \array_key_exists($category, self::CATEGORY_COLUMNS)),
            404
        );
        abort_if(
            $status !== null && $status !== 'checked_out',
            404
        );

        $counts = [
            'all' => DB::table('bookings')->count(),
            'rooms' => DB::table('bookings')->whereNotNull('room_id')->count(),
            'cottages' => DB::table('bookings')->whereNotNull('cottage_id')->count(),
            'events' => DB::table('bookings')->whereNotNull('event_hall_id')->count(),
            'checked_out' => DB::table('bookings')->where('status', 'checked_out')->count(),
        ];

        $query = DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id');

        if ($category !== null) {
            $query->whereNotNull('bookings.'.self::CATEGORY_COLUMNS[$category]);
        }
        if ($status !== null) {
            $query->where('bookings.status', $status);
        }

        $bookings = $query->select(
            'bookings.*',
            'users.name as customer_name',
            'users.email as customer_email',
            DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
        )
            ->selectSub(BookingPaymentSummary::paidAmountSubquery(), 'amount_paid')
            ->orderByDesc($status === 'checked_out' ? 'bookings.checked_out_at' : 'bookings.created_at')
            ->get()
            ->map(static function (object $booking): object {
                $booking->category_key = $booking->room_id
                    ? 'rooms'
                    : ($booking->cottage_id ? 'cottages' : 'events');
                $booking->category_label = $booking->category_key === 'events'
                    ? 'Event hall'
                    : ($booking->category_key === 'rooms' ? 'Room' : 'Cottage');

                return $booking;
            });

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'category' => $category,
            'status' => $status,
            'counts' => $counts,
            'pendingCount' => DB::table('bookings')->where('status', 'pending')->count(),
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

    public function updateStatus(Request $request, int $booking): RedirectResponse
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
        $redirect = redirect()->route(
            'admin.bookings.index',
            \is_string($category) && \array_key_exists($category, self::CATEGORY_COLUMNS)
                ? ['category' => $category]
                : []
        );

        if (! $updated) {
            throw ValidationException::withMessages([
                'status' => 'This booking request has already been reviewed.',
            ]);
        }

        return $redirect->with('status', 'Booking request '.$validated['status'].'.');
    }
}
