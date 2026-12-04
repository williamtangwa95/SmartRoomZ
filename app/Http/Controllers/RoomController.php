<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $hotel = $this->currentHotel();
        $rooms = Room::query()
            ->with('roomType')
            ->withCount('bookings')
            ->where('roomnumber', '!=', 'Default')
            ->orderBy('roomID')
            ->get();

        $totalRooms = $rooms->count();
        $activeRooms = $rooms->where('status', 'Active')->count();
        $inactiveRooms = max(0, $totalRooms - $activeRooms);
        $categoriesCount = RoomType::query()->count();

        return view('rooms.index', compact(
            'hotel',
            'rooms',
            'totalRooms',
            'activeRooms',
            'inactiveRooms',
            'categoriesCount'
        ));
    }

    public function create(): View
    {
        $roomTypes = RoomType::query()->orderBy('name')->get();

        return view('rooms.create', compact('roomTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:40'],
            'roomtype' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'roomstatus' => ['required', 'in:Active,Inactive'],
        ]);

        $existing = Room::query()
            ->with('roomType')
            ->where('roomnumber', $validated['room_number'])
            ->where('roomtypeID', $validated['roomtype'])
            ->first();

        if ($existing) {
            $typeName = $existing->roomType?->name ?? '';

            return redirect()->route('rooms.create')->with('swal', [
                'text' => "Room {$validated['room_number']} already exists belonging to {$typeName}. Please enter a new room number. Thank you.",
                'icon' => 'error',
            ]);
        }

        Room::create([
            'roomnumber' => $validated['room_number'],
            'status' => $validated['roomstatus'],
            'hotelID' => $hotelId ?? 1,
            'roomtypeID' => $validated['roomtype'],
        ]);

        return redirect()->route('rooms.index')->with('swal', [
            'text' => 'Room added successfully.',
            'icon' => 'success',
        ]);
    }

    public function edit(Room $room): View
    {
        $room->load('roomType');
        $roomTypes = RoomType::query()->orderBy('name')->get();

        return view('rooms.edit', compact('room', 'roomTypes'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $hotelId = Auth::user()?->hotelID;
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:40'],
            'roomtype' => ['required', 'integer', Rule::exists('roomtype', 'roomtypeID')->where('hotelID', $hotelId)],
            'roomstatus' => ['required', 'in:Active,Inactive'],
        ]);

        if (
            $validated['room_number'] === $room->roomnumber
            && (int) $validated['roomtype'] === (int) $room->roomtypeID
            && $validated['roomstatus'] === $room->status
        ) {
            return back()->with('swal', [
                'text' => 'No changes made to room information. Thank you.',
                'icon' => 'info',
            ]);
        }

        $duplicate = Room::query()
            ->with('roomType')
            ->where('roomnumber', $validated['room_number'])
            ->where('roomtypeID', $validated['roomtype'])
            ->where('status', $validated['roomstatus'])
            ->where('roomID', '!=', $room->roomID)
            ->first();

        if ($duplicate) {
            $typeName = $duplicate->roomType?->name ?? '';

            return redirect()->route('rooms.index')->with('swal', [
                'text' => "Room number belonging to {$typeName} already exists. Please enter another unique room number. Thank you.",
                'icon' => 'warning',
            ]);
        }

        $room->update([
            'roomnumber' => $validated['room_number'],
            'status' => $validated['roomstatus'],
            'roomtypeID' => $validated['roomtype'],
        ]);

        return redirect()->route('rooms.index')->with('swal', [
            'text' => 'Room updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->bookings()->exists()) {
            return redirect()->route('rooms.index')->with('swal', [
                'text' => 'Cannot delete room that has existing bookings.',
                'icon' => 'error',
            ]);
        }

        try {
            $room->delete();

            return redirect()->route('rooms.index')->with('swal', [
                'text' => 'Room deleted successfully.',
                'icon' => 'success',
            ]);
        } catch (QueryException) {
            return redirect()->route('rooms.index')->with('swal', [
                'text' => 'Room deleting failed, something went wrong.',
                'icon' => 'error',
            ]);
        }
    }
}
