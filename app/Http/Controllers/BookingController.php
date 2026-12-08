<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\RoomType;
use App\Services\LodgeQueryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly LodgeQueryService $lodgeQuery) {}

    public function index(): View
    {
        $hotel = $this->currentHotel();
        $outTime = $hotel?->checkouttime ?? '10:00:00';
        $nowDateTime = Carbon::now('Africa/Nairobi')->toDateString().' '.$outTime;

        $bookings = Booking::query()
            ->with(['guest', 'room.roomType'])
            ->where('bookingstatus', 'pending')
            ->join('guest', 'booking.guestID', '=', 'guest.guestID')
            ->select('booking.*')
            ->orderByDesc('guest.guestDate')
            ->get();

        $totalPending = $bookings->count();
        $expiredCount = $bookings->filter(fn (Booking $b) => $nowDateTime > $b->checkindate)->count();
        $readyToConfirmCount = max(0, $totalPending - $expiredCount);
        $totalPendingNights = (int) $bookings->sum('bookingdays');

        return view('bookings.index', compact(
            'hotel',
            'bookings',
            'nowDateTime',
            'totalPending',
            'readyToConfirmCount',
            'expiredCount',
            'totalPendingNights'
        ));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $booking->update(['bookingstatus' => 'cancel']);

        return redirect()->route('bookings.index')->with('swal', [
            'text' => 'Booking cancelled successfully. Thank you',
            'icon' => 'success',
        ]);
    }

    public function showConfirm(Request $request, Booking $booking): View|RedirectResponse
    {
        $booking->load(['guest', 'room.roomType']);

        if ($booking->bookingstatus !== 'pending') {
            return redirect()->route('bookings.index')->with('swal', [
                'text' => 'This booking is no longer pending.',
                'icon' => 'info',
            ]);
        }

        $roomTypes = RoomType::query()->orderBy('name')->get();
        $checked = false;
        $selectedRoomType = $booking->room?->roomType;
        $availableRooms = collect();

        if ($request->filled('newrate')) {
            $checked = true;
            $newRateId = (int) $request->input('newrate');
            $selectedRoomType = RoomType::query()->findOrFail($newRateId);

            $hotel = $this->currentHotel();
            $outTime = $hotel?->checkouttime ?? '10:00:00';

            $checkIn = (string) $booking->checkindate;
            $checkOut = (string) $booking->checkoutdate;
            $nowDateTime = $booking->date_in.' '.$outTime;

            $availableRooms = $this->lodgeQuery->getAvailableRooms(
                $checkIn,
                $checkOut,
                $nowDateTime,
                $newRateId,
                true
            );

            if ($availableRooms->isEmpty()) {
                return redirect()->route('bookings.index')->with('swal', [
                    'text' => 'Rooms are fully occupied to accomplish booking. Thank you.',
                    'icon' => 'info',
                ]);
            }
        }

        return view('bookings.confirm', compact(
            'booking',
            'roomTypes',
            'checked',
            'selectedRoomType',
            'availableRooms'
        ));
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        $booking->load(['guest', 'room.roomType']);

        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'newrate2' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'roomID' => ['required', 'integer', Rule::exists('room', 'roomID')->where('hotelID', $hotelId)],
            'bookingstatus' => ['required', 'in:confirm'],
        ]);

        $oldRateId = $booking->room?->roomtypeID;
        $newRateId = (int) $validated['newrate2'];
        $totalPayment = (float) $booking->totalprice;

        if ($newRateId !== $oldRateId) {
            $newRoomType = RoomType::query()->findOrFail($newRateId);
            $singleRate = (float) $newRoomType->pricepernight;
            $totalPayment = $booking->bookingdays * $singleRate;
        }

        DB::transaction(function () use ($booking, $validated, $totalPayment) {
            $booking->update([
                'bookingstatus' => 'confirm',
                'roomID' => $validated['roomID'],
                'totalprice' => $totalPayment,
            ]);

            Payment::create([
                'amount' => $totalPayment,
                'paymentDate' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
                'paymentMethod' => 'No',
                'paymentstatus' => 'Waiting',
                'bookingID' => $booking->bookingID,
                'staffID' => Auth::id(),
            ]);
        });

        return redirect()->route('payments.confirm')->with('swal', [
            'text' => 'Room confirmed successfully, wait for payment. Thank you.',
            'icon' => 'success',
        ]);
    }

    public function availability(Request $request, Booking $booking): JsonResponse
    {
        $booking->load(['guest', 'room.roomType']);

        if ($booking->bookingstatus !== 'pending') {
            return response()->json([
                'ok' => false,
                'message' => 'This booking is no longer pending.',
            ], 422);
        }

        $roomTypes = RoomType::query()->orderBy('name')->get();
        $requestedTypeId = (int) ($request->input('roomtype_id') ?: ($booking->room?->roomtypeID ?? 0));
        $selectedRoomType = $roomTypes->firstWhere('roomtypeID', $requestedTypeId) ?? $roomTypes->first();

        $hotel = $this->currentHotel();
        $outTime = $hotel?->checkouttime ?? '10:00:00';
        $checkIn = (string) $booking->checkindate;
        $checkOut = (string) $booking->checkoutdate;
        $nowDateTime = $booking->date_in.' '.$outTime;

        $availableRooms = $selectedRoomType
            ? $this->lodgeQuery->getAvailableRooms($checkIn, $checkOut, $nowDateTime, (int) $selectedRoomType->roomtypeID, true)
            : collect();

        $currency = 'TZS.';
        $days = max(1, (int) $booking->bookingdays);

        $categoriesPayload = $roomTypes->map(function (RoomType $rt) use ($days) {
            $rate = (float) $rt->pricepernight;

            return [
                'roomtypeID' => (int) $rt->roomtypeID,
                'name' => $rt->name,
                'rate' => $rate,
                'total' => $rate * $days,
            ];
        })->values();

        $selectedRate = $selectedRoomType ? (float) $selectedRoomType->pricepernight : 0.0;

        return response()->json([
            'ok' => true,
            'booking' => [
                'bookingID' => (int) $booking->bookingID,
                'guestName' => $booking->guest?->full_name ?? 'Guest',
                'phone' => $booking->guest?->phone ?? '',
                'dateIn' => $booking->date_in,
                'dateOut' => $booking->date_out,
                'days' => $days,
                'currency' => $currency,
                'currentRoomTypeID' => (int) ($booking->room?->roomtypeID ?? 0),
                'selectedRoomTypeID' => (int) ($selectedRoomType?->roomtypeID ?? 0),
                'selectedRate' => $selectedRate,
                'totalPrice' => $selectedRate * $days,
            ],
            'categories' => $categoriesPayload,
            'availableRooms' => $availableRooms->map(fn ($r) => [
                'roomID' => (int) $r->roomID,
                'roomnumber' => (string) $r->roomnumber,
            ])->values(),
            'paymentMethods' => ['Cash', 'Bank', 'Mobile Money'],
        ]);
    }

    public function confirmAndPay(Request $request, Booking $booking): RedirectResponse
    {
        $booking->load(['guest', 'room.roomType']);

        if ($booking->bookingstatus !== 'pending') {
            return redirect()->route('bookings.index')->with('swal', [
                'text' => 'This booking is no longer pending.',
                'icon' => 'info',
            ]);
        }

        $hotelId = Auth::user()?->hotelID;
        $rules = [
            'newrate2' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'roomID' => ['required', 'integer', Rule::exists('room', 'roomID')->where('hotelID', $hotelId)],
            'action_mode' => ['required', 'in:confirm_only,full_pay,advance_pay'],
        ];

        $mode = (string) $request->input('action_mode', 'confirm_only');
        if (in_array($mode, ['full_pay', 'advance_pay'], true)) {
            $rules['paymentMethod'] = ['required', 'string', 'in:Cash,Bank,Mobile Money'];
        }
        if ($mode === 'advance_pay') {
            $rules['adv_amount'] = ['required', 'numeric', 'gt:0'];
            $rules['remarks'] = ['required', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);

        $newRateId = (int) $validated['newrate2'];
        $newRoomType = RoomType::query()->findOrFail($newRateId);
        $singleRate = (float) $newRoomType->pricepernight;
        $totalPayment = max(0, (int) $booking->bookingdays) * $singleRate;

        if ($mode === 'advance_pay') {
            $advAmount = (float) $validated['adv_amount'];
            if ($advAmount > $totalPayment + 0.001) {
                return redirect()->route('bookings.index')->with('swal', [
                    'text' => 'Advance amount entered exceeds total booking amount.',
                    'icon' => 'warning',
                ]);
            }
        }

        $now = Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s');

        DB::transaction(function () use ($booking, $validated, $totalPayment, $mode, $now) {
            $booking->update([
                'bookingstatus' => 'confirm',
                'roomID' => $validated['roomID'],
                'totalprice' => $totalPayment,
            ]);

            if ($mode === 'confirm_only') {
                Payment::create([
                    'amount' => $totalPayment,
                    'paymentDate' => $now,
                    'paymentMethod' => 'No',
                    'paymentstatus' => 'Waiting',
                    'bookingID' => $booking->bookingID,
                    'staffID' => Auth::id(),
                ]);

                return;
            }

            if ($mode === 'full_pay') {
                $payment = Payment::create([
                    'amount' => $totalPayment,
                    'paymentDate' => $now,
                    'paymentMethod' => $validated['paymentMethod'],
                    'paymentstatus' => 'Paid',
                    'bookingID' => $booking->bookingID,
                    'staffID' => Auth::id(),
                ]);

                Advance::create([
                    'adv_Amount' => (string) $totalPayment,
                    'Adv_Remain' => '0',
                    'Adv_Date' => $now,
                    'Adv_PayMethod' => $validated['paymentMethod'],
                    'Adv_Remarks' => 'Full Paid',
                    'Adv_Status' => 'Full',
                    'paymentID' => $payment->paymentID,
                ]);

                return;
            }

            // advance_pay
            $advAmount = (float) $validated['adv_amount'];
            $remainAfter = max(0, $totalPayment - $advAmount);
            $isFull = $remainAfter <= 0.001;

            $payment = Payment::create([
                'amount' => $totalPayment,
                'paymentDate' => $now,
                'paymentMethod' => 'Multiple',
                'paymentstatus' => $isFull ? 'Paid' : 'Advance',
                'bookingID' => $booking->bookingID,
                'staffID' => Auth::id(),
            ]);

            Advance::create([
                'adv_Amount' => (string) $advAmount,
                'Adv_Remain' => (string) $remainAfter,
                'Adv_Date' => $now,
                'Adv_PayMethod' => $validated['paymentMethod'],
                'Adv_Remarks' => trim((string) $validated['remarks']),
                'Adv_Status' => $isFull ? 'Full' : 'Advance',
                'paymentID' => $payment->paymentID,
            ]);
        });

        if ($mode === 'confirm_only') {
            return redirect()->route('payments.confirm')->with('swal', [
                'text' => 'Room confirmed successfully, wait for payment. Thank you.',
                'icon' => 'success',
            ]);
        }

        return redirect()->route('payments.index')->with('swal', [
            'text' => $mode === 'full_pay'
                ? 'Room confirmed and booking payment completed successfully.'
                : 'Room confirmed and advance payment recorded successfully.',
            'icon' => 'success',
        ]);
    }

    public function invoice(Booking $booking): View
    {
        $booking->load(['guest', 'room.roomType', 'payment.advances']);
        $hotel = $this->currentHotel();
        $printedDate = Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s');
        $staff = Auth::user();

        $amountPaid = $booking->payment
            ? (float) $booking->payment->advances->sum(fn ($a) => (float) $a->adv_Amount)
            : 0.0;
        $balanceDue = max(0, (float) $booking->totalprice - $amountPaid);

        return view('bookings.invoice', compact(
            'booking',
            'hotel',
            'printedDate',
            'staff',
            'amountPaid',
            'balanceDue'
        ));
    }
}
