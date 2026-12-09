<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\Booking;
use App\Models\Room;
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

class InhouseController extends Controller
{
    public function __construct(private readonly LodgeQueryService $lodgeQuery) {}

    public function index(): View
    {
        $hotel = $this->lodgeQuery->getHotel();
        $todayLabel = 'Today, '.Carbon::now('Africa/Nairobi')->format('d M Y');

        $bookings = $this->lodgeQuery->getOccupiedBookings()
            ->load(['guest', 'room.roomType', 'payment.advances']);

        $totalInhouse = $bookings->count();
        $totalAdults = (int) $bookings->sum(fn (Booking $b) => (int) ($b->guest?->adult_count ?? 1));
        $totalChildren = (int) $bookings->sum(fn (Booking $b) => (int) ($b->guest?->children_count ?? 0));
        $totalOccupants = $totalAdults + $totalChildren;

        $paidCount = $bookings->filter(fn (Booking $b) => strtolower((string) $b->payment?->paymentstatus) === 'paid')->count();
        $advanceCount = $bookings->filter(fn (Booking $b) => strtolower((string) $b->payment?->paymentstatus) === 'advance')->count();

        return view('inhouse.index', compact(
            'hotel',
            'todayLabel',
            'bookings',
            'totalInhouse',
            'totalAdults',
            'totalChildren',
            'totalOccupants',
            'paidCount',
            'advanceCount'
        ));
    }

    public function coming(): View
    {
        $hotel = $this->lodgeQuery->getHotel();
        $now = Carbon::now('Africa/Nairobi');
        $today = $now->copy()->startOfDay();
        $todayLabel = 'Upcoming arrivals after '.$now->format('d M Y, H:i');

        $bookings = $this->lodgeQuery->getComingInhouseBookings();

        $totalComing = $bookings->count();
        $totalAdults = (int) $bookings->sum(fn (Booking $b) => (int) ($b->guest?->adult_count ?? 1));
        $totalChildren = (int) $bookings->sum(fn (Booking $b) => (int) ($b->guest?->children_count ?? 0));
        $totalOccupants = $totalAdults + $totalChildren;

        $paidCount = $bookings->filter(fn (Booking $b) => strtolower((string) $b->payment?->paymentstatus) === 'paid')->count();
        $advanceCount = $bookings->filter(fn (Booking $b) => strtolower((string) $b->payment?->paymentstatus) === 'advance')->count();

        return view('inhouse.coming', compact(
            'hotel',
            'todayLabel',
            'today',
            'bookings',
            'totalComing',
            'totalAdults',
            'totalChildren',
            'totalOccupants',
            'paidCount',
            'advanceCount'
        ));
    }

    public function show(Booking $booking): View
    {
        $booking->load(['guest', 'room.roomType', 'payment.advances', 'releasedByStaff', 'rescheduledByStaff', 'swappedByStaff', 'swappedFromRoom']);

        return view('inhouse.show', compact('booking'));
    }

    public function release(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'release_reason' => ['required', 'string', 'min:3', 'max:255'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['nullable', 'string', 'in:Cash,Bank,Mobile Money'],
        ]);

        if ($booking->bookingstatus !== 'confirm') {
            return redirect()->route('inhouse.index')->with('swal', [
                'text' => 'This room booking is not active or has already been released.',
                'icon' => 'info',
            ]);
        }

        $booking->load(['room', 'guest', 'payment.advances']);
        $totalPaid = (float) ($booking->payment?->advances->sum(fn ($a) => (float) $a->adv_Amount) ?? 0);
        $refundAmount = isset($validated['refund_amount']) && $validated['refund_amount'] !== ''
            ? (float) $validated['refund_amount']
            : 0.0;

        if ($refundAmount > $totalPaid + 0.001) {
            return back()->withInput()->with('swal', [
                'text' => 'Refund amount cannot exceed total amount paid ('.number_format($totalPaid).').',
                'icon' => 'warning',
            ]);
        }

        $refundMethod = $refundAmount > 0
            ? ($validated['refund_method'] ?: 'Cash')
            : null;

