<?php

namespace App\Http\Controllers;

use App\Support\BookingMonitoring;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSalesController extends Controller
{
    private const CATEGORY_COLUMNS = [
        'rooms' => 'room_id',
        'cottages' => 'cottage_id',
        'events' => 'event_hall_id',
    ];

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $report = $this->buildReport($filters);

        return view('admin.sales.index', [
            'filters' => $filters,
            'records' => $report['records'],
            'summary' => $report['summary'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $report = $this->buildReport($filters);
        $displayTz = BookingMonitoring::DISPLAY_TIMEZONE;
        $dbTz = (string) config('app.timezone', 'UTC');
        $nowDisplay = Carbon::now($displayTz);
        $filename = 'mitchells-park-sales-'.$nowDisplay->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($report, $filters, $displayTz, $dbTz, $nowDisplay): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM ensures Excel opens currency symbols and names cleanly.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ["Mitchell's Park Resort - Sales Report"]);
            fputcsv($handle, [
                'Date Range',
                ($filters['from'] ?? 'All').' to '.($filters['to'] ?? 'Present'),
                'Category',
                $filters['category'] ? ucfirst($filters['category']) : 'All',
                'Generated At',
                $nowDisplay->format('Y-m-d H:i:s').' ('.$displayTz.')',
            ]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Payment ID',
                'Booking ID',
                'Paid Date',
                'Customer Name',
                'Customer Email',
                'Category',
                'Item Name',
                'Booking Status',
                'Payment Method',
                'Reference Code',
                'Gross Paid (PHP)',
                'Approved Refund (PHP)',
                'Inconvenience Fee (PHP)',
                'Net Amount (PHP)',
            ]);

            foreach ($report['records'] as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->booking_id,
                    Carbon::parse($row->paid_at, $dbTz)->setTimezone($displayTz)->format('Y-m-d H:i'),
                    $this->safeCsvCell($row->customer_name),
                    $this->safeCsvCell($row->customer_email),
                    $row->category_label,
                    $this->safeCsvCell($row->item_name ?? 'Resort booking'),
                    ucfirst(str_replace('_', ' ', $row->booking_status)),
                    $this->safeCsvCell($row->payment_method),
                    $this->safeCsvCell($row->reference_code ?? ''),
                    number_format((float) $row->gross_amount, 2, '.', ''),
                    number_format((float) $row->refunded_amount, 2, '.', ''),
                    number_format((float) $row->inconvenience_fee, 2, '.', ''),
                    number_format((float) $row->net_amount, 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'TOTALS',
                '',
                '',
                $report['summary']['transactions'].' transactions',
                '',
                '',
                '',
                '',
                '',
                '',
                number_format($report['summary']['gross_sales'], 2, '.', ''),
                number_format($report['summary']['approved_refunds'], 2, '.', ''),
                number_format($report['summary']['inconvenience_fees'], 2, '.', ''),
                number_format($report['summary']['net_sales'], 2, '.', ''),
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'category' => ['nullable', Rule::in(array_keys(self::CATEGORY_COLUMNS))],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'category' => $validated['category'] ?? null,
        ];
    }

    /**
     * @return array{records: Collection<int, object>, summary: array<string, float|int>}
     */
    private function buildReport(array $filters): array
    {
        $displayTz = BookingMonitoring::DISPLAY_TIMEZONE;
        $dbTz = (string) config('app.timezone', 'UTC');

        $refundTotals = DB::table('refund_requests')
            ->where('status', 'approved')
            ->select(
                'booking_id',
                DB::raw('COALESCE(SUM(approved_amount), 0) AS refunded_amount'),
                DB::raw('COALESCE(SUM(inconvenience_fee), 0) AS inconvenience_fee')
            )
            ->groupBy('booking_id');

        $query = DB::table('payments')
            ->join('bookings', 'payments.booking_id', '=', 'bookings.id')
            ->join('users', 'payments.user_id', '=', 'users.id')
            ->leftJoin('rooms', 'bookings.room_id', '=', 'rooms.id')
            ->leftJoin('cottages', 'bookings.cottage_id', '=', 'cottages.id')
            ->leftJoin('event_halls', 'bookings.event_hall_id', '=', 'event_halls.id')
            ->leftJoinSub($refundTotals, 'refund_totals', 'bookings.id', '=', 'refund_totals.booking_id')
            ->where('payments.status', 'paid');

        if ($filters['from'] !== null) {
            $dbFrom = Carbon::parse($filters['from'], $displayTz)
                ->startOfDay()
                ->setTimezone($dbTz)
                ->toDateTimeString();
            $query->where('payments.created_at', '>=', $dbFrom);
        }

        if ($filters['to'] !== null) {
            $dbTo = Carbon::parse($filters['to'], $displayTz)
                ->endOfDay()
                ->setTimezone($dbTz)
                ->toDateTimeString();
            $query->where('payments.created_at', '<=', $dbTo);
        }

        if ($filters['category'] !== null) {
            $query->whereNotNull('bookings.'.self::CATEGORY_COLUMNS[$filters['category']]);
        }

        $remainingRefundByBooking = [];
        $feeAssignedForBooking = [];

        $records = $query->select(
            'payments.id',
            'payments.booking_id',
            'payments.amount as gross_amount',
            'payments.payment_method',
            'payments.reference_code',
            'payments.created_at as paid_at',
            'bookings.status as booking_status',
            'bookings.room_id',
            'bookings.cottage_id',
            'bookings.event_hall_id',
            'users.name as customer_name',
            'users.email as customer_email',
            DB::raw('COALESCE(rooms.room_name, cottages.cottage_name, event_halls.hall_name) AS item_name'),
            DB::raw('COALESCE(refund_totals.refunded_amount, 0) AS booking_refunded_amount'),
            DB::raw('COALESCE(refund_totals.inconvenience_fee, 0) AS booking_inconvenience_fee')
        )
            ->orderByDesc('payments.created_at')
            ->orderByDesc('payments.id')
            ->get()
            ->map(static function (object $row) use (&$remainingRefundByBooking, &$feeAssignedForBooking, $dbTz, $displayTz): object {
                $bookingId = (int) $row->booking_id;
                if (! \array_key_exists($bookingId, $remainingRefundByBooking)) {
                    $remainingRefundByBooking[$bookingId] = round((float) $row->booking_refunded_amount, 2);
                }

                $gross = round((float) $row->gross_amount, 2);
                $allocatedRefund = min($gross, max(0.0, $remainingRefundByBooking[$bookingId]));
                $remainingRefundByBooking[$bookingId] = round($remainingRefundByBooking[$bookingId] - $allocatedRefund, 2);

                if (! isset($feeAssignedForBooking[$bookingId])) {
                    $allocatedFee = round((float) $row->booking_inconvenience_fee, 2);
                    $feeAssignedForBooking[$bookingId] = true;
                } else {
                    $allocatedFee = 0.0;
                }

                $paidAtDisplay = Carbon::parse($row->paid_at, $dbTz)->setTimezone($displayTz);
                $row->paid_at_date = $paidAtDisplay->format('M j, Y');
                $row->paid_at_time = $paidAtDisplay->format('g:i A');
                $row->category_label = $row->room_id
                    ? 'Room'
                    : ($row->cottage_id ? 'Cottage' : 'Event hall');
                $row->refunded_amount = $allocatedRefund;
                $row->inconvenience_fee = $allocatedFee;
                $row->net_amount = max(0.0, round($gross - $allocatedRefund, 2));

                return $row;
            });

        $grossSales = round((float) $records->sum('gross_amount'), 2);
        $approvedRefunds = round((float) $records->sum('refunded_amount'), 2);
        $inconvenienceFees = round((float) $records->sum('inconvenience_fee'), 2);
        $netSales = max(0.0, round($grossSales - $approvedRefunds, 2));

        return [
            'records' => $records,
            'summary' => [
                'transactions' => $records->count(),
                'gross_sales' => $grossSales,
                'approved_refunds' => $approvedRefunds,
                'inconvenience_fees' => $inconvenienceFees,
                'net_sales' => $netSales,
            ],
        ];
    }

    private function safeCsvCell(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
