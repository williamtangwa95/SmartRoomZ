<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\RoomType;
use App\Services\LodgeQueryService;
use Carbon\Carbon;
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
            $singleRate = ($booking->guest && $booking->guest->isTanzanian())
                ? (float) $newRoomType->pricepernight
                : (float) $newRoomType->pricepernightForeigner;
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
