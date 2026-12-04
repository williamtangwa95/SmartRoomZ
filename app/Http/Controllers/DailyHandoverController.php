<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\CashReceive;
use App\Models\Hotel;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DailyHandoverController extends Controller
{
    private function canViewAll(?Staff $user): bool
    {
        return $user !== null && $user->canAccessManagement();
    }

    public function index(): View
    {
        /** @var Staff|null $authUser */
        $authUser = Auth::user();
        $canViewAll = $this->canViewAll($authUser);

        $hotel = $this->currentHotel();
        $today = Carbon::now('Africa/Nairobi')->toDateString();

        $query = CashReceive::query()
            ->with('staff.role')
            ->orderByDesc('received_date')
            ->orderByDesc('r_id');

        if (! $canViewAll) {
            $query->where('staff_ID', $authUser?->staffID);
        }

        $handovers = $query->get();

        $totalCount = $handovers->count();
        $totalAmount = (float) $handovers->sum(fn (CashReceive $h) => (float) $h->amount);

        $approvedRecords = $handovers->filter(fn (CashReceive $h) => strtolower((string) $h->status) === 'approved');
        $pendingRecords = $handovers->filter(fn (CashReceive $h) => strtolower((string) $h->status) !== 'approved');

        $approvedAmount = (float) $approvedRecords->sum(fn (CashReceive $h) => (float) $h->amount);
        $pendingAmount = (float) $pendingRecords->sum(fn (CashReceive $h) => (float) $h->amount);

        $todayAmount = (float) $handovers->filter(function (CashReceive $h) use ($today) {
            return str_starts_with((string) $h->received_date, $today);
        })->sum(fn (CashReceive $h) => (float) $h->amount);

        // Live Cash Collected Today by current user (to pre-fill Submit Handover modal)
        $todayAdvances = Advance::query()
            ->with('payment')
            ->whereDate('Adv_Date', $today)
            ->whereHas('payment', fn ($q) => $q->where('staffID', $authUser?->staffID))
            ->get();

        $totalFullPay = 0.0;
        $totalAdvPay = 0.0;

        foreach ($todayAdvances as $adv) {
            $payment = $adv->payment;
            if (! $payment) {
                continue;
            }
            $advAmount = (float) $adv->adv_Amount;
            $paymentAmount = (float) $payment->amount;

            if (abs($advAmount - $paymentAmount) < 0.01 && $payment->paymentMethod === 'Cash') {
                $totalFullPay += $paymentAmount;
            } elseif (abs($advAmount - $paymentAmount) >= 0.01 && $adv->Adv_PayMethod === 'Cash') {
                $totalAdvPay += $advAmount;
            }
        }

        $totalCashReceived = $totalFullPay + $totalAdvPay;

        return view('handovers.index', compact(
            'hotel',
            'handovers',
            'canViewAll',
            'totalCount',
            'totalAmount',
            'approvedRecords',
            'pendingRecords',
            'approvedAmount',
            'pendingAmount',
            'todayAmount',
            'totalFullPay',
            'totalAdvPay',
            'totalCashReceived'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'comments' => ['nullable', 'string', 'max:255'],
        ]);

        $comment = isset($validated['comments']) && trim($validated['comments']) !== ''
            ? trim($validated['comments'])
            : 'Null';

        CashReceive::create([
            'amount' => (string) $validated['amount'],
            'staff_ID' => Auth::id(),
            'received_date' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
            'comments' => $comment,
            'status' => 'Not approved',
        ]);

        return redirect()->route('handovers.index')->with('swal', [
            'text' => 'Daily cash handover submitted successfully.',
            'icon' => 'success',
        ]);
    }

    public function approve(CashReceive $handover): RedirectResponse
    {
        /** @var Staff|null $authUser */
        $authUser = Auth::user();

        if (! $this->canViewAll($authUser)) {
            return redirect()->route('handovers.index')->with('swal', [
                'text' => 'Only Owner and Manager accounts can approve daily handovers.',
                'icon' => 'error',
            ]);
        }

        $handover->update(['status' => 'Approved']);

        return redirect()->route('handovers.index')->with('swal', [
            'text' => 'Daily cash handover approved successfully.',
            'icon' => 'success',
        ]);
    }
}
