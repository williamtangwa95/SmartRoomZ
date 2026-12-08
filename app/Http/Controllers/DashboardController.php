<?php

namespace App\Http\Controllers;

use App\Models\Advance;
use App\Models\Booking;
use App\Models\CashReceive;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Staff;
use App\Models\Subscription;
use App\Services\LodgeQueryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly LodgeQueryService $lodgeQuery) {}

    public function index(): View
    {
        $now = Carbon::now('Africa/Nairobi');
        $window = $this->lodgeQuery->todayWindow();
        $todayDate = $window['todaydate'];
        $staffId = Auth::id();
        $hotel = $this->lodgeQuery->getHotel();

        $inhouseBookings = $this->lodgeQuery->getOccupiedBookings(
            $window['checkindate'],
            $window['checkoutdate'],
            $window['nowdatetime']
        );

        $hotelId = Auth::user()?->hotelID;
        $countInhouse = $inhouseBookings->count();
        $countBookingGuest = Booking::query()->where('bookingstatus', 'pending')->count();
        $countStaff = Staff::query()->where('hotelID', $hotelId)->where('roleID', '!=', 5)->count();
        $activeStaffCount = Staff::query()->where('hotelID', $hotelId)->where('roleID', '!=', 5)->where('status', 'Active')->count();
        $countCategories = RoomType::query()->count();
        $countSubscribers = Subscription::query()->count();

        $allRooms = Room::query()
            ->with('roomType')
            ->where('roomnumber', '!=', 'Default')
            ->orderBy('roomnumber')
            ->get();

        $countRoom = $allRooms->count();

        $bookedRoomIds = $this->lodgeQuery->getBookedRoomIds(
            $window['checkindate'],
            $window['checkoutdate'],
            $window['nowdatetime']
        );

        $bookedCount = $allRooms->whereIn('roomID', $bookedRoomIds)->count();
        $unbookedCount = max(0, $countRoom - $bookedCount);
        $occupancyRate = $countRoom > 0 ? (int) round(($bookedCount / $countRoom) * 100) : 0;

        // Room status chips for quick visual glance
        $roomTiles = $allRooms->map(function (Room $room) use ($bookedRoomIds) {
            $isBooked = in_array($room->roomID, $bookedRoomIds, true);
            $state = $room->status !== 'Active'
                ? 'inactive'
                : ($isBooked ? 'booked' : 'available');

            return [
                'roomID' => $room->roomID,
                'roomnumber' => $room->roomnumber,
                'category' => $room->roomType?->name ?? 'Standard',
                'price' => (float) ($room->roomType?->pricepernight ?? 0),
                'state' => $state,
            ];
        });

        // Today's Cash Full Pay & Cash Advance for current staff
        $todayAdvances = Advance::query()
            ->with('payment')
            ->whereDate('Adv_Date', $todayDate)
            ->whereHas('payment', fn ($q) => $q->where('staffID', $staffId))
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

        // Overall Revenue & Booking Health Metrics
        $completePaymentsCount = Payment::query()->where('paymentstatus', 'Paid')->count();
        $advancePaymentsCount = Payment::query()->where('paymentstatus', 'Advance')->count();
        $attemptingCount = Payment::query()->where('paymentstatus', 'Waiting')->count();
        $cancelledBookingsCount = Booking::query()->where('bookingstatus', 'cancel')->count();
        $totalBookingsAll = max(1, Booking::query()->count());

        $completePct = min(100, (int) round(($completePaymentsCount / $totalBookingsAll) * 100));
        $advancePct = min(100, (int) round(($advancePaymentsCount / $totalBookingsAll) * 100));
        $waitingPct = min(100, (int) round(($attemptingCount / $totalBookingsAll) * 100));
        $cancelledPct = min(100, (int) round(($cancelledBookingsCount / $totalBookingsAll) * 100));

        $allAdvances = Advance::query()->whereHas('payment')->get();
        $totalCollectedRevenue = (float) $allAdvances->sum(fn ($a) => (float) $a->adv_Amount);

        $outstandingPayments = Payment::query()
            ->with('advances')
            ->whereIn('paymentstatus', ['Advance', 'Waiting'])
            ->get();

        $totalOutstanding = (float) $outstandingPayments->sum(function (Payment $p) {
            $paid = (float) $p->advances->sum(fn ($a) => (float) $a->adv_Amount);

            return max(0, (float) $p->amount - $paid);
        });

        $hour = (int) $now->format('H');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $formattedDate = $now->format('l, d M Y');

        return view('dashboard.index', compact(
            'hotel',
            'greeting',
            'formattedDate',
            'countRoom',
            'bookedCount',
            'unbookedCount',
            'occupancyRate',
            'roomTiles',
            'countCategories',
            'countBookingGuest',
            'countInhouse',
            'totalAdvPay',
            'totalFullPay',
            'totalCashReceived',
            'totalCollectedRevenue',
            'totalOutstanding',
            'countStaff',
            'activeStaffCount',
            'countSubscribers',
            'completePaymentsCount',
            'advancePaymentsCount',
            'cancelledBookingsCount',
            'completePct',
            'advancePct',
            'waitingPct',
            'cancelledPct',
            'attemptingCount'
        ));
    }

    public function submitCashReceived(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cash' => ['required', 'numeric', 'min:0'],
        ]);

        CashReceive::create([
            'amount' => (string) $validated['cash'],
            'staff_ID' => Auth::id(),
            'received_date' => Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s'),
            'comments' => 'Null',
            'status' => 'Not approved',
        ]);

        return redirect()->route('dashboard')->with('swal', [
            'text' => 'Cash report submitted successfully.',
            'icon' => 'success',
        ]);
    }

    public function lodgeStatus(Request $request): View|JsonResponse
    {
        $hotel = $this->lodgeQuery->getHotel();
        $intime = $hotel?->checkintime ?? '11:00:00';
        $outtime = $hotel?->checkouttime ?? '10:00:00';

        $window = $this->lodgeQuery->todayWindow();
        $minDateIn = $window['checkindate'];
        $minDateOut = $window['checkoutdate'];

        $selectedDateIn = $request->input('datein');
        $selectedDateOut = $request->input('dateout');
        $selectedRoomTypeId = $request->filled('roomtype_id') ? (int) $request->input('roomtype_id') : null;
        $hasDateFilter = (bool) ($selectedDateIn && $selectedDateOut);
        $isFiltered = $hasDateFilter || $selectedRoomTypeId !== null;

        if ($hasDateFilter) {
            $checkindate = $selectedDateIn.' '.$intime;
            $checkoutdate = $selectedDateOut.' '.$outtime;
            $nowdatetime = $selectedDateIn.' '.$outtime;
            $periodLabel = Carbon::parse($selectedDateIn)->format('d M Y').' — '.Carbon::parse($selectedDateOut)->format('d M Y');
        } else {
            $checkindate = $window['checkindate'];
            $checkoutdate = $window['checkoutdate'];
            $nowdatetime = $window['nowdatetime'];
            $periodLabel = 'Today, '.Carbon::now('Africa/Nairobi')->format('d M Y');
        }

        $roomTypes = RoomType::query()->orderBy('name')->get();

        $availableRooms = $this->lodgeQuery->getAvailableRooms(
            $checkindate,
            $checkoutdate,
            $nowdatetime,
            $selectedRoomTypeId
        );
        $bookedRooms = $this->lodgeQuery->getBookedRooms($checkindate, $checkoutdate, $nowdatetime);
        $bookedGuests = $this->lodgeQuery->getOccupiedBookings($checkindate, $checkoutdate, $nowdatetime);

        if ($selectedRoomTypeId !== null) {
            $bookedRooms = $bookedRooms->where('roomtypeID', $selectedRoomTypeId)->values();
            $bookedGuests = $bookedGuests->filter(
                fn (Booking $b) => (int) ($b->room?->roomtypeID ?? 0) === $selectedRoomTypeId
            )->values();
        }

        $totalRooms = $availableRooms->count() + $bookedRooms->count();
        $occupancyRate = $totalRooms > 0 ? (int) round(($bookedRooms->count() / $totalRooms) * 100) : 0;

        $data = compact(
            'hotel',
            'minDateIn',
            'minDateOut',
            'selectedDateIn',
            'selectedDateOut',
            'selectedRoomTypeId',
            'roomTypes',
            'isFiltered',
            'periodLabel',
            'totalRooms',
            'occupancyRate',
            'availableRooms',
            'bookedRooms',
            'bookedGuests'
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'periodLabel' => $periodLabel,
                'isFiltered' => $isFiltered,
                'html' => view('dashboard.partials.lodge_status_results', $data)->render(),
            ]);
        }

        return view('dashboard.lodge_status', $data);
    }
}
