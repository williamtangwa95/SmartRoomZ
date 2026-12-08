<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const METHODS = ['Cash', 'Bank', 'Mobile Money'];

    public function waitingList(): View
    {
        $hotel = $this->currentHotel();

        $payments = Payment::query()
            ->with(['booking.guest', 'booking.room.roomType'])
            ->where('paymentstatus', 'Waiting')
            ->whereHas('booking', fn ($q) => $q->where('bookingstatus', 'confirm'))
            ->orderByDesc('paymentDate')
            ->get();

        $waitingCount = $payments->count();
        $totalWaitingAmount = (float) $payments->sum(fn (Payment $p) => (float) ($p->booking?->totalprice ?? $p->amount));
        $totalWaitingNights = (int) $payments->sum(fn (Payment $p) => (int) ($p->booking?->bookingdays ?? 0));
        $roomsHeldCount = $payments->pluck('booking.roomID')->filter()->unique()->count();

        return view('payments.waiting', compact(
            'hotel',
            'payments',
            'waitingCount',
            'totalWaitingAmount',
            'totalWaitingNights',
            'roomsHeldCount'
        ));
    }

    public function showFull(Payment $payment): View
    {
        $payment->load(['booking.guest', 'booking.room.roomType']);
        $methods = self::METHODS;

        return view('payments.full', compact('payment', 'methods'));
    }

    public function storeFull(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'paymentMethod' => ['required', 'string', 'in:'.implode(',', self::METHODS)],
            'paymentStatus' => ['required', 'in:Paid'],
        ]);

        $payment->load('booking');
        $totalAmount = (float) ($payment->booking?->totalprice ?? $payment->amount);

        DB::transaction(function () use ($payment, $validated, $totalAmount) {
            $payment->update([
                'paymentstatus' => 'Paid',
                'paymentMethod' => $validated['paymentMethod'],
            ]);

            Advance::create([
                'adv_Amount' => number_format($totalAmount, 2, '.', ''),
                'Adv_Remain' => '0',
                'Adv_Date' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
                'Adv_PayMethod' => $validated['paymentMethod'],
                'Adv_Remarks' => 'Full payment paid',
                'Adv_Status' => 'Full',
                'paymentID' => $payment->paymentID,
            ]);
        });

        return redirect()->route('payments.index')->with('swal', [
            'text' => 'Booking payment completed successfully.',
            'icon' => 'success',
        ]);
    }

    public function showAdvance(Payment $payment): View
    {
        $payment->load(['booking.guest', 'booking.room.roomType', 'advances']);
        $methods = self::METHODS;

        $totalPaid = (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount);
        $totalAmount = (float) ($payment->booking?->totalprice ?? $payment->amount);
        $remainingAmount = max(0, $totalAmount - $totalPaid);

        return view('payments.advance', compact('payment', 'methods', 'totalPaid', 'remainingAmount'));
    }

    public function storeAdvance(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'paymentMethod' => ['required', 'string', 'in:'.implode(',', self::METHODS)],
            'adv_amount' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['required', 'string', 'max:255'],
        ]);

        $payment->load(['booking', 'advances']);
        $totalAmount = (float) ($payment->booking?->totalprice ?? $payment->amount);
        $alreadyPaid = (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount);
        $remainingBefore = max(0, $totalAmount - $alreadyPaid);
        $advAmount = (float) $validated['adv_amount'];

        if ($advAmount > $remainingBefore + 0.001) {
            $msg = $payment->paymentstatus === 'Waiting'
                ? 'Amount entered exceeds total amount for whole booking. Check and try again.'
                : 'Amount entered exceeds remaining amount to finish payment. Check and try again.';

            return back()->withInput()->with('swal', [
                'text' => $msg,
                'icon' => 'warning',
            ]);
        }

        $remainAfter = max(0, $remainingBefore - $advAmount);
        $isFull = $remainAfter <= 0.001;

        DB::transaction(function () use ($payment, $validated, $advAmount, $remainAfter, $isFull) {
            $payment->update([
                'paymentstatus' => $isFull ? 'Paid' : 'Advance',
                'paymentMethod' => 'Multiple',
            ]);

            Advance::create([
                'adv_Amount' => (string) $advAmount,
                'Adv_Remain' => (string) $remainAfter,
                'Adv_Date' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
                'Adv_PayMethod' => $validated['paymentMethod'],
                'Adv_Remarks' => $validated['remarks'],
                'Adv_Status' => $isFull ? 'Full' : 'Advance',
                'paymentID' => $payment->paymentID,
            ]);
        });

        return redirect()->route('payments.index')->with('swal', [
            'text' => 'Advance payment paid successfully.',
            'icon' => 'success',
        ]);
    }

    public function index(): View
    {
        $hotel = $this->currentHotel();

        $payments = Payment::query()
            ->with(['booking.guest', 'booking.room.roomType', 'advances'])
            ->whereIn('paymentstatus', ['Paid', 'Advance'])
            ->whereHas('booking', fn ($q) => $q->whereIn('bookingstatus', ['confirm', 'released']))
            ->whereHas('advances')
            ->orderByDesc('paymentDate')
            ->get()
            ->map(function (Payment $payment) {
                $totalAdvance = (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount);
                $payment->total_advance = $totalAdvance;
                $payment->total_remain = max(0, (float) $payment->amount - $totalAdvance);

                return $payment;
            });

        $totalRecords = $payments->count();
        $paidCount = $payments->where('paymentstatus', 'Paid')->count();
        $advanceCount = $payments->where('paymentstatus', 'Advance')->count();
        $totalCollected = (float) $payments->sum('total_advance');
        $totalRemaining = (float) $payments->sum('total_remain');
        $waitingCount = Payment::query()
            ->where('paymentstatus', 'Waiting')
            ->whereHas('booking', fn ($q) => $q->where('bookingstatus', 'confirm'))
            ->count();

        return view('payments.index', compact(
            'hotel',
            'payments',
            'totalRecords',
            'paidCount',
            'advanceCount',
            'totalCollected',
            'totalRemaining',
            'waitingCount'
        ));
    }

    public function details(Booking $booking): View
    {
        $booking->load(['guest', 'room.roomType', 'payment.advances']);

        return view('payments.details', compact('booking'));
    }
}
