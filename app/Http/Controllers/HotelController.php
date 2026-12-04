<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HotelController extends Controller
{
    public function show(): View
    {
        $hotel = Hotel::query()->findOrFail(Auth::user()?->hotelID);

        return view('lodge.show', compact('hotel'));
    }

    public function edit(Hotel $hotel): View|RedirectResponse
    {
        if ((int) $hotel->hotelID !== (int) Auth::user()?->hotelID) {
            return redirect()->route('lodge.show')->with('swal', [
                'text' => 'You do not have permission to edit another property profile.',
                'icon' => 'error',
            ]);
        }

        return view('lodge.edit', compact('hotel'));
    }

    public function update(Request $request, Hotel $hotel): RedirectResponse
    {
        if ((int) $hotel->hotelID !== (int) Auth::user()?->hotelID) {
            return redirect()->route('lodge.show')->with('swal', [
                'text' => 'You do not have permission to update another property profile.',
                'icon' => 'error',
            ]);
        }
        $validated = $request->validate([
            'hotelRegNo' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:60'],
            'website' => ['required', 'string', 'max:255'],
            'stars' => ['required', 'integer', 'min:1', 'max:7'],
            'checkintime' => ['required'],
            'checkouttime' => ['required'],
            'OperationHours' => ['required', 'string', 'max:255'],
        ]);

        $hotel->update($validated);

        return redirect()->route('lodge.show')->with('swal', [
            'text' => 'Lodge profile updated successfully. Thank you.',
            'icon' => 'success',
        ]);
    }
}
