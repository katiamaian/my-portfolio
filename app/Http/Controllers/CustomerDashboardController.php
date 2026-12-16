<?php

namespace App\Http\Controllers;

use App\Support\BookingMonitoring;
use App\Support\ResortInventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $totalBookings = DB::table('bookings')
            ->where('user_id', $user->id)
            ->count();

        $pendingBookings = DB::table('bookings')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $approvedBookings = DB::table('bookings')
            ->where('user_id', $user->id)
            ->whereIn('status', ['approved', 'expired'])
            ->count();

        $monitoring = BookingMonitoring::snapshot($user->id);

        $unreadReplies = DB::table('chat_messages')
            ->where('customer_id', $user->id)
            ->where('sender_role', 'admin')
            ->whereNull('read_at')
            ->count();

        $recentBookings = DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.user_id', $user->id)
            ->select(
                'bookings.id',
                'bookings.room_id',
                'bookings.cottage_id',
                'bookings.event_hall_id',
                'bookings.check_in',
                'bookings.check_out',
                'bookings.event_date',
                'bookings.start_time',
                'bookings.end_time',
                'bookings.duration_type',
                'bookings.duration_value',
                'bookings.use_overnight_rate',
                'bookings.scheduled_start_at',
                'bookings.scheduled_end_at',
                'bookings.checked_in_at',
                'bookings.total_price',
                'bookings.status',
                'bookings.payment_status',
                'bookings.cancellation_status',
                'bookings.checked_out_at',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('bookings.created_at')
            ->limit(4)
            ->get();

        $featuredPicks = collect();
        foreach (ResortInventory::categories() as $slug => $definition) {
            $item = DB::table($definition['table'])
                ->where('status', 'available')
                ->orderBy($definition['name_field'])
                ->first();

            if ($item !== null) {
                $featuredPicks->push((object) [
                    'id' => $item->id,
                    'category' => $slug,
                    'category_label' => $definition['singular'],
                    'name' => $item->{$definition['name_field']},
                    'capacity' => $item->capacity,
                    'price' => $item->price,
                    'price_unit' => $definition['price_unit'],
                    'image' => $item->image,
                ]);
            }
        }

        return view('dashboard', [
            'user' => $user,
            'stats' => [
                'total' => $totalBookings,
                'pending' => $pendingBookings,
                'approved' => $approvedBookings,
                'unread_replies' => $unreadReplies,
            ],
            'recentBookings' => $recentBookings,
            'featuredPicks' => $featuredPicks,
            'monitoring' => $monitoring,
        ]);
    }

    public function monitoringFeed(Request $request): JsonResponse
    {
        abort_if($request->user()->isAdmin(), 404);

        return response()->json(BookingMonitoring::snapshot($request->user()->id));
    }
}
