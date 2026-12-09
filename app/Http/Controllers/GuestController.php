<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Hotel;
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

class GuestController extends Controller
{
    public function __construct(private readonly LodgeQueryService $lodgeQuery) {}

    public function create(Request $request): View
    {
        $now = Carbon::now('Africa/Nairobi');
        $minDateIn = $now->toDateString();
        $minDateOut = $now->copy()->addDay()->toDateString();
        $maxDob = $now->toDateString();

        $search = trim((string) $request->input('search', ''));
        $guestId = $request->filled('guest_id') ? (int) $request->input('guest_id') : null;
        $foundGuest = null;
        $searchToast = null;

        if ($guestId) {
            $foundGuest = Guest::query()->find($guestId);
            if ($foundGuest) {
                $search = $foundGuest->full_name;
                $searchToast = [
                    'icon' => 'success',
                    'title' => 'Guest records found, you can proceed with booking! Thank you',
                ];
            }
        } elseif ($search !== '') {
            $foundGuest = $this->buildGuestSearchQuery($search)
                ->orderByDesc('guestID')
                ->first();

            if ($foundGuest) {
                $searchToast = [
                    'icon' => 'success',
                    'title' => 'Guest records found, you can proceed with booking! Thank you',
                ];
            } else {
                $searchToast = [
                    'icon' => 'error',
                    'title' => 'No guest records found!, Thank you',
                ];
            }
        }

        $hotel = $this->lodgeQuery->getHotel();
        $roomTypes = RoomType::query()->orderBy('name')->get();
        $countries = $this->lodgeQuery->getForeignCountries();

        return view('guests.register', compact(
            'hotel',
            'minDateIn',
            'minDateOut',
            'maxDob',
            'search',
            'foundGuest',
            'searchToast',
            'roomTypes',
            'countries'
        ));
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['ok' => true, 'guests' => []]);
        }

        $guests = $this->buildGuestSearchQuery($q)
            ->orderByDesc('guestID')
            ->limit(10)
            ->get()
            ->map(fn (Guest $g) => [
                'guestID' => (int) $g->guestID,
                'full_name' => $g->full_name,
                'title' => (string) ($g->title ?? ''),
                'fname' => (string) ($g->firstname ?? ''),
                'lname' => (string) ($g->lastname ?? ''),
                'gender' => (string) ($g->gender ?? 'Male'),
                'adult_count' => (string) ($g->adult_count ?? '1'),
                'children_count' => (string) ($g->children_count ?? '0'),
                'phone' => (string) ($g->phone ?? ''),
                'email' => (string) ($g->email ?? ''),
                'dob' => $g->dateofbirth ? substr((string) $g->dateofbirth, 0, 10) : '',
                'tribe' => (string) ($g->tribe ?? ''),
                'occupation' => (string) ($g->occupation ?? ''),
                'travel_from' => (string) ($g->travel_from ?? ''),
                'travel_to' => (string) ($g->travel_to ?? ''),
                'nation' => $g->isTanzanian() ? 'Tanzanian' : 'Foreigner',
                'country' => (string) ($g->country ?? ''),
                'address' => (string) ($g->address ?? ''),
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'guests' => $guests,
        ]);
    }

    private function buildGuestSearchQuery(string $search)
    {
        $terms = preg_split('/\s+/', trim($search)) ?: [];

        return Guest::query()->where(function ($outer) use ($terms) {
            foreach ($terms as $term) {
                $outer->where(function ($q) use ($term) {
                    $q->where('firstname', 'like', "%{$term}%")
                        ->orWhere('lastname', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            }
        });
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'fname' => ['required', 'string', 'min:2', 'max:40'],
            'lname' => ['required', 'string', 'min:2', 'max:40'],
            'gender' => ['required', 'in:Male,Female'],
            'adult' => ['required', 'integer', 'min:1'],
            'children' => ['required', 'integer', 'min:0'],
            'nation' => ['required', 'in:Tanzanian,Foreigner'],
            'country' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:60'],
            'phone' => ['required', 'string', 'max:40'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'tribe' => ['required', 'string', 'max:80'],
            'occupation' => ['required', 'string', 'max:100'],
            'travel_from' => ['required', 'string', 'max:100'],
            'travel_to' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'roomtype' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', Auth::user()?->hotelID)],
            'roomnumber' => ['nullable', 'integer'],
            'datein' => ['required', 'date'],
            'dateout' => ['required', 'date', 'after:datein'],
        ]);

        $dateIn = Carbon::parse($validated['datein']);
        $dateOut = Carbon::parse($validated['dateout']);
        $days = max(1, (int) $dateIn->diffInDays($dateOut));

        $hotel = $this->currentHotel();
        $inTime = $hotel?->checkintime ?? '11:00:00';
        $outTime = $hotel?->checkouttime ?? '10:00:00';

        $checkInDateTime = $validated['datein'].' '.$inTime;
        $checkOutDateTime = $validated['dateout'].' '.$outTime;
        $guestDate = Carbon::now('Africa/Nairobi')->format('Y-m-d H:i:s');

        $roomType = RoomType::query()->findOrFail($validated['roomtype']);

        // Resolve the Default room for this category
        $roomId = $validated['roomnumber'] ?? null;
        if (! $roomId || ! Room::query()->where('roomID', $roomId)->exists()) {
            $defaultRoom = Room::query()
                ->where('roomtypeID', $roomType->roomtypeID)
                ->where('roomnumber', 'Default')
                ->first();

            if (! $defaultRoom) {
                $defaultRoom = Room::create([
                    'roomnumber' => 'Default',
                    'status' => 'Active',
                    'hotelID' => $hotel?->hotelID ?? 1,
                    'roomtypeID' => $roomType->roomtypeID,
                ]);
            }
            $roomId = $defaultRoom->roomID;
        }

        $unitRate = (float) $roomType->pricepernight;

        $totalAmount = $unitRate * $days;

        DB::transaction(function () use ($validated, $guestDate, $checkInDateTime, $checkOutDateTime, $days, $totalAmount, $roomId) {
            $guest = Guest::create([
                'firstname' => $validated['fname'],
                'lastname' => $validated['lname'],
                'dateofbirth' => $validated['dob'] ?: null,
                'title' => $validated['title'],
                'country' => $validated['country'],
                'address' => isset($validated['address']) && trim($validated['address']) !== '' ? trim($validated['address']) : null,
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'guestDate' => $guestDate,
                'adult_count' => $validated['adult'],
                'children_count' => $validated['children'],
                'gender' => $validated['gender'],
                'tribe' => trim($validated['tribe']),
                'occupation' => trim($validated['occupation']),
                'travel_from' => trim($validated['travel_from']),
                'travel_to' => trim($validated['travel_to']),
            ]);

            Booking::create([
                'checkindate' => $checkInDateTime,
                'checkoutdate' => $checkOutDateTime,
                'bookingdays' => $days,
                'totalprice' => $totalAmount,
                'bookingstatus' => 'pending',
                'roomID' => $roomId,
                'guestID' => $guest->guestID,
            ]);
        });

        return redirect()->route('bookings.index')->with('swal', [
            'text' => 'Thank you very much. Your Booking sent successfully.',
            'icon' => 'success',
        ]);
    }
}
