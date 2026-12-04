<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\LodgeQueryService;
use Carbon\Carbon;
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

    public function show(Booking $booking): View
    {
        $booking->load(['guest', 'room.roomType', 'payment.advances']);

        return view('inhouse.show', compact('booking'));
    }
}
