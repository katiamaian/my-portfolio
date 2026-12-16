<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomerRefundController extends Controller
{
    public function store(Request $request, int $booking): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 404);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $booking, $validated): void {
            $record = DB::table('bookings')
                ->where('id', $booking)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            abort_if($record === null, 404);
            $verifiedAmount = (float) DB::table('payments')
                ->where('booking_id', $record->id)
                ->where('status', 'paid')
                ->sum('amount');
            $hasPaymentProof = $record->payment_status === 'pending_verification'
                && \is_string($record->payment_reference)
                && trim($record->payment_reference) !== ''
                && \is_string($record->payment_proof_path)
                && $record->payment_proof_path !== ''
                && Storage::disk('local')->exists($record->payment_proof_path);
            $requestedAmount = max(
                $verifiedAmount,
                $hasPaymentProof ? (float) $record->total_price : 0
            );
            $canCancel = \in_array($record->status, ['pending', 'approved'], true)
                || ($record->status === 'rejected' && $requestedAmount > 0);

            if (! $canCancel || ! \in_array($record->cancellation_status, ['none', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'This booking cannot accept another cancellation or refund request.',
                ]);
            }

            $now = now();
            DB::table('refund_requests')->insert([
                'booking_id' => $record->id,
                'user_id' => $request->user()->id,
                'reason' => trim($validated['reason']),
                'requested_amount' => $requestedAmount,
                'approved_amount' => 0,
                'inconvenience_fee' => 0,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('bookings')->where('id', $record->id)->update([
                'cancellation_status' => 'pending',
                'cancellation_reason' => trim($validated['reason']),
                'cancellation_requested_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Cancellation and refund request sent for administrator review.');
    }
}
