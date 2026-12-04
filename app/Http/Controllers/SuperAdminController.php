<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function dashboard(): View
    {
        $properties = Hotel::query()
            ->withCount([
                'rooms' => fn ($q) => $q->where('roomnumber', '!=', 'Default'),
                'roomTypes',
                'staff' => fn ($q) => $q->where('roleID', '!=', 5),
            ])
            ->with(['staff' => fn ($q) => $q->where('roleID', 1)->orderBy('staffID')])
            ->orderByDesc('hotelID')
            ->get();

        $totalProperties = $properties->count();
        $activeProperties = $properties->where('status', 'Active')->count();
        $suspendedProperties = max(0, $totalProperties - $activeProperties);

        $totalStaff = Staff::query()->where('roleID', '!=', 5)->count();
        $totalRooms = Room::query()->where('roomnumber', '!=', 'Default')->count();
        $totalBookings = Booking::query()->count();

        $hotelsCount = $properties->where('property_type', 'Hotel')->count();
        $lodgesCount = $properties->where('property_type', 'Lodge')->count();
        $guestHousesCount = $properties->where('property_type', 'Guest House')->count();

        return view('super_admin.dashboard', compact(
            'properties',
            'totalProperties',
            'activeProperties',
            'suspendedProperties',
            'totalStaff',
            'totalRooms',
            'totalBookings',
            'hotelsCount',
            'lodgesCount',
            'guestHousesCount'
        ));
    }

    public function createProperty(): View
    {
        $propertyTypes = Hotel::PROPERTY_TYPES;

        return view('super_admin.create', compact('propertyTypes'));
    }

    public function storeProperty(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'property_type' => ['required', 'string', 'in:'.implode(',', Hotel::PROPERTY_TYPES)],
            'name' => ['required', 'string', 'max:40'],
            'hotelRegNo' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:60'],
            'address' => ['required', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'stars' => ['required', 'integer', 'min:1', 'max:7'],
            'checkintime' => ['required'],
            'checkouttime' => ['required'],
            'OperationHours' => ['required', 'string', 'max:255'],

            'owner_firstname' => ['required', 'string', 'max:40'],
            'owner_lastname' => ['required', 'string', 'max:40'],
            'owner_gender' => ['required', 'in:Male,Female'],
            'owner_phone' => ['required', 'string', 'max:40', 'unique:staff,phonenumber'],
            'owner_email' => ['required', 'email', 'max:60'],
            'owner_password' => ['required', 'string', 'min:4', 'max:60'],
        ]);

        $today = Carbon::now('Africa/Nairobi')->toDateString();

        DB::transaction(function () use ($validated, $today) {
            $hotel = Hotel::create([
                'hotelRegNo' => trim($validated['hotelRegNo']),
                'name' => trim($validated['name']),
                'property_type' => $validated['property_type'],
                'address' => trim($validated['address']),
                'phone' => trim($validated['phone']),
                'email' => trim($validated['email']),
                'website' => trim((string) ($validated['website'] ?? '')),
                'stars' => (int) $validated['stars'],
                'checkintime' => $validated['checkintime'],
                'checkouttime' => $validated['checkouttime'],
                'OperationHours' => trim($validated['OperationHours']),
                'status' => 'Active',
            ]);

            Staff::create([
                'firstname' => trim($validated['owner_firstname']),
                'lastname' => trim($validated['owner_lastname']),
                'gender' => $validated['owner_gender'],
                'position' => 'Owner',
                'salary' => 0,
                'dateofbirth' => '1990-01-01',
                'phonenumber' => trim($validated['owner_phone']),
                'status' => 'Active',
                'email' => trim($validated['owner_email']),
                'hiredate' => $today,
                'password' => Hash::make($validated['owner_password']),
                'profilepicture' => 'NULL',
                'roleID' => 1,
                'hotelID' => $hotel->hotelID,
            ]);
        });

        return redirect()->route('super-admin.dashboard')->with('swal', [
            'text' => $validated['property_type'].' "'.$validated['name'].'" and Owner account ('.$validated['owner_phone'].') registered successfully.',
            'icon' => 'success',
        ]);
    }

    public function editProperty(Hotel $hotel): View
    {
        $propertyTypes = Hotel::PROPERTY_TYPES;

        return view('super_admin.edit', compact('hotel', 'propertyTypes'));
    }

    public function updateProperty(Request $request, Hotel $hotel): RedirectResponse
    {
        $validated = $request->validate([
            'property_type' => ['required', 'string', 'in:'.implode(',', Hotel::PROPERTY_TYPES)],
            'name' => ['required', 'string', 'max:40'],
            'hotelRegNo' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:60'],
            'address' => ['required', 'string', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'stars' => ['required', 'integer', 'min:1', 'max:7'],
            'checkintime' => ['required'],
            'checkouttime' => ['required'],
            'OperationHours' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Suspended'],
        ]);

        $validated['website'] = trim((string) ($validated['website'] ?? ''));
        $hotel->update($validated);

        return redirect()->route('super-admin.dashboard')->with('swal', [
            'text' => 'Property "'.$hotel->name.'" updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function toggleStatus(Hotel $hotel): RedirectResponse
    {
        $newStatus = strtolower((string) $hotel->status) === 'active' ? 'Suspended' : 'Active';
        $hotel->update(['status' => $newStatus]);

        return redirect()->route('super-admin.dashboard')->with('swal', [
            'text' => 'Property "'.$hotel->name.'" is now '.$newStatus.'.',
            'icon' => 'success',
        ]);
    }

    public function resetOwnerPassword(Hotel $hotel): RedirectResponse
    {
        $owner = Staff::query()
            ->where('hotelID', $hotel->hotelID)
            ->where('roleID', 1)
            ->orderBy('staffID')
            ->first();

        if (! $owner) {
            return redirect()->route('super-admin.dashboard')->with('swal', [
                'text' => 'No Owner account found for '.$hotel->name.'.',
                'icon' => 'error',
            ]);
        }

        $owner->update([
            'password' => Hash::make('password'),
        ]);

        return redirect()->route('super-admin.dashboard')->with('swal', [
            'text' => 'Password for '.$owner->full_name.' ('.$hotel->name.') has been reset to "password".',
            'icon' => 'success',
        ]);
    }
}
