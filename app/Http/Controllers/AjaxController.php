<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomType;
use App\Services\LodgeQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AjaxController extends Controller
{
    public function __construct(private readonly LodgeQueryService $lodgeQuery) {}

    public function countries(Request $request): Response
    {
        $nationality = (string) $request->input('nationality', '');

        if ($nationality === 'Tanzanian') {
            return response('<option value="Tanzania, United Republic of" selected>Tanzania, United Republic of</option>');
        }

        if ($nationality === 'Foreigner') {
            $html = '<option value="" selected>Select your nation</option>';
            foreach ($this->lodgeQuery->getForeignCountries() as $country) {
                $escaped = e($country);
                $html .= "<option value=\"{$escaped}\">{$escaped}</option>";
            }

            return response($html);
        }

        return response('<option value="" selected>Select your nation</option>');
    }

    public function roomRates(Request $request): Response
    {
        $nationality = (string) $request->input('nationality', '');
        $roomTypes = RoomType::query()->orderBy('roomtypeID')->get();

        $html = '<option value="" selected>Select Room Rate</option>';

        foreach ($roomTypes as $rt) {
            $label = $rt->name.' - TZS. '.number_format((float) $rt->pricepernight);
            $html .= '<option value="'.$rt->roomtypeID.'">'.e($label).'</option>';
        }

        return response($html);
    }

    public function defaultRoom(Request $request): Response
    {
        $roomtypeId = (int) $request->input('roomtype_id', 0);

        if ($roomtypeId <= 0) {
            return response('<option value="">Select Room</option>');
        }

        $room = Room::query()
            ->where('roomtypeID', $roomtypeId)
            ->where('roomnumber', 'Default')
            ->first();

        if (! $room) {
            return response('<option value="">Select Room</option>');
        }

        return response('<option selected value="'.$room->roomID.'">'.e($room->roomnumber).'</option>');
    }

    public function upgradeRooms(Request $request): Response
    {
        $roomtypeId = (int) $request->input('roomtype_id', 0);

        if ($roomtypeId <= 0) {
            return response('<option value="">Select Room</option>');
        }

        $rooms = Room::query()
            ->where('roomtypeID', $roomtypeId)
            ->where('roomnumber', '!=', 'Default')
            ->where('status', 'Active')
            ->orderBy('roomnumber')
            ->get();

        $html = '<option value="" selected>Select Room</option>';
        foreach ($rooms as $room) {
            $html .= '<option value="'.$room->roomID.'">'.e($room->roomnumber).'</option>';
        }

        return response($html);
    }

    public function checkRooms(Request $request): JsonResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'roomtype_id' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'datein' => ['required', 'date'],
            'dateout' => ['required', 'date', 'after:datein'],
        ]);

        $hotel = $this->currentHotel();
        $rawIn = $hotel?->checkintime ?? '11:00:00';
        $rawOut = $hotel?->checkouttime ?? '10:00:00';
        $inTime = strlen($rawIn) === 5 ? $rawIn.':00' : $rawIn;
        $outTime = strlen($rawOut) === 5 ? $rawOut.':00' : $rawOut;

        $roomType = RoomType::query()->findOrFail((int) $validated['roomtype_id']);
        $checkIn = $validated['datein'].' '.$inTime;
        $checkOut = $validated['dateout'].' '.$outTime;
        $nowDateTime = $validated['datein'].' '.$outTime;

        $rooms = $this->lodgeQuery->getAvailableRooms(
            $checkIn,
            $checkOut,
            $nowDateTime,
            (int) $roomType->roomtypeID,
            true
        );

        return response()->json([
            'ok' => true,
            'categoryName' => $roomType->name,
            'rate' => (float) $roomType->pricepernight,
            'availableCount' => $rooms->count(),
            'rooms' => $rooms->map(fn (Room $r) => [
                'roomID' => (int) $r->roomID,
                'roomnumber' => (string) $r->roomnumber,
            ])->values(),
        ]);
    }
}
