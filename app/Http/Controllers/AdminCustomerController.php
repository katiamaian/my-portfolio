<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BookingPaymentSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');

        $bookingCounts = DB::table('bookings')
            ->select('user_id', DB::raw('COUNT(*) AS booking_count'))
            ->groupBy('user_id');

        $query = DB::table('users')
            ->leftJoinSub($bookingCounts, 'booking_counts', 'users.id', '=', 'booking_counts.user_id')
            ->where('users.role', 'customer')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.profile_photo_path',
                'users.created_at',
                DB::raw('COALESCE(booking_counts.booking_count, 0) AS booking_count')
            );

        if ($search !== '') {
            $query->where(function ($customerQuery) use ($search): void {
                $term = '%'.$search.'%';
                $customerQuery
                    ->where('users.name', 'like', $term)
                    ->orWhere('users.email', 'like', $term)
                    ->orWhere('users.phone', 'like', $term);
            });
        }

        return view('admin.customers.index', [
            'customers' => $query->orderByDesc('users.created_at')->paginate(15)->withQueryString(),
            'customerCount' => DB::table('users')->where('role', 'customer')->count(),
            'search' => $search,
        ]);
    }

    public function show(Request $request, int $customer): View
    {
        $customerRecord = User::query()
            ->where('role', 'customer')
            ->findOrFail($customer);

        $historyFilter = (string) $request->query('history', 'all');
        if (! \in_array($historyFilter, ['all', 'active', 'completed', 'cancelled'], true)) {
            $historyFilter = 'all';
        }

        $allBookings = DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.user_id', $customerRecord->id)
            ->select(
                'bookings.*',
                DB::raw("CASE WHEN bookings.room_id IS NOT NULL THEN 'Room' WHEN bookings.cottage_id IS NOT NULL THEN 'Cottage' ELSE 'Event' END AS category_label"),
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->selectSub(BookingPaymentSummary::paidAmountSubquery(), 'amount_paid')
            ->orderByDesc('bookings.created_at')
            ->get();

        $summary = [
            'all' => $allBookings->count(),
            'active' => $allBookings->whereIn('status', ['pending', 'approved', 'expired'])->count(),
            'completed' => $allBookings->where('status', 'checked_out')->count(),
            'cancelled' => $allBookings->whereIn('status', ['cancelled', 'rejected'])->count(),
            'total_spent' => (float) $allBookings->whereIn('status', ['approved', 'expired', 'checked_out'])->sum('amount_paid'),
        ];

        $filteredBookings = match ($historyFilter) {
            'active' => $allBookings->whereIn('status', ['pending', 'approved', 'expired'])->values(),
            'completed' => $allBookings->where('status', 'checked_out')->values(),
            'cancelled' => $allBookings->whereIn('status', ['cancelled', 'rejected'])->values(),
            default => $allBookings,
        };

        return view('admin.customers.show', [
            'customer' => $customerRecord,
            'bookings' => $filteredBookings,
            'historyFilter' => $historyFilter,
            'historySummary' => $summary,
        ]);
    }
}
