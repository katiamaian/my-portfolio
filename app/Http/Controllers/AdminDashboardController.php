<?php

namespace App\Http\Controllers;

use App\Support\BookingAvailabilityCalendar;
use App\Support\BookingMonitoring;
use App\Support\ResortInventory;
use App\Support\SiteVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    private const DISPLAY_TIMEZONE = 'Asia/Manila';

    public function index(Request $request): View
    {
        $payload = $this->buildDashboardPayload($request);
        $payload['calendar'] = BookingAvailabilityCalendar::build($request->only([
            'view',
            'date',
            'category',
            'status',
            'facility',
            'q',
        ]));

        return view('admin.dashboard', $payload);
    }

    public function analytics(Request $request): JsonResponse
    {
        return response()->json($this->buildDashboardPayload($request));
    }

    public function monitoringFeed(): JsonResponse
    {
        return response()->json(BookingMonitoring::snapshot());
    }

    public function calendarAvailability(Request $request): JsonResponse
    {
        return response()->json(BookingAvailabilityCalendar::build($request->only([
            'view',
            'date',
            'category',
            'status',
            'facility',
            'q',
        ])));
    }

    private function buildDashboardPayload(Request $request): array
    {
        $displayTz = self::DISPLAY_TIMEZONE;
        $dbTz = (string) config('app.timezone', 'UTC');

        $period = (string) $request->query('period', 'month');
        if (! \in_array($period, ['day', 'week', 'month'], true)) {
            $period = 'month';
        }

        $rawDate = $request->query('date');
        try {
            $anchor = \is_string($rawDate) && trim($rawDate) !== ''
                ? Carbon::parse(trim($rawDate), $displayTz)->startOfDay()
                : Carbon::now($displayTz)->startOfDay();
        } catch (\Throwable) {
            $anchor = Carbon::now($displayTz)->startOfDay();
        }

        [$periodStart, $periodEnd, $rangeLabel] = match ($period) {
            'day' => [
                $anchor->copy()->startOfDay(),
                $anchor->copy()->endOfDay(),
                $anchor->format('M j, Y'),
            ],
            'week' => [
                $weekStart = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
                $weekStart->format('M j').' – '.$weekEnd->format('M j, Y').' (Mon–Sun)',
            ],
            default => [
                $anchor->copy()->startOfMonth()->startOfDay(),
                $anchor->copy()->endOfMonth()->endOfDay(),
                $anchor->format('F Y'),
            ],
        };

        $dbStart = $periodStart->copy()->setTimezone($dbTz)->toDateTimeString();
        $dbEnd = $periodEnd->copy()->setTimezone($dbTz)->toDateTimeString();
        $dateStartStr = $periodStart->toDateString();
        $dateEndStr = $periodEnd->toDateString();
        $today = Carbon::now($displayTz)->toDateString();

        $prevAnchor = match ($period) {
            'day' => $anchor->copy()->subDay()->toDateString(),
            'week' => $anchor->copy()->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            default => $anchor->copy()->startOfMonth()->subMonth()->toDateString(),
        };
        $nextAnchor = match ($period) {
            'day' => $anchor->copy()->addDay()->toDateString(),
            'week' => $anchor->copy()->startOfWeek(Carbon::MONDAY)->addWeek()->toDateString(),
            default => $anchor->copy()->startOfMonth()->addMonth()->toDateString(),
        };

        // Filtered booking transaction metrics (by booking created_at in selected range)
        $totalTransactions = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->count();

        $completedTransactions = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->whereIn('status', ['approved', 'expired', 'checked_out'])
            ->count();

        $pendingBookingsCount = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->where('status', 'pending')
            ->count();

        $approvedBookingsCount = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->whereIn('status', ['approved', 'expired'])
            ->count();

        $checkedOutCount = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->where('status', 'checked_out')
            ->count();

        $cancelledTransactions = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->where('status', 'cancelled')
            ->count();

        $rejectedTransactions = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->where('status', 'rejected')
            ->count();

        $grossRevenue = (float) DB::table('payments')
            ->where('status', 'paid')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->sum('amount');

        $approvedRefundsTotal = (float) DB::table('refund_requests')
            ->where('status', 'approved')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->sum('approved_amount');

        $netRevenue = max(0, round($grossRevenue - $approvedRefundsTotal, 2));

        $pendingRefundsCount = DB::table('refund_requests')
            ->where('status', 'pending')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->count();

        $unreadMessagesCount = DB::table('chat_messages')
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->count();

        $customersInPeriod = DB::table('users')
            ->where('role', 'customer')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->count();

        $totalCustomersOverall = DB::table('users')
            ->where('role', 'customer')
            ->count();

        $inventory = $this->inventorySummary();
        $dynamicSeries = $this->dynamicPeriodSeries($period, $periodStart, $periodEnd, $displayTz, $dbTz);
        $weeklySeries = $this->weeklySeries($anchor, $displayTz, $dbTz);
        $monthlySeries = $this->monthlySeries($anchor, $displayTz, $dbTz);
        $categoryBreakdown = $this->categoryBreakdown($dbStart, $dbEnd);
        $upcomingBookings = $this->scheduleInRange($dateStartStr, $dateEndStr);
        $pendingBookings = $this->recentPendingBookings($dbStart, $dbEnd);
        $pendingRefunds = $this->recentPendingRefunds($dbStart, $dbEnd);
        $todaySnapshot = $this->periodSnapshot($dateStartStr, $dateEndStr, $dbStart, $dbEnd);
        $paymentCounts = $this->paymentStatusSummary($dbStart, $dbEnd);
        $topListings = $this->topBookedListings($dbStart, $dbEnd);
        $recentCheckOuts = $this->recentCheckOuts($dbStart, $dbEnd);
        $recentChats = $this->recentCustomerMessages($dbStart, $dbEnd);
        $monitoring = BookingMonitoring::snapshot();
        $promoVideo = SiteVideo::current();

        return [
            'filter' => [
                'period' => $period,
                'date' => $anchor->toDateString(),
                'month' => $anchor->format('Y-m'),
                'today' => $today,
                'prev_date' => $prevAnchor,
                'next_date' => $nextAnchor,
                'start_date' => $dateStartStr,
                'end_date' => $dateEndStr,
                'label' => $rangeLabel,
                'timezone' => $displayTz,
            ],
            'kpis' => [
                'customers' => $customersInPeriod,
                'customers_total' => $totalCustomersOverall,
                'total_transactions' => $totalTransactions,
                'completed_transactions' => $completedTransactions,
                'pending_bookings' => $pendingBookingsCount,
                'approved_bookings' => $approvedBookingsCount,
                'checked_out' => $checkedOutCount,
                'cancelled_transactions' => $cancelledTransactions,
                'rejected_transactions' => $rejectedTransactions,
                'gross_revenue' => $grossRevenue,
                'approved_refunds' => $approvedRefundsTotal,
                'net_revenue' => $netRevenue,
                'pending_refunds' => $pendingRefundsCount,
                'unread_messages' => $unreadMessagesCount,
                'available_units' => $inventory['available'],
                'total_units' => $inventory['total'],
                'maintenance_units' => $inventory['maintenance'],
                'this_week_revenue' => $weeklySeries[array_key_last($weeklySeries)]['revenue'] ?? 0.0,
                'this_month_revenue' => $monthlySeries[array_key_last($monthlySeries)]['revenue'] ?? 0.0,
            ],
            'maintenanceItems' => $inventory['maintenance_items'],
            'dynamicSeries' => $dynamicSeries,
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
            'monitoring' => $monitoring,
            'promoVideo' => $promoVideo,
        ];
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

    private function dynamicPeriodSeries(
        string $period,
        Carbon $periodStart,
        Carbon $periodEnd,
        string $displayTz,
        string $dbTz
    ): array {
        $buckets = [];

        if ($period === 'day') {
            for ($hour = 0; $hour < 24; $hour++) {
                $slot = $periodStart->copy()->addHours($hour);
                $key = $slot->format('H');
                $buckets[$key] = [
                    'label' => $slot->format('gA'),
                    'short_label' => $hour % 3 === 0 ? $slot->format('gA') : '',
                    'full_label' => $slot->format('M j, Y · g:00 A'),
                    'revenue' => 0.0,
                    'bookings' => 0,
                ];
            }

            return $this->populateAndScaleRangeSeries(
                $buckets,
                $periodStart,
                $periodEnd,
                $displayTz,
                $dbTz,
                static fn (Carbon $dt): string => $dt->format('H')
            );
        }

        if ($period === 'week') {
            for ($i = 0; $i < 7; $i++) {
                $day = $periodStart->copy()->addDays($i);
                $key = $day->toDateString();
                $buckets[$key] = [
                    'label' => $day->format('D'),
                    'short_label' => $day->format('D j'),
                    'full_label' => $day->format('l, M j, Y'),
                    'revenue' => 0.0,
                    'bookings' => 0,
                ];
            }

            return $this->populateAndScaleRangeSeries(
                $buckets,
                $periodStart,
                $periodEnd,
                $displayTz,
                $dbTz,
                static fn (Carbon $dt): string => $dt->toDateString()
            );
        }

        // Month: daily buckets from day 1 through end of month
        $daysInMonth = $periodStart->daysInMonth;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $day = $periodStart->copy()->day($d);
            $key = $day->toDateString();
            $buckets[$key] = [
                'label' => (string) $d,
                'short_label' => ($d === 1 || $d % 5 === 0 || $d === $daysInMonth) ? (string) $d : '',
                'full_label' => $day->format('M j, Y'),
                'revenue' => 0.0,
                'bookings' => 0,
            ];
        }

        return $this->populateAndScaleRangeSeries(
            $buckets,
            $periodStart,
            $periodEnd,
            $displayTz,
            $dbTz,
            static fn (Carbon $dt): string => $dt->toDateString()
        );
    }

    private function weeklySeries(Carbon $anchor, string $displayTz, string $dbTz): array
    {
        $endWeek = $anchor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
        $startWeek = $anchor->copy()->startOfWeek(Carbon::MONDAY)->subWeeks(5)->startOfDay();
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

        return $this->populateAndScaleRangeSeries(
            $buckets,
            $startWeek,
            $endWeek,
            $displayTz,
            $dbTz,
            static fn (Carbon $date): string => $date->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d')
        );
    }

    private function monthlySeries(Carbon $anchor, string $displayTz, string $dbTz): array
    {
        $endMonth = $anchor->copy()->endOfMonth()->endOfDay();
        $startMonth = $anchor->copy()->startOfMonth()->subMonths(5)->startOfDay();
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

        return $this->populateAndScaleRangeSeries(
            $buckets,
            $startMonth,
            $endMonth,
            $displayTz,
            $dbTz,
            static fn (Carbon $date): string => $date->format('Y-m')
        );
    }

    /**
     * @param  callable(Carbon): string  $bucketKeyFor
     */
    private function populateAndScaleRangeSeries(
        array $buckets,
        Carbon $rangeStart,
        Carbon $rangeEnd,
        string $displayTz,
        string $dbTz,
        callable $bucketKeyFor
    ): array {
        $dbStart = $rangeStart->copy()->setTimezone($dbTz)->toDateTimeString();
        $dbEnd = $rangeEnd->copy()->setTimezone($dbTz)->toDateTimeString();

        $payments = DB::table('payments')
            ->where('status', 'paid')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->select('amount', 'created_at')
            ->get();

        foreach ($payments as $payment) {
            $dt = Carbon::parse($payment->created_at, $dbTz)->setTimezone($displayTz);
            $key = $bucketKeyFor($dt);
            if (isset($buckets[$key])) {
                $buckets[$key]['revenue'] += (float) $payment->amount;
            }
        }

        $bookings = DB::table('bookings')
            ->whereBetween('created_at', [$dbStart, $dbEnd])
            ->select('created_at')
            ->get();

        foreach ($bookings as $booking) {
            $dt = Carbon::parse($booking->created_at, $dbTz)->setTimezone($displayTz);
            $key = $bucketKeyFor($dt);
            if (isset($buckets[$key])) {
                $buckets[$key]['bookings']++;
            }
        }

        $maxRevenue = max(array_column($buckets, 'revenue') ?: [0]);

        foreach ($buckets as &$entry) {
            $entry['revenue'] = round($entry['revenue'], 2);
            $entry['revenue_pct'] = $maxRevenue > 0 && $entry['revenue'] > 0
                ? max(6, (int) round(($entry['revenue'] / $maxRevenue) * 100))
                : 0;
        }
        unset($entry);

        return array_values($buckets);
    }

    private function categoryBreakdown(string $dbStart, string $dbEnd): array
    {
        $categories = [
            'rooms' => ['label' => 'Rooms', 'column' => 'room_id'],
            'cottages' => ['label' => 'Cottages', 'column' => 'cottage_id'],
            'events' => ['label' => 'Event halls', 'column' => 'event_hall_id'],
        ];

        $totalCount = max(
            1,
            DB::table('bookings')
                ->whereBetween('created_at', [$dbStart, $dbEnd])
                ->count()
        );
        $breakdown = [];

        foreach ($categories as $slug => $meta) {
            $count = DB::table('bookings')
                ->whereNotNull($meta['column'])
                ->whereBetween('created_at', [$dbStart, $dbEnd])
                ->count();

            $approvedTotal = (float) DB::table('bookings')
                ->whereNotNull($meta['column'])
                ->whereBetween('created_at', [$dbStart, $dbEnd])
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

    private function scheduleInRange(string $startDate, string $endDate)
    {
        return DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'approved')
            ->where(function ($query) use ($startDate, $endDate): void {
                $query
                    ->where(function ($stay) use ($startDate, $endDate): void {
                        $stay->whereNotNull('bookings.check_in')
                            ->where('bookings.check_in', '<=', $endDate)
                            ->where('bookings.check_out', '>=', $startDate);
                    })
                    ->orWhere(function ($event) use ($startDate, $endDate): void {
                        $event->whereNotNull('bookings.event_date')
                            ->whereBetween('bookings.event_date', [$startDate, $endDate]);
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

    private function recentPendingBookings(string $dbStart, string $dbEnd)
    {
        return DB::table('bookings')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'pending')
            ->whereBetween('bookings.created_at', [$dbStart, $dbEnd])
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

    private function recentPendingRefunds(string $dbStart, string $dbEnd)
    {
        return DB::table('refund_requests')
            ->join('users', 'refund_requests.user_id', '=', 'users.id')
            ->join('bookings', 'refund_requests.booking_id', '=', 'bookings.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('refund_requests.status', 'pending')
            ->whereBetween('refund_requests.created_at', [$dbStart, $dbEnd])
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

    private function periodSnapshot(string $startDate, string $endDate, string $dbStart, string $dbEnd): array
    {
        $checkIns = DB::table('bookings')
            ->where('status', 'approved')
            ->whereBetween('check_in', [$startDate, $endDate])
            ->count();

        $checkOuts = DB::table('bookings')
            ->where(function ($query) use ($startDate, $endDate, $dbStart, $dbEnd): void {
                $query
                    ->where(function ($scheduled) use ($startDate, $endDate): void {
                        $scheduled->where('status', 'approved')
                            ->whereBetween('check_out', [$startDate, $endDate]);
                    })
                    ->orWhere(function ($completed) use ($dbStart, $dbEnd): void {
                        $completed->where('status', 'checked_out')
                            ->whereBetween('checked_out_at', [$dbStart, $dbEnd]);
                    });
            })
            ->count();

        $events = DB::table('bookings')
            ->where('status', 'approved')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->count();

        return [
            'check_ins' => $checkIns,
            'check_outs' => $checkOuts,
            'events' => $events,
        ];
    }

    private function paymentStatusSummary(string $dbStart, string $dbEnd): array
    {
        return [
            'pending_verification' => DB::table('bookings')
                ->where('payment_status', 'pending_verification')
                ->whereBetween('created_at', [$dbStart, $dbEnd])
                ->count(),
            'paid' => DB::table('bookings')
                ->where('payment_status', 'paid')
                ->whereBetween('created_at', [$dbStart, $dbEnd])
                ->count(),
            'refunded' => DB::table('bookings')
                ->whereIn('payment_status', ['refunded', 'partially_refunded'])
                ->whereBetween('created_at', [$dbStart, $dbEnd])
                ->count(),
        ];
    }

    private function topBookedListings(string $dbStart, string $dbEnd)
    {
        return DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->whereIn('bookings.status', ['pending', 'approved', 'checked_out'])
            ->whereBetween('bookings.created_at', [$dbStart, $dbEnd])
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

    private function recentCheckOuts(string $dbStart, string $dbEnd)
    {
        return DB::table('bookings')
            ->join('users', 'bookings.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.status', 'checked_out')
            ->whereBetween('bookings.checked_out_at', [$dbStart, $dbEnd])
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

    private function recentCustomerMessages(string $dbStart, string $dbEnd)
    {
        return DB::table('chat_threads')
            ->join('users', 'chat_threads.customer_id', '=', 'users.id')
            ->join('chat_messages', 'chat_messages.customer_id', '=', 'chat_threads.customer_id')
            ->whereBetween('chat_messages.created_at', [$dbStart, $dbEnd])
            ->select(
                'chat_threads.customer_id',
                'users.name as customer_name',
                DB::raw('MAX(chat_messages.created_at) AS last_activity'),
                DB::raw("COALESCE(SUM(CASE WHEN chat_messages.sender_role = 'customer' AND chat_messages.read_at IS NULL THEN 1 ELSE 0 END), 0) AS unread_count"),
                DB::raw('(SELECT latest.message FROM chat_messages AS latest WHERE latest.customer_id = chat_threads.customer_id ORDER BY latest.id DESC LIMIT 1) AS last_message')
            )
            ->groupBy('chat_threads.customer_id', 'users.name')
            ->orderByDesc('last_activity')
            ->limit(4)
            ->get();
    }
}
