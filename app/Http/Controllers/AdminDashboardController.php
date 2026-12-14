<?php

namespace App\Http\Controllers;

use App\Support\ResortInventory;
use App\Support\SiteVideo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $pendingBookingsCount = DB::table('bookings')
            ->where('status', 'pending')
            ->count();

        $approvedBookingsCount = DB::table('bookings')
            ->where('status', 'approved')
            ->count();

        $grossRevenue = (float) DB::table('payments')
            ->where('status', 'paid')
            ->sum('amount');

        $approvedRefundsTotal = (float) DB::table('refund_requests')
            ->where('status', 'approved')
            ->sum('approved_amount');

        $netRevenue = max(0, round($grossRevenue - $approvedRefundsTotal, 2));

        $pendingRefundsCount = DB::table('refund_requests')
            ->where('status', 'pending')
            ->count();

        $unreadMessagesCount = DB::table('chat_messages')
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->count();

        $customersCount = DB::table('users')
            ->where('role', 'customer')
            ->count();

        $inventory = $this->inventorySummary();
        $weeklySeries = $this->weeklySeries();
        $monthlySeries = $this->monthlySeries();
        $categoryBreakdown = $this->categoryBreakdown();
        $upcomingBookings = $this->upcomingSchedule($today);
        $pendingBookings = $this->recentPendingBookings();
        $pendingRefunds = $this->recentPendingRefunds();
        $todaySnapshot = $this->todaySnapshot($today);
        $paymentCounts = $this->paymentStatusSummary();
        $topListings = $this->topBookedListings();
        $recentCheckOuts = $this->recentCheckOuts();
        $recentChats = $this->recentCustomerMessages();
        $promoVideo = SiteVideo::current();

        return view('admin.dashboard', [
            'kpis' => [
                'pending_bookings' => $pendingBookingsCount,
                'approved_bookings' => $approvedBookingsCount,
                'gross_revenue' => $grossRevenue,
                'approved_refunds' => $approvedRefundsTotal,
                'net_revenue' => $netRevenue,
                'pending_refunds' => $pendingRefundsCount,
                'unread_messages' => $unreadMessagesCount,
                'customers' => $customersCount,
                'available_units' => $inventory['available'],
                'total_units' => $inventory['total'],
                'maintenance_units' => $inventory['maintenance'],
                'this_week_revenue' => $weeklySeries[array_key_last($weeklySeries)]['revenue'] ?? 0.0,
                'this_month_revenue' => $monthlySeries[array_key_last($monthlySeries)]['revenue'] ?? 0.0,
            ],
            'maintenanceItems' => $inventory['maintenance_items'],
            'weeklySeries' => $weeklySeries,
            'monthlySeries' => $monthlySeries,
            'categoryBreakdown' => $categoryBreakdown,
            'upcomingBookings' => $upcomingBookings,
            'pendingBookings' => $pendingBookings,
            'pendingRefunds' => $pendingRefunds,
            'todaySnapshot' => $todaySnapshot,
            'paymentCounts' => $paymentCounts,
            'topListings' => $topListings,
            'recentCheckOuts' => $recentCheckOuts,
            'recentChats' => $recentChats,
            'promoVideo' => $promoVideo,
        ]);
    }

    private function inventorySummary(): array
    {
        $available = 0;
        $total = 0;
        $maintenanceItems = collect();

        foreach (ResortInventory::categories() as $slug => $definition) {
            $rows = DB::table($definition['table'])
                ->select('id', $definition['name_field'].' as name', 'status')
                ->get();

            $total += $rows->count();
            $available += $rows->where('status', 'available')->count();

            foreach ($rows->where('status', 'maintenance') as $item) {
                $maintenanceItems->push((object) [
                    'id' => $item->id,
                    'name' => $item->name,
                    'category' => $slug,
                    'category_label' => $definition['singular'],
                ]);
            }
        }

        return [
            'available' => $available,
            'total' => $total,
            'maintenance' => $maintenanceItems->count(),
            'maintenance_items' => $maintenanceItems,
        ];
    }

    private function weeklySeries(): array
    {
        $startWeek = now()->startOfWeek(Carbon::MONDAY)->subWeeks(5);
        $buckets = [];

        for ($i = 0; $i < 6; $i++) {
            $weekStart = $startWeek->copy()->addWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
            $key = $weekStart->format('Y-m-d');
            $buckets[$key] = [
                'label' => $weekStart->format('M j'),
                'full_label' => $weekStart->format('M j').' – '.$weekEnd->format('M j, Y'),
                'revenue' => 0.0,
                'bookings' => 0,
            ];
        }

        return $this->populateAndScaleSeries(
            $buckets,
            $startWeek,
            static fn (Carbon $date): string => $date->startOfWeek(Carbon::MONDAY)->format('Y-m-d')
        );
    }

    private function monthlySeries(): array
    {
        $startMonth = now()->startOfMonth()->subMonths(5);
        $buckets = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $buckets[$key] = [
                'label' => $month->format('M'),
                'full_label' => $month->format('M Y'),
                'revenue' => 0.0,
                'bookings' => 0,
            ];
        }

        return $this->populateAndScaleSeries(
            $buckets,
            $startMonth,
            static fn (Carbon $date): string => $date->format('Y-m')
        );
    }

    /**
     * @param  callable(Carbon): string  $bucketKeyFor
     */
    private function populateAndScaleSeries(array $buckets, Carbon $since, callable $bucketKeyFor): array
    {
        $payments = DB::table('payments')
            ->where('status', 'paid')
            ->where('created_at', '>=', $since->toDateTimeString())
            ->select('amount', 'created_at')
            ->get();

        foreach ($payments as $payment) {
            $key = $bucketKeyFor(Carbon::parse($payment->created_at));
            if (isset($buckets[$key])) {
                $buckets[$key]['revenue'] += (float) $payment->amount;
            }
        }

        $bookings = DB::table('bookings')
            ->where('created_at', '>=', $since->toDateTimeString())
            ->select('created_at')
            ->get();

        foreach ($bookings as $booking) {
            $key = $bucketKeyFor(Carbon::parse($booking->created_at));
            if (isset($buckets[$key])) {
                $buckets[$key]['bookings']++;
            }
        }

        $maxRevenue = max(array_column($buckets, 'revenue') ?: [0]);

        foreach ($buckets as &$entry) {
            $entry['revenue_pct'] = $maxRevenue > 0 && $entry['revenue'] > 0
                ? max(6, (int) round(($entry['revenue'] / $maxRevenue) * 100))
                : 0;
        }
        unset($entry);

        return array_values($buckets);
    }

    private function categoryBreakdown(): array
    {
        $categories = [
            'rooms' => ['label' => 'Rooms', 'column' => 'room_id'],
            'cottages' => ['label' => 'Cottages', 'column' => 'cottage_id'],
            'events' => ['label' => 'Event halls', 'column' => 'event_hall_id'],
        ];

        $totalCount = max(1, DB::table('bookings')->count());
        $breakdown = [];

        foreach ($categories as $slug => $meta) {
            $count = DB::table('bookings')
                ->whereNotNull($meta['column'])
                ->count();

            $approvedTotal = (float) DB::table('bookings')
                ->whereNotNull($meta['column'])
                ->whereIn('status', ['approved', 'checked_out'])
                ->sum('total_price');

            $breakdown[] = [
                'slug' => $slug,
                'label' => $meta['label'],
                'count' => $count,
                'share' => (int) round(($count / $totalCount) * 100),
                'approved_total' => $approvedTotal,
            ];
        }

        return $breakdown;
    }

    private function upcomingSchedule(string $today)
    {
        return DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'approved')
            ->where(function ($query) use ($today): void {
                $query
                    ->where(function ($stay) use ($today): void {
                        $stay->whereNotNull('bookings.check_in')
                            ->where('bookings.check_in', '>=', $today);
                    })
                    ->orWhere(function ($event) use ($today): void {
                        $event->whereNotNull('bookings.event_date')
                            ->where('bookings.event_date', '>=', $today);
                    });
            })
            ->select(
                'bookings.id',
                'bookings.room_id',
                'bookings.cottage_id',
                'bookings.event_hall_id',
                'bookings.event_type',
                'bookings.check_in',
                'bookings.check_out',
                'bookings.event_date',
                'bookings.start_time',
                'bookings.end_time',
                'bookings.guests',
                'users.name as customer_name',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByRaw('COALESCE(bookings.check_in, bookings.event_date) ASC')
            ->limit(6)
            ->get();
    }

    private function recentPendingBookings()
    {
        return DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'pending')
            ->select(
                'bookings.id',
                'bookings.room_id',
                'bookings.cottage_id',
                'bookings.event_hall_id',
                'bookings.check_in',
                'bookings.check_out',
                'bookings.event_date',
                'bookings.total_price',
                'bookings.payment_reference',
                'bookings.payment_proof_path',
                'bookings.created_at',
                'users.name as customer_name',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('bookings.created_at')
            ->limit(5)
            ->get();
    }

    private function recentPendingRefunds()
    {
        return DB::table('refund_requests')
            ->join('users', 'refund_requests.user_id', '=', 'users.id')
            ->join('bookings', 'refund_requests.booking_id', '=', 'bookings.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('refund_requests.status', 'pending')
            ->select(
                'refund_requests.id',
                'refund_requests.requested_amount',
                'refund_requests.reason',
                'refund_requests.created_at',
                'users.name as customer_name',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('refund_requests.created_at')
            ->limit(5)
            ->get();
    }

    private function todaySnapshot(string $today): array
    {
        $checkInsToday = DB::table('bookings')
            ->where('status', 'approved')
            ->where('check_in', $today)
            ->count();

        $checkOutsToday = DB::table('bookings')
            ->where(function ($query) use ($today): void {
                $query
                    ->where(function ($scheduled) use ($today): void {
                        $scheduled->where('status', 'approved')
                            ->where('check_out', $today);
                    })
                    ->orWhere(function ($completed) use ($today): void {
                        $completed->where('status', 'checked_out')
                            ->whereDate('checked_out_at', $today);
                    });
            })
            ->count();

        $eventsToday = DB::table('bookings')
            ->where('status', 'approved')
            ->where('event_date', $today)
            ->count();

        return [
            'check_ins' => $checkInsToday,
            'check_outs' => $checkOutsToday,
            'events' => $eventsToday,
        ];
    }

    private function paymentStatusSummary(): array
    {
        return [
            'pending_verification' => DB::table('bookings')->where('payment_status', 'pending_verification')->count(),
            'paid' => DB::table('bookings')->where('payment_status', 'paid')->count(),
            'refunded' => DB::table('bookings')->whereIn('payment_status', ['refunded', 'partially_refunded'])->count(),
        ];
    }

    private function topBookedListings()
    {
        return DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->whereIn('bookings.status', ['pending', 'approved', 'checked_out'])
            ->select(
                DB::raw("CASE WHEN bookings.room_id IS NOT NULL THEN 'Room' WHEN bookings.cottage_id IS NOT NULL THEN 'Cottage' ELSE 'Event hall' END AS category_label"),
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name'),
                DB::raw('COUNT(*) AS booking_count'),
                DB::raw("COALESCE(SUM(CASE WHEN bookings.status IN ('approved', 'checked_out') THEN bookings.total_price ELSE 0 END), 0) AS approved_revenue")
            )
            ->groupBy('bookings.room_id', 'bookings.cottage_id', 'bookings.event_hall_id', 'rooms.room_name', 'cottages.cottage_name', 'event_halls.hall_name')
            ->orderByDesc('booking_count')
            ->orderByDesc('approved_revenue')
            ->limit(5)
            ->get();
    }

    private function recentCheckOuts()
    {
        return DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'checked_out')
            ->select(
                'bookings.id',
                'bookings.checked_out_at',
                'bookings.check_in',
                'bookings.check_out',
                'bookings.event_date',
                'users.name as customer_name',
                'users.email as customer_email',
                DB::raw("CASE WHEN bookings.room_id IS NOT NULL THEN 'Room' WHEN bookings.cottage_id IS NOT NULL THEN 'Cottage' ELSE 'Event hall' END AS category_label"),
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('bookings.checked_out_at')
            ->limit(6)
            ->get();
    }

    private function recentCustomerMessages()
    {
        return DB::table('chat_threads')
            ->join('users', 'chat_threads.customer_id', '=', 'users.id')
            ->leftJoin('chat_messages', 'chat_messages.customer_id', '=', 'chat_threads.customer_id')
            ->select(
                'chat_threads.customer_id',
                'users.name as customer_name',
                DB::raw('COALESCE(MAX(chat_messages.created_at), chat_threads.updated_at) AS last_activity'),
                DB::raw("COALESCE(SUM(CASE WHEN chat_messages.sender_role = 'customer' AND chat_messages.read_at IS NULL THEN 1 ELSE 0 END), 0) AS unread_count"),
                DB::raw('(SELECT latest.message FROM chat_messages AS latest WHERE latest.customer_id = chat_threads.customer_id ORDER BY latest.id DESC LIMIT 1) AS last_message')
            )
            ->groupBy('chat_threads.customer_id', 'chat_threads.updated_at', 'users.name')
            ->orderByDesc('last_activity')
            ->limit(4)
            ->get();
    }
}
