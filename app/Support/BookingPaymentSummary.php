<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class BookingPaymentSummary
{
    public static function paidAmountSubquery(): Builder
    {
        return DB::table('payments')
            ->selectRaw('COALESCE(SUM(payments.amount), 0)')
            ->whereColumn('payments.booking_id', 'bookings.id')
            ->where('payments.status', 'paid');
    }
}
