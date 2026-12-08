<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $hotel = $this->currentHotel();
        $categories = RoomType::query()
            ->withCount('rooms')
            ->orderBy('roomtypeID')
            ->get();

        $totalCategories = $categories->count();
        $physicalRoomsCount = Room::query()->where('roomnumber', '!=', 'Default')->count();
        $minLocalRate = $categories->isNotEmpty() ? (float) $categories->min(fn ($c) => (float) $c->pricepernight) : 0;
        $maxLocalRate = $categories->isNotEmpty() ? (float) $categories->max(fn ($c) => (float) $c->pricepernight) : 0;

        return view('categories.index', compact(
            'hotel',
            'categories',
            'totalCategories',
            'physicalRoomsCount',
            'minLocalRate',
            'maxLocalRate'
        ));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'roomtype_name' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'pricepernight' => ['required', 'numeric', 'min:0'],
            'pricepernightForeigner' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (RoomType::query()->where('name', $validated['roomtype_name'])->exists()) {
            return back()->withInput()->with('swal', [
                'text' => 'Room type exists. Please enter a new room category that does not exist. Thank you.',
                'icon' => 'error',
            ]);
        }

        DB::transaction(function () use ($validated) {
            $roomType = RoomType::create([
                'name' => $validated['roomtype_name'],
                'description' => $validated['description'],
                'pricepernight' => (string) $validated['pricepernight'],
                'pricepernightForeigner' => (string) ($validated['pricepernightForeigner'] ?? 0),
                'capacity' => $validated['capacity'],
            ]);

            // Create Default room to support initial pending bookings
            Room::create([
                'roomnumber' => 'Default',
                'status' => 'Active',
                'hotelID' => Auth::user()?->hotelID ?? 1,
                'roomtypeID' => $roomType->roomtypeID,
            ]);
        });

        return redirect()->route('categories.index')->with('swal', [
            'text' => 'Room category added successfully.',
            'icon' => 'success',
        ]);
    }

    public function edit(RoomType $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, RoomType $category): RedirectResponse
    {
        $validated = $request->validate([
            'roomtype_name' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'pricepernight' => ['required', 'numeric', 'min:0'],
            'Foreigner' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validated['roomtype_name'] !== $category->name) {
            $exists = RoomType::query()
                ->where('name', $validated['roomtype_name'])
                ->where('roomtypeID', '!=', $category->roomtypeID)
                ->exists();

            if ($exists) {
                return back()->withInput()->with('swal', [
                    'text' => 'Room category exists. Please enter a new room category that does not exist. Thank you.',
                    'icon' => 'error',
                ]);
            }
        }

        $category->update([
            'name' => $validated['roomtype_name'],
            'description' => $validated['description'],
            'pricepernight' => (string) $validated['pricepernight'],
            'pricepernightForeigner' => (string) ($validated['Foreigner'] ?? $category->pricepernightForeigner ?? 0),
            'capacity' => $validated['capacity'],
        ]);

        return redirect()->route('categories.index')->with('swal', [
            'text' => 'Room category updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function destroy(RoomType $category): RedirectResponse
    {
        if ($category->rooms()->count() >= 2) {
            return redirect()->route('categories.index')->with('swal', [
                'text' => 'Cannot delete category while rooms are assigned to it.',
                'icon' => 'error',
            ]);
        }

        try {
            DB::transaction(function () use ($category) {
                Room::query()
                    ->where('roomtypeID', $category->roomtypeID)
                    ->where('roomnumber', 'Default')
                    ->delete();

                $category->delete();
            });

            return redirect()->route('categories.index')->with('swal', [
                'text' => 'Room category deleted successfully.',
                'icon' => 'success',
            ]);
        } catch (QueryException) {
            return redirect()->route('categories.index')->with('swal', [
                'text' => 'Room category not deleted because it has existing booking records.',
                'icon' => 'error',
            ]);
        }
    }
}
