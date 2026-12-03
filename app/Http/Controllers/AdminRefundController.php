<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminRefundController extends Controller
{
    public function index(): View
    {
        $requests = DB::table('refund_requests')
            ->join('users as customers', 'refund_requests.user_id', '=', 'customers.id')
            ->join('bookings', 'refund_requests.booking_id', '=', 'bookings.id')
            ->leftJoin('users as reviewers', 'refund_requests.reviewed_by', '=', 'reviewers.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->select(
                'refund_requests.*',
                'customers.name as customer_name',
                'reviewers.name as reviewer_name',
                'bookings.status as booking_status',
                'bookings.payment_status',
                'bookings.payment_reference',
                'bookings.payment_proof_path',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByRaw("CASE WHEN refund_requests.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('refund_requests.created_at')
            ->get();

        return view('admin.refunds.index', ['requests' => $requests]);
    }

    public function update(Request $request, int $refund): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'approved_amount' => ['required_if:status,approved', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'inconvenience_fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $refund, $validated): void {
            $refundRequest = DB::table('refund_requests')
                ->where('id', $refund)
                ->lockForUpdate()
                ->first();

            abort_if($refundRequest === null, 404);
            if ($refundRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'This request has already been reviewed.',
                ]);
            }

            $booking = DB::table('bookings')
                ->where('id', $refundRequest->booking_id)
                ->lockForUpdate()
                ->first();
            abort_if($booking === null, 404);

            $approvedAmount = (float) ($validated['approved_amount'] ?? 0);
            $inconvenienceFee = (float) ($validated['inconvenience_fee'] ?? 0);
            if ($validated['status'] === 'approved'
                && $approvedAmount + $inconvenienceFee > (float) $refundRequest->requested_amount) {
                throw ValidationException::withMessages([
                    'approved_amount' => 'The refund and fee combined cannot exceed the amount submitted for this booking.',
                ]);
            }

            $now = now();
            DB::table('refund_requests')->where('id', $refundRequest->id)->update([
                'status' => $validated['status'],
                'approved_amount' => $validated['status'] === 'approved' ? $approvedAmount : 0,
                'inconvenience_fee' => $validated['status'] === 'approved' ? $inconvenienceFee : 0,
                'admin_note' => isset($validated['admin_note']) ? trim($validated['admin_note']) : null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => $now,
                'updated_at' => $now,
            ]);

            $bookingUpdate = [
                'cancellation_status' => $validated['status'],
                'cancellation_processed_at' => $now,
                'updated_at' => $now,
            ];
            if ($validated['status'] === 'approved') {
                $bookingUpdate['status'] = 'cancelled';
                $bookingUpdate['refund_amount'] = $approvedAmount;
                $bookingUpdate['inconvenience_fee'] = $inconvenienceFee;
                if ($approvedAmount > 0) {
                    $bookingUpdate['payment_status'] = $approvedAmount >= (float) $refundRequest->requested_amount
                        ? 'refunded'
                        : 'partially_refunded';
                }
            }

            DB::table('bookings')->where('id', $booking->id)->update($bookingUpdate);
        });

        return redirect()
            ->route('admin.refunds.index')
            ->with('status', 'Refund request '.$validated['status'].'. Process any approved refund manually with the customer.');
    }
}
