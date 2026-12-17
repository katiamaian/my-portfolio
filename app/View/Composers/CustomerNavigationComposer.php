<?php

namespace App\View\Composers;

use App\Support\BookingMonitoring;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerNavigationComposer
{
    public function compose(View $view): void
    {
        $userId = auth()->id();

        if ($userId === null) {
            $view->with([
                'customerTotalBookings' => 0,
                'customerUnreadCount' => 0,
                'bookingNotificationCount' => 0,
                'latestBookingNotification' => null,
                'customerMonitoringAlerts' => [],
                'customerNotificationCount' => 0,
            ]);

            return;
        }

        $customerTotalBookings = DB::table('bookings')
            ->where('user_id', $userId)
            ->count();

        $customerUnreadCount = DB::table('chat_messages')
            ->where('customer_id', $userId)
            ->where('sender_role', 'admin')
            ->whereNull('read_at')
            ->count();

        $bookingNotificationCount = DB::table('bookings')
            ->where('user_id', $userId)
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNull('customer_notification_read_at')
            ->count();

        $latestBookingNotification = DB::table('bookings')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->where('bookings.user_id', $userId)
            ->whereIn('bookings.status', ['approved', 'rejected'])
            ->whereNull('bookings.customer_notification_read_at')
            ->select(
                'bookings.status',
                'bookings.id',
                DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name')
            )
            ->orderByDesc('bookings.updated_at')
            ->first();

        $monitoringSnapshot = BookingMonitoring::snapshot((int) $userId);
        $customerMonitoringAlerts = $monitoringSnapshot['alerts'];
        $customerNotificationCount = $customerUnreadCount + $bookingNotificationCount + count($customerMonitoringAlerts);

        $view->with([
            'customerTotalBookings' => $customerTotalBookings,
            'customerUnreadCount' => $customerUnreadCount,
            'bookingNotificationCount' => $bookingNotificationCount,
            'latestBookingNotification' => $latestBookingNotification,
            'customerMonitoringAlerts' => $customerMonitoringAlerts,
            'customerNotificationCount' => $customerNotificationCount,
        ]);
    }
}
