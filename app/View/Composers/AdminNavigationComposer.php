<?php

namespace App\View\Composers;

use App\Support\BookingMonitoring;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminNavigationComposer
{
    public function compose(View $view): void
    {
        $adminUnreadCount = DB::table('chat_messages')
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->count();

        $pendingBookingCount = DB::table('bookings')
            ->where('status', 'pending')
            ->count();

        $pendingRefundCount = DB::table('refund_requests')
            ->where('status', 'pending')
            ->count();

        $monitoringSnapshot = BookingMonitoring::snapshot();
        $adminMonitoringAlerts = $monitoringSnapshot['alerts'];
        $adminNotificationCount = $adminUnreadCount + $pendingBookingCount + count($adminMonitoringAlerts);

        $view->with([
            'adminUnreadCount' => $adminUnreadCount,
            'pendingBookingCount' => $pendingBookingCount,
            'pendingRefundCount' => $pendingRefundCount,
            'adminMonitoringAlerts' => $adminMonitoringAlerts,
            'adminNotificationCount' => $adminNotificationCount,
        ]);
    }
}