        $roomNumber = $booking->room?->roomnumber ?? $booking->roomID;
        $currency = $booking->guest?->currency ?? 'TZS.';

        $booking->update([
            'bookingstatus' => 'released',
            'release_reason' => trim($validated['release_reason']),
            'released_by' => Auth::id(),
            'released_at' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
            'refund_amount' => $refundAmount,
            'refund_method' => $refundMethod,
        ]);

        $msg = "Room #{$roomNumber} has been released and is now available.";
        if ($refundAmount > 0) {
            $msg .= ' Refund of '.$currency.' '.number_format($refundAmount)." ({$refundMethod}) recorded.";
        }

        return redirect()->route('inhouse.index')->with('swal', [
            'text' => $msg,
            'icon' => 'success',
        ]);
    }

    public function rescheduleAvailability(Request $request, Booking $booking): JsonResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'datein' => ['required', 'date'],
            'dateout' => ['required', 'date', 'after:datein'],
            'roomtype_id' => ['nullable', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
        ]);

        if ($booking->bookingstatus !== 'confirm') {
            return response()->json([
                'ok' => false,
                'message' => 'Only confirmed bookings can be rescheduled.',
            ], 422);
        }

        $booking->load(['room.roomType', 'payment.advances']);
        $hotel = $this->lodgeQuery->getHotel();
        $inTime = $hotel?->checkintime ?? '11:00:00';
        $outTime = $hotel?->checkouttime ?? '10:00:00';

        $checkInDateTime = $validated['datein'].' '.$inTime;
        $checkOutDateTime = $validated['dateout'].' '.$outTime;

        $overlapping = Booking::query()
            ->with('guest')
            ->where('bookingID', '!=', $booking->bookingID)
            ->where('bookingstatus', 'confirm')
            ->where('checkindate', '<', $checkOutDateTime)
            ->where('checkoutdate', '>', $checkInDateTime)
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->get();

        $busyRoomIds = $overlapping->pluck('roomID')->unique()->all();

        $roomTypes = RoomType::query()->orderBy('name')->get();
        $originalTypeId = (int) ($booking->room?->roomtypeID ?? 0);
        $selectedTypeId = ! empty($validated['roomtype_id'])
            ? (int) $validated['roomtype_id']
            : $originalTypeId;
        $selectedRoomType = $roomTypes->firstWhere('roomtypeID', $selectedTypeId) ?? $roomTypes->first();

        $isSameCategory = $selectedTypeId === $originalTypeId;
        $currentConflict = $isSameCategory ? $overlapping->firstWhere('roomID', $booking->roomID) : null;

        $freeRooms = Room::query()
            ->where('roomtypeID', (int) ($selectedRoomType?->roomtypeID ?? 0))
            ->where('roomnumber', '!=', 'Default')
            ->where('status', 'Active')
            ->when(! empty($busyRoomIds), fn ($q) => $q->whereNotIn('roomID', $busyRoomIds))
            ->orderBy('roomnumber')
            ->get();

        $roomAvailable = $isSameCategory ? ($currentConflict === null) : $freeRooms->isNotEmpty();

        $conflictMessage = null;
        if ($isSameCategory && $currentConflict) {
            $roomNum = $booking->room?->roomnumber ?? $booking->roomID;
            $otherGuest = $currentConflict->guest?->full_name ?? 'another guest';
            $conflictMessage = "Room #{$roomNum} is already booked by {$otherGuest} ({$currentConflict->date_in} to {$currentConflict->date_out}).";
        } elseif (! $isSameCategory && $freeRooms->isEmpty()) {
            $conflictMessage = 'No rooms are available in '.($selectedRoomType?->name ?? 'selected category')." for {$validated['datein']} to {$validated['dateout']}.";
        }

        $days = max(1, (int) Carbon::parse($validated['datein'])->diffInDays(Carbon::parse($validated['dateout'])));
        $selectedRate = (float) ($selectedRoomType?->pricepernight ?? 0);
        $newTotal = $days * $selectedRate;

        $grossPaid = (float) ($booking->payment?->advances->sum(fn ($a) => (float) $a->adv_Amount) ?? 0);
        $alreadyRefunded = (float) ($booking->refund_amount ?? 0);
        $netPaid = max(0, $grossPaid - $alreadyRefunded);

        return response()->json([
            'ok' => true,
            'roomAvailable' => $roomAvailable,
            'isSameCategory' => $isSameCategory,
            'currentRoomID' => (int) $booking->roomID,
            'currentRoomNumber' => (string) ($booking->room?->roomnumber ?? $booking->roomID),
            'originalRoomTypeID' => $originalTypeId,
            'selectedRoomTypeID' => (int) ($selectedRoomType?->roomtypeID ?? 0),
            'selectedRate' => $selectedRate,
            'days' => $days,
            'newTotal' => $newTotal,
            'netPaid' => $netPaid,
            'difference' => $newTotal - $netPaid,
            'conflictMessage' => $conflictMessage,
            'categories' => $roomTypes->map(fn (RoomType $rt) => [
                'roomtypeID' => (int) $rt->roomtypeID,
                'name' => $rt->name,
                'rate' => (float) $rt->pricepernight,
            ])->values(),
            'availableRooms' => $freeRooms->map(fn (Room $r) => [
                'roomID' => (int) $r->roomID,
                'roomnumber' => (string) $r->roomnumber,
            ])->values(),
        ]);
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'datein' => ['required', 'date'],
            'dateout' => ['required', 'date', 'after:datein'],
            'roomtype_id' => ['nullable', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'roomID' => ['nullable', 'integer', Rule::exists('room', 'roomID')->where('hotelID', $hotelId)],
            'reschedule_reason' => ['required', 'string', 'min:3', 'max:255'],
            'additional_pay_now' => ['nullable', 'in:0,1'],
            'additional_payment_method' => ['nullable', 'string', 'in:Cash,Bank,Mobile Money'],
            'refund_method' => ['nullable', 'string', 'in:Cash,Bank,Mobile Money'],
        ]);

        if ($booking->bookingstatus !== 'confirm') {
            return redirect()->route('inhouse.coming')->with('swal', [
                'text' => 'Only confirmed bookings can be rescheduled.',
                'icon' => 'info',
            ]);
        }

        $booking->load(['guest', 'room.roomType', 'payment.advances']);
        $targetRoomId = ! empty($validated['roomID']) ? (int) $validated['roomID'] : (int) $booking->roomID;
        $targetRoom = Room::query()->with('roomType')->findOrFail($targetRoomId);

        if (! empty($validated['roomtype_id']) && (int) $targetRoom->roomtypeID !== (int) $validated['roomtype_id']) {
            return redirect()->route('inhouse.coming')->with('swal', [
                'text' => 'Selected room does not belong to the chosen room category.',
                'icon' => 'warning',
            ]);
        }

        $hotel = $this->lodgeQuery->getHotel();
        $inTime = $hotel?->checkintime ?? '11:00:00';
        $outTime = $hotel?->checkouttime ?? '10:00:00';

        $checkInDateTime = $validated['datein'].' '.$inTime;
        $checkOutDateTime = $validated['dateout'].' '.$outTime;

        // Check if another confirmed & paid/advance booking occupies the target room in the new window
        $conflictExists = Booking::query()
            ->where('bookingID', '!=', $booking->bookingID)
            ->where('roomID', $targetRoomId)
            ->where('bookingstatus', 'confirm')
            ->where('checkindate', '<', $checkOutDateTime)
            ->where('checkoutdate', '>', $checkInDateTime)
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->exists();

        if ($conflictExists) {
            return redirect()->route('inhouse.coming')->with('swal', [
                'text' => "Room #{$targetRoom->roomnumber} is already booked between {$validated['datein']} and {$validated['dateout']}. Please choose different dates or another available room.",
                'icon' => 'warning',
            ]);
        }

        $days = max(1, (int) Carbon::parse($validated['datein'])->diffInDays(Carbon::parse($validated['dateout'])));
        $rate = (float) ($targetRoom->roomType?->pricepernight ?? $booking->room_rate);
        $newTotal = $days * $rate;

        $grossPaid = (float) ($booking->payment?->advances->sum(fn ($a) => (float) $a->adv_Amount) ?? 0);
        $alreadyRefunded = (float) ($booking->refund_amount ?? 0);
        $netPaidBefore = max(0, $grossPaid - $alreadyRefunded);
        $difference = $newTotal - $netPaidBefore;

        $now = Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s');
        $reason = trim($validated['reschedule_reason']);
        $payAdditionalNow = ($validated['additional_pay_now'] ?? '0') === '1';
        $additionalMethod = ($validated['additional_payment_method'] ?? null) ?: 'Cash';
        $refundMethod = ($validated['refund_method'] ?? null) ?: 'Cash';

        DB::transaction(function () use (
            $booking,
            $targetRoomId,
            $checkInDateTime,
            $checkOutDateTime,
            $days,
            $newTotal,
            $netPaidBefore,
            $alreadyRefunded,
            $difference,
            $now,
            $reason,
            $payAdditionalNow,
            $additionalMethod,
            $refundMethod
        ) {
            $bookingUpdate = [
                'roomID' => $targetRoomId,
                'checkindate' => $checkInDateTime,
                'checkoutdate' => $checkOutDateTime,
                'bookingdays' => $days,
                'totalprice' => $newTotal,
                'reschedule_reason' => $reason,
                'rescheduled_by' => Auth::id(),
                'rescheduled_at' => $now,
            ];

            if ($difference < -0.001) {
                $refundDue = abs($difference);
                $bookingUpdate['refund_amount'] = $alreadyRefunded + $refundDue;
                $bookingUpdate['refund_method'] = $refundMethod;
            }

            $booking->update($bookingUpdate);

            if ($booking->payment) {
                if ($difference > 0.001 && $payAdditionalNow) {
                    Advance::create([
                        'adv_Amount' => (string) $difference,
                        'Adv_Remain' => '0',
                        'Adv_Date' => $now,
                        'Adv_PayMethod' => $additionalMethod,
                        'Adv_Remarks' => 'Reschedule / Rate change top-up: '.$reason,
                        'Adv_Status' => 'Full',
                        'paymentID' => $booking->payment->paymentID,
                    ]);

                    $booking->payment->update([
                        'amount' => $newTotal,
                        'paymentstatus' => 'Paid',
                        'paymentMethod' => 'Multiple',
                    ]);
                } elseif ($difference > 0.001) {
                    $booking->payment->update([
                        'amount' => $newTotal,
                        'paymentstatus' => $netPaidBefore > 0 ? 'Advance' : 'Waiting',
                    ]);
                } else {
                    $booking->payment->update([
                        'amount' => $newTotal,
                        'paymentstatus' => 'Paid',
                    ]);
                }
            }
        });

        $guestName = $booking->guest?->full_name ?? 'Guest';
        $msg = "Booking for {$guestName} rescheduled to {$validated['datein']} → {$validated['dateout']} ({$days} night(s), Room #{$targetRoom->roomnumber}).";
        if ($difference > 0.001) {
            $msg .= $payAdditionalNow
                ? ' Additional TZS. '.number_format($difference)." collected ({$additionalMethod})."
                : ' Additional balance of TZS. '.number_format($difference).' added as Advance due.';
        } elseif ($difference < -0.001) {
            $msg .= ' Refund of TZS. '.number_format(abs($difference))." ({$refundMethod}) recorded.";
        }

        return redirect()->route('inhouse.coming')->with('swal', [
            'text' => $msg,
            'icon' => 'success',
        ]);
    }

    public function swapAvailableRooms(Booking $booking): JsonResponse
    {
        $booking->load(['room.roomType']);
        $roomTypeId = (int) ($booking->room?->roomtypeID ?? 0);

        if ($booking->bookingstatus !== 'confirm' || $roomTypeId === 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Only confirmed bookings with a valid room category can be swapped.',
            ]);
        }

        $busyRoomIds = Booking::query()
            ->where('bookingID', '!=', $booking->bookingID)
            ->where('bookingstatus', 'confirm')
            ->where('checkindate', '<', $booking->checkoutdate)
            ->where('checkoutdate', '>', $booking->checkindate)
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->pluck('roomID')
            ->unique()
            ->all();

        $availableRooms = Room::query()
            ->where('roomtypeID', $roomTypeId)
            ->where('roomID', '!=', $booking->roomID)
            ->where('roomnumber', '!=', 'Default')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'inactive');
            })
            ->when(! empty($busyRoomIds), fn ($q) => $q->whereNotIn('roomID', $busyRoomIds))
            ->orderBy('roomnumber')
            ->get(['roomID', 'roomnumber']);

        return response()->json([
            'ok' => true,
            'currentRoomID' => (int) $booking->roomID,
            'currentRoomNumber' => (string) ($booking->room?->roomnumber ?? $booking->roomID),
            'categoryName' => (string) ($booking->room?->roomType?->name ?? 'Same Category'),
            'rate' => (float) ($booking->room?->roomType?->pricepernight ?? 0),
            'availableRooms' => $availableRooms->map(fn (Room $r) => [
                'roomID' => (int) $r->roomID,
                'roomnumber' => (string) $r->roomnumber,
            ])->values(),
        ]);
    }

    public function swapRoom(Request $request, Booking $booking): RedirectResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'new_room_id' => ['required', 'integer', Rule::exists('room', 'roomID')->where('hotelID', $hotelId)],
            'swap_reason' => ['required', 'string', 'min:3', 'max:255'],
            'redirect_to' => ['nullable', 'in:inhouse,coming'],
        ]);

        $redirectRoute = ($validated['redirect_to'] ?? 'inhouse') === 'coming' ? 'inhouse.coming' : 'inhouse.index';

        if ($booking->bookingstatus !== 'confirm') {
            return redirect()->route($redirectRoute)->with('swal', [
                'text' => 'Only confirmed bookings can be swapped.',
                'icon' => 'info',
            ]);
        }

        $booking->load(['guest', 'room.roomType']);
        $oldRoomId = (int) $booking->roomID;
        $oldRoomNumber = (string) ($booking->room?->roomnumber ?? $oldRoomId);
        $targetRoomId = (int) $validated['new_room_id'];

        if ($targetRoomId === $oldRoomId) {
            return redirect()->route($redirectRoute)->with('swal', [
                'text' => 'Please select a different room to swap into.',
                'icon' => 'warning',
            ]);
        }

        $targetRoom = Room::query()->with('roomType')->findOrFail($targetRoomId);

        if ((int) $targetRoom->roomtypeID !== (int) ($booking->room?->roomtypeID ?? 0)
            || $targetRoom->roomnumber === 'Default'
            || strtolower((string) $targetRoom->status) === 'inactive') {
            return redirect()->route($redirectRoute)->with('swal', [
                'text' => 'Swap target must be an active room in the same category and rate.',
                'icon' => 'warning',
            ]);
        }

        $conflictExists = Booking::query()
            ->where('bookingID', '!=', $booking->bookingID)
            ->where('roomID', $targetRoomId)
            ->where('bookingstatus', 'confirm')
            ->where('checkindate', '<', $booking->checkoutdate)
            ->where('checkoutdate', '>', $booking->checkindate)
            ->whereHas('payment', function ($q) {
                $q->whereIn('paymentstatus', ['Paid', 'paid', 'Advance']);
            })
            ->exists();

        if ($conflictExists) {
            return redirect()->route($redirectRoute)->with('swal', [
                'text' => "Room #{$targetRoom->roomnumber} already has an overlapping in-house or coming guest for these dates.",
                'icon' => 'warning',
            ]);
        }

        $booking->update([
            'swapped_from_room_id' => $oldRoomId,
            'roomID' => $targetRoomId,
            'swap_reason' => trim($validated['swap_reason']),
            'swapped_by' => Auth::id(),
            'swapped_at' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
        ]);

        $guestName = $booking->guest?->full_name ?? 'Guest';

        return redirect()->route($redirectRoute)->with('swal', [
            'text' => "Room swapped for {$guestName}: #{$oldRoomNumber} → #{$targetRoom->roomnumber}.",
            'icon' => 'success',
        ]);
    }
}
