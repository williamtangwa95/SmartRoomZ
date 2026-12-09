<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CashReceive;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportDataService
{
    /**
     * Resolve start/end Carbon dates and human label from the selected period mode.
     *
     * @return array{
     *     period: string,
     *     start: Carbon,
     *     end: Carbon,
     *     startDate: string,
     *     endDate: string,
     *     periodLabel: string,
     *     periodDays: int,
     *     inputs: array<string, string>
     * }
     */
    public function resolvePeriod(Request $request): array
    {
        $now = Carbon::now('Africa/Nairobi');
        $period = (string) $request->input('period', 'this_month');
        $allowedPeriods = ['day', 'weekly', 'this_month', 'monthly', 'yearly', 'custom'];
        if (! in_array($period, $allowedPeriods, true)) {
            $period = 'this_month';
        }

        $dayInput = (string) $request->input('day_date', $now->toDateString());
        $weekInput = (string) $request->input('week_date', $now->toDateString());
        $monthInput = (string) $request->input('month_value', $now->format('Y-m'));
        $yearInput = (string) $request->input('year_value', $now->format('Y'));
        $customStart = (string) $request->input('start_date', $now->copy()->startOfMonth()->toDateString());
        $customEnd = (string) $request->input('end_date', $now->toDateString());
        $bookingStatus = strtolower(trim((string) $request->input('booking_status', 'all')));
        if (! in_array($bookingStatus, ['all', 'confirm', 'pending', 'released', 'cancel'], true)) {
            $bookingStatus = 'all';
        }
        $paymentStatus = strtolower(trim((string) $request->input('payment_status', 'all')));
        if (! in_array($paymentStatus, ['all', 'paid', 'advance', 'waiting', 'unpaid', 'cancelled'], true)) {
            $paymentStatus = 'all';
        }

        switch ($period) {
            case 'day':
                $start = Carbon::parse($dayInput, 'Africa/Nairobi')->startOfDay();
                $end = $start->copy()->endOfDay();
                $periodLabel = 'Daily Report — '.$start->format('d M Y');
                break;

            case 'weekly':
                $ref = Carbon::parse($weekInput, 'Africa/Nairobi');
                $start = $ref->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
                $end = $ref->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
                $periodLabel = 'Weekly Report — '.$start->format('d M Y').' to '.$end->format('d M Y');
                break;

            case 'monthly':
                $start = Carbon::createFromFormat('Y-m', $monthInput, 'Africa/Nairobi')->startOfMonth()->startOfDay();
                $end = $start->copy()->endOfMonth()->endOfDay();
                $periodLabel = 'Monthly Report — '.$start->format('F Y');
                break;

            case 'yearly':
                $yr = max(2000, min(2100, (int) $yearInput));
                $start = Carbon::create($yr, 1, 1, 0, 0, 0, 'Africa/Nairobi')->startOfDay();
                $end = Carbon::create($yr, 12, 31, 23, 59, 59, 'Africa/Nairobi')->endOfDay();
                $periodLabel = 'Yearly Report — '.$yr;
                break;

            case 'custom':
                $start = Carbon::parse($customStart, 'Africa/Nairobi')->startOfDay();
                $end = Carbon::parse($customEnd, 'Africa/Nairobi')->endOfDay();
                if ($end->lt($start)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                $periodLabel = 'Custom Report — '.$start->format('d M Y').' to '.$end->format('d M Y');
                break;

            case 'this_month':
            default:
                $start = $now->copy()->startOfMonth()->startOfDay();
                $end = $now->copy()->endOfMonth()->endOfDay();
                $periodLabel = 'This Month Report — '.$start->format('F Y');
                break;
        }

        $periodDays = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'periodLabel' => $periodLabel,
            'periodDays' => $periodDays,
            'inputs' => [
                'day_date' => $dayInput,
                'week_date' => $weekInput,
                'month_value' => $monthInput,
                'year_value' => $yearInput,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'booking_status' => $bookingStatus,
                'payment_status' => $paymentStatus,
            ],
        ];
    }

    /**
     * Build structured dataset, KPIs, and columns for the requested report type.
     *
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    public function buildReport(string $type, array $periodMeta): array
    {
        $startStr = $periodMeta['start']->format('Y-m-d H:i:s');
        $endStr = $periodMeta['end']->format('Y-m-d H:i:s');

        return match ($type) {
            'payments' => $this->buildPaymentReport($startStr, $endStr, $periodMeta),
            'rooms' => $this->buildRoomsReport($startStr, $endStr, $periodMeta),
            'handovers' => $this->buildHandoverReport($startStr, $endStr, $periodMeta),
            'expenses' => $this->buildExpensesReport($periodMeta),
            default => $this->buildBookingReport($startStr, $endStr, $periodMeta),
        };
    }

    /**
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    private function buildBookingReport(string $startStr, string $endStr, array $periodMeta): array
    {
        $bookings = Booking::query()
            ->with(['guest', 'room.roomType', 'payment.advances'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('checkindate', [$startStr, $endStr])
                    ->orWhere(function ($q2) use ($startStr, $endStr) {
                        $q2->where('checkindate', '<=', $endStr)
                            ->where('checkoutdate', '>=', $startStr);
                    });
            })
            ->orderByDesc('checkindate')
            ->get();

        $bookingStatusFilter = (string) ($periodMeta['inputs']['booking_status'] ?? 'all');
        $paymentStatusFilter = (string) ($periodMeta['inputs']['payment_status'] ?? 'all');

        if ($bookingStatusFilter !== 'all') {
            $bookings = $bookings->filter(
                fn (Booking $b) => strtolower((string) $b->bookingstatus) === $bookingStatusFilter
            )->values();
        }

        if ($paymentStatusFilter !== 'all') {
            $bookings = $bookings->filter(function (Booking $b) use ($paymentStatusFilter) {
                $resolved = strtolower((string) ($b->payment?->paymentstatus ?? ($b->bookingstatus === 'cancel' ? 'Cancelled' : 'Unpaid')));

                return $resolved === $paymentStatusFilter;
            })->values();
        }

        $totalBookings = $bookings->count();
        $confirmedCount = $bookings->whereIn('bookingstatus', ['confirm', 'released'])->count();
        $pendingCount = $bookings->where('bookingstatus', 'pending')->count();
        $cancelledCount = $bookings->where('bookingstatus', 'cancel')->count();
        $totalNights = (int) $bookings->sum('bookingdays');
        $totalValue = (float) $bookings->where('bookingstatus', '!=', 'cancel')->sum('totalprice');
        $totalRefunds = (float) $bookings->sum(fn (Booking $b) => (float) ($b->refund_amount ?? 0));
        $totalPaidCash = (float) $bookings->sum(
            fn (Booking $b) => (float) ($b->payment?->advances->sum(fn ($a) => (float) $a->adv_Amount) ?? 0)
        );
        $totalCancelled = (float) $bookings->where('bookingstatus', 'cancel')->sum('totalprice');
        $netCashPaid = max(0, $totalPaidCash - $totalRefunds);

        $rows = $bookings->values()->map(function (Booking $b, int $idx) {
            $guest = $b->guest;
            $currency = $guest?->currency ?? 'TZS.';
            $roomNum = $b->room?->roomnumber === 'Default' ? 'Unassigned' : '#'.$b->room?->roomnumber;

            return [
                'sn' => $idx + 1,
                'booking_id' => '#'.$b->bookingID,
                'guest' => $guest?->full_name ?? '—',
                'phone' => $guest?->phone ?? '—',
                'country' => $guest?->country ?? '—',
                'room' => $roomNum.' ('.($b->room?->roomType?->name ?? 'N/A').')',
                'check_in' => $b->date_in,
                'check_out' => $b->date_out,
                'days' => (int) $b->bookingdays,
                'booking_status' => ucfirst((string) $b->bookingstatus),
                'payment_status' => $b->payment?->paymentstatus ?? ($b->bookingstatus === 'cancel' ? 'Cancelled' : 'Unpaid'),
                'currency' => $currency,
                'amount' => (float) $b->totalprice,
                'refund' => (float) ($b->refund_amount ?? 0),
                'refund_method' => $b->refund_method,
            ];
        })->all();

        return [
            'type' => 'bookings',
            'title' => 'Booking Report',
            'periodLabel' => $periodMeta['periodLabel'],
            'kpis' => [
                ['label' => 'Total Bookings', 'value' => (string) $totalBookings, 'sub' => "{$totalNights} total nights", 'pill' => 'Bookings', 'theme' => 'kpi-blue', 'icon' => 'la-calendar-check-o'],
                ['label' => 'Confirmed', 'value' => (string) $confirmedCount, 'sub' => 'Approved reservations', 'pill' => 'Confirm', 'theme' => 'kpi-emerald', 'icon' => 'la-check-circle'],
                ['label' => 'Pending / Cancelled', 'value' => "{$pendingCount} / {$cancelledCount}", 'sub' => 'Pending vs cancelled', 'pill' => 'Queue', 'theme' => 'kpi-amber', 'icon' => 'la-clock-o'],
                ['label' => 'Booking Value', 'value' => 'Tsh. '.number_format($totalValue), 'sub' => 'Refunds: Tsh. '.number_format($totalRefunds), 'pill' => 'Value', 'theme' => 'kpi-crimson', 'icon' => 'la-money', 'money' => true],
            ],
            'columns' => ['SN', 'Booking #', 'Guest', 'Phone', 'Room & Category', 'Check-In', 'Check-Out', 'Days', 'Booking Status', 'Payment Status', 'Total Amount', 'Refund'],
            'rows' => $rows,
            'totals' => [
                'days' => $totalNights,
                'amount' => (float) $bookings->sum('totalprice'),
                'refund' => $totalRefunds,
                'paid' => $totalPaidCash,
                'cancelled' => $totalCancelled,
                'net_cash_paid' => $netCashPaid,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    private function buildPaymentReport(string $startStr, string $endStr, array $periodMeta): array
    {
        $payments = Payment::query()
            ->with(['booking.guest', 'booking.room.roomType', 'staff', 'advances'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('paymentDate', [$startStr, $endStr])
                    ->orWhereHas('advances', fn ($aq) => $aq->whereBetween('Adv_Date', [$startStr, $endStr]));
            })
            ->orderByDesc('paymentDate')
            ->get();

        $totalCount = $payments->count();
        $paidCount = $payments->where('paymentstatus', 'Paid')->count();
        $advanceCount = $payments->where('paymentstatus', 'Advance')->count();
        $waitingCount = $payments->where('paymentstatus', 'Waiting')->count();

        $sumTotalBill = 0.0;
        $sumPaid = 0.0;
        $sumRemain = 0.0;

        $rows = $payments->values()->map(function (Payment $p, int $idx) use (&$sumTotalBill, &$sumPaid, &$sumRemain) {
            $booking = $p->booking;
            $guest = $booking?->guest;
            $currency = $guest?->currency ?? 'TZS.';
            $bill = (float) ($booking?->totalprice ?? $p->amount ?? 0);
            $paid = (float) $p->advances->sum(fn ($a) => (float) $a->adv_Amount);
            $remain = max(0, $bill - $paid);

            $sumTotalBill += $bill;
            $sumPaid += $paid;
            $sumRemain += $remain;

            return [
                'sn' => $idx + 1,
                'payment_id' => '#'.$p->paymentID,
                'guest' => $guest?->full_name ?? '—',
                'phone' => $guest?->phone ?? '—',
                'room' => $booking?->room ? '#'.$booking->room->roomnumber : '—',
                'stay_period' => ($booking?->date_in && $booking?->date_out) ? ($booking->date_in.' → '.$booking->date_out) : '—',
                'days' => (int) ($booking?->bookingdays ?? 0),
                'date' => $p->paymentDate ? substr((string) $p->paymentDate, 0, 16) : '—',
                'method' => $p->paymentMethod ?: 'N/A',
                'status' => $p->paymentstatus,
                'staff' => $p->staff?->full_name ?? '—',
                'currency' => $currency,
                'bill' => $bill,
                'paid' => $paid,
                'remain' => $remain,
            ];
        })->all();

        return [
            'type' => 'payments',
            'title' => 'Payment Report',
            'periodLabel' => $periodMeta['periodLabel'],
            'kpis' => [
                ['label' => 'Total Collected', 'value' => 'Tsh. '.number_format($sumPaid), 'sub' => "Across {$totalCount} record(s)", 'pill' => 'Received', 'theme' => 'kpi-emerald', 'icon' => 'la-money', 'money' => true],
                ['label' => 'Remaining Balance', 'value' => 'Tsh. '.number_format($sumRemain), 'sub' => "{$advanceCount} advance, {$waitingCount} waiting", 'pill' => 'Balance', 'theme' => 'kpi-crimson', 'icon' => 'la-clock-o', 'money' => true],
                ['label' => 'Full Paid', 'value' => (string) $paidCount, 'sub' => 'Settled payments', 'pill' => 'Paid', 'theme' => 'kpi-blue', 'icon' => 'la-check-circle'],
                ['label' => 'Total Billed', 'value' => 'Tsh. '.number_format($sumTotalBill), 'sub' => 'Gross invoiced value', 'pill' => 'Billed', 'theme' => 'kpi-indigo', 'icon' => 'la-credit-card', 'money' => true],
            ],
            'columns' => ['SN', 'Pay #', 'Guest', 'Room', 'Reservation Details', 'Payment Date', 'Method', 'Status', 'Processed By', 'Total Bill', 'Amount Paid', 'Balance'],
            'rows' => $rows,
            'totals' => [
                'bill' => $sumTotalBill,
                'paid' => $sumPaid,
                'remain' => $sumRemain,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    private function buildRoomsReport(string $startStr, string $endStr, array $periodMeta): array
    {
        $rooms = Room::query()
            ->with('roomType')
            ->where('roomnumber', '!=', 'Default')
            ->orderBy('roomnumber')
            ->get();

        $periodBookings = Booking::query()
            ->with('payment.advances')
            ->whereIn('bookingstatus', ['confirm', 'released'])
            ->where('checkindate', '<=', $endStr)
            ->where('checkoutdate', '>=', $startStr)
            ->get()
            ->groupBy('roomID');

        $periodDays = (int) $periodMeta['periodDays'];
        $totalBookingsCount = 0;
        $totalOccupiedNights = 0;
        $totalRoomRevenue = 0.0;

        $rows = $rooms->values()->map(function (Room $room, int $idx) use (
            $periodBookings,
            $periodDays,
            &$totalBookingsCount,
            &$totalOccupiedNights,
            &$totalRoomRevenue
        ) {
            $roomBookings = $periodBookings->get($room->roomID, collect());
            $bookingsCount = $roomBookings->count();
            $nights = (int) $roomBookings->sum('bookingdays');
            $revenue = (float) $roomBookings->sum('totalprice');
            $utilization = $periodDays > 0 ? min(100, (int) round(($nights / $periodDays) * 100)) : 0;

            $totalBookingsCount += $bookingsCount;
            $totalOccupiedNights += $nights;
            $totalRoomRevenue += $revenue;

            return [
                'sn' => $idx + 1,
                'roomnumber' => '#'.$room->roomnumber,
                'category' => $room->roomType?->name ?? '—',
                'status' => $room->status,
                'local_rate' => (float) ($room->roomType?->pricepernight ?? 0),
                'bookings_count' => $bookingsCount,
                'nights' => $nights,
                'utilization' => $utilization,
                'revenue' => $revenue,
            ];
        })->all();

        $activeRooms = $rooms->where('status', 'Active')->count();

        return [
            'type' => 'rooms',
            'title' => 'Rooms Performance Report',
            'periodLabel' => $periodMeta['periodLabel'],
            'kpis' => [
                ['label' => 'Total Rooms', 'value' => (string) $rooms->count(), 'sub' => "{$activeRooms} Active units", 'pill' => 'Inventory', 'theme' => 'kpi-blue', 'icon' => 'la-hotel'],
                ['label' => 'Period Bookings', 'value' => (string) $totalBookingsCount, 'sub' => 'Confirmed stays in period', 'pill' => 'Stays', 'theme' => 'kpi-indigo', 'icon' => 'la-bed'],
                ['label' => 'Nights Occupied', 'value' => (string) $totalOccupiedNights, 'sub' => "Window: {$periodDays} day(s)", 'pill' => 'Nights', 'theme' => 'kpi-emerald', 'icon' => 'la-moon-o'],
                ['label' => 'Room Revenue', 'value' => 'Tsh. '.number_format($totalRoomRevenue), 'sub' => 'Confirmed stays revenue', 'pill' => 'Revenue', 'theme' => 'kpi-crimson', 'icon' => 'la-money', 'money' => true],
            ],
            'columns' => ['SN', 'Room', 'Category', 'Status', 'Rate (TZS)', 'Bookings', 'Nights Occupied', 'Occupancy %', 'Revenue'],
            'rows' => $rows,
            'totals' => [
                'bookings' => $totalBookingsCount,
                'nights' => $totalOccupiedNights,
                'revenue' => $totalRoomRevenue,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    private function buildHandoverReport(string $startStr, string $endStr, array $periodMeta): array
    {
        $handovers = CashReceive::query()
            ->with('staff.role')
            ->whereBetween('received_date', [$startStr, $endStr])
            ->orderByDesc('received_date')
            ->orderByDesc('r_id')
            ->get();

        $totalCount = $handovers->count();
        $totalAmount = (float) $handovers->sum(fn (CashReceive $h) => (float) $h->amount);
        $approvedRecords = $handovers->filter(fn (CashReceive $h) => strtolower((string) $h->status) === 'approved');
        $pendingRecords = $handovers->filter(fn (CashReceive $h) => strtolower((string) $h->status) !== 'approved');

        $approvedAmount = (float) $approvedRecords->sum(fn (CashReceive $h) => (float) $h->amount);
        $pendingAmount = (float) $pendingRecords->sum(fn (CashReceive $h) => (float) $h->amount);

        $rows = $handovers->values()->map(function (CashReceive $h, int $idx) {
            $isApproved = strtolower((string) $h->status) === 'approved';

            return [
                'sn' => $idx + 1,
                'r_id' => $h->r_id,
                'handover_no' => '#'.$h->r_id,
                'staff' => $h->staff?->full_name ?? 'Staff #'.$h->staff_ID,
                'position' => $h->staff?->position ?: ($h->staff?->role?->rolename ?? 'Staff'),
                'received_date' => $h->received_date ? substr((string) $h->received_date, 0, 16) : '—',
                'comments' => $h->comments ?: '—',
                'status' => ucfirst((string) $h->status),
                'is_approved' => $isApproved,
                'amount' => (float) $h->amount,
            ];
        })->all();

        return [
            'type' => 'handovers',
            'title' => 'Daily Handover Report',
            'periodLabel' => $periodMeta['periodLabel'],
            'kpis' => [
                ['label' => 'Total Handed Over', 'value' => 'Tsh. '.number_format($totalAmount), 'sub' => "Across {$totalCount} submission(s)", 'pill' => 'Cash', 'theme' => 'kpi-crimson', 'icon' => 'la-money', 'money' => true],
                ['label' => 'Approved Cash', 'value' => 'Tsh. '.number_format($approvedAmount), 'sub' => $approvedRecords->count().' approved record(s)', 'pill' => 'Approved', 'theme' => 'kpi-emerald', 'icon' => 'la-check-circle', 'money' => true],
                ['label' => 'Pending Approval', 'value' => 'Tsh. '.number_format($pendingAmount), 'sub' => $pendingRecords->count().' awaiting review', 'pill' => 'Pending', 'theme' => 'kpi-amber', 'icon' => 'la-clock-o', 'money' => true],
                ['label' => 'Handover Entries', 'value' => (string) $totalCount, 'sub' => 'Daily cashier submissions', 'pill' => 'Count', 'theme' => 'kpi-blue', 'icon' => 'la-exchange'],
            ],
            'columns' => ['SN', 'Handover #', 'Staff Name', 'Position', 'Date & Time', 'Comments', 'Status', 'Amount (TZS)'],
            'rows' => $rows,
            'totals' => [
                'amount' => $totalAmount,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $periodMeta
     * @return array<string, mixed>
     */
    private function buildExpensesReport(array $periodMeta): array
    {
        $expenses = Expense::query()
            ->with('staff')
            ->whereBetween('expense_date', [$periodMeta['startDate'], $periodMeta['endDate']])
            ->orderByDesc('expense_date')
            ->orderByDesc('expenseID')
            ->get();

        $totalCount = $expenses->count();
        $totalAmount = (float) $expenses->sum('amount');
        $cashAmount = (float) $expenses->where('payment_method', 'Cash')->sum('amount');
        $nonCashAmount = max(0, $totalAmount - $cashAmount);

        $topCategory = 'None';
        if ($totalCount > 0) {
            $grouped = $expenses->groupBy('category')->map(fn ($items) => (float) $items->sum('amount'))->sortDesc();
            $topCategory = (string) ($grouped->keys()->first() ?? 'None');
        }

        $rows = $expenses->values()->map(function (Expense $e, int $idx) {
            return [
                'sn' => $idx + 1,
                'date' => $e->expense_date?->format('Y-m-d') ?? '—',
                'title' => $e->title,
                'category' => $e->category,
                'method' => $e->payment_method,
                'reference' => $e->reference_no ?: '—',
                'staff' => $e->staff?->full_name ?? 'System',
                'notes' => $e->description ?: '—',
                'amount' => (float) $e->amount,
            ];
        })->all();

        return [
            'type' => 'expenses',
            'title' => 'Expenses Report',
            'periodLabel' => $periodMeta['periodLabel'],
            'kpis' => [
                ['label' => 'Total Expenses', 'value' => 'Tsh. '.number_format($totalAmount), 'sub' => "Across {$totalCount} expense(s)", 'pill' => 'Total', 'theme' => 'kpi-crimson', 'icon' => 'la-calculator', 'money' => true],
                ['label' => 'Cash Expenses', 'value' => 'Tsh. '.number_format($cashAmount), 'sub' => 'Paid out in cash', 'pill' => 'Cash', 'theme' => 'kpi-amber', 'icon' => 'la-money', 'money' => true],
                ['label' => 'Digital / Bank', 'value' => 'Tsh. '.number_format($nonCashAmount), 'sub' => 'Mobile money & bank', 'pill' => 'Non-Cash', 'theme' => 'kpi-blue', 'icon' => 'la-credit-card', 'money' => true],
                ['label' => 'Top Category', 'value' => $topCategory, 'sub' => "{$totalCount} recorded entries", 'pill' => 'Category', 'theme' => 'kpi-indigo', 'icon' => 'la-tags'],
            ],
            'columns' => ['SN', 'Date', 'Expense Title', 'Category', 'Method', 'Reference', 'Recorded By', 'Notes', 'Amount (TZS)'],
            'rows' => $rows,
            'totals' => [
                'amount' => $totalAmount,
            ],
        ];
    }
}
