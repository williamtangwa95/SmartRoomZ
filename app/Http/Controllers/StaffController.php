<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Role;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    private function authorizeTenantStaff(Staff $staff): ?RedirectResponse
    {
        /** @var Staff|null $authUser */
        $authUser = Auth::user();
        if (! $authUser || (int) $staff->hotelID !== (int) $authUser->hotelID || $staff->isSuperAdmin()) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'You do not have permission to access staff from another property.',
                'icon' => 'error',
            ]);
        }

        return null;
    }

    public function index(): View
    {
        $hotel = $this->currentHotel();
        $staffMembers = Staff::query()
            ->with('role')
            ->where('hotelID', Auth::user()?->hotelID)
            ->where('roleID', '!=', 5)
            ->orderBy('firstname')
            ->get();

        $totalStaff = $staffMembers->count();
        $activeStaff = $staffMembers->where('status', 'Active')->count();
        $inactiveStaff = max(0, $totalStaff - $activeStaff);
        $monthlyPayroll = (float) $staffMembers->where('status', 'Active')->sum('salary');

        return view('staff.index', compact(
            'hotel',
            'staffMembers',
            'totalStaff',
            'activeStaff',
            'inactiveStaff',
            'monthlyPayroll'
        ));
    }

    public function create(): View
    {
        $roles = Role::query()->where('roleID', '!=', 5)->orderBy('roleID')->get();
        $maxDate = Carbon::now('Africa/Nairobi')->toDateString();

        return view('staff.create', compact('roles', 'maxDate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'firstname' => ['required', 'string', 'max:40'],
            'lastname' => ['required', 'string', 'max:40'],
            'gender' => ['required', 'in:Male,Female'],
            'dob' => ['required', 'date', 'before_or_equal:today'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'phonenumber' => ['required', 'string', 'max:40', 'unique:staff,phonenumber'],
            'email' => ['required', 'email', 'max:60'],
            'position' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:Active,Inactive'],
            'hiredate' => ['required', 'date', 'before_or_equal:today'],
            'roleID' => ['required', 'integer', Rule::exists('role', 'roleID')->where(fn ($q) => $q->where('roleID', '!=', 5))],
        ]);

        $exists = Staff::query()
            ->where('phonenumber', $validated['phonenumber'])
            ->where('email', $validated['email'])
            ->where('lastname', $validated['lastname'])
            ->exists();

        if ($exists) {
            return redirect()->route('staff.create')->with('swal', [
                'text' => 'Staff exists, please check information and try again. Thank you.',
                'icon' => 'info',
            ]);
        }

        Staff::create([
            'firstname' => $validated['firstname'],
            'lastname' => $validated['lastname'],
            'gender' => $validated['gender'],
            'position' => $validated['position'] ?? '',
            'salary' => $validated['salary'] ?? 0,
            'dateofbirth' => $validated['dob'],
            'phonenumber' => $validated['phonenumber'],
            'status' => $validated['status'],
            'email' => $validated['email'],
            'hiredate' => $validated['hiredate'],
            'password' => Hash::make($validated['lastname']),
            'profilepicture' => 'NULL',
            'roleID' => $validated['roleID'],
            'hotelID' => Auth::user()?->hotelID ?? 1,
        ]);

        return redirect()->route('staff.index')->with('swal', [
            'text' => 'Staff registered successfully.',
            'icon' => 'success',
        ]);
    }

    public function edit(Staff $staff): View|RedirectResponse
    {
        if ($denied = $this->authorizeTenantStaff($staff)) {
            return $denied;
        }

        /** @var Staff $authUser */
        $authUser = Auth::user();
        if ((int) $staff->roleID === 1 && (int) $authUser->roleID !== 1) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'You do not have permission to edit Owner credentials.',
                'icon' => 'error',
            ]);
        }

        $staff->load('role');
        $roles = Role::query()->where('roleID', '!=', 5)->orderBy('roleID')->get();
        $maxDate = Carbon::now('Africa/Nairobi')->toDateString();

        return view('staff.edit', compact('staff', 'roles', 'maxDate'));
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        if ($denied = $this->authorizeTenantStaff($staff)) {
            return $denied;
        }

        /** @var Staff $authUser */
        $authUser = Auth::user();
        if ((int) $staff->roleID === 1 && (int) $authUser->roleID !== 1) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'You do not have permission to edit Owner credentials.',
                'icon' => 'error',
            ]);
        }

        $validated = $request->validate([
            'firstname' => ['required', 'string', 'max:40'],
            'lastname' => ['required', 'string', 'max:40'],
            'gender' => ['required', 'in:Male,Female'],
            'dob' => ['required', 'date', 'before_or_equal:today'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'phonenumber' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:60'],
            'position' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:Active,Inactive'],
            'hiredate' => ['required', 'date', 'before_or_equal:today'],
            'roleID' => ['required', 'integer', 'exists:role,roleID'],
        ]);

        if ($validated['phonenumber'] !== $staff->phonenumber) {
            $phoneTaken = Staff::query()
                ->where('phonenumber', $validated['phonenumber'])
                ->where('staffID', '!=', $staff->staffID)
                ->exists();

            if ($phoneTaken) {
                return redirect()->route('staff.index')->with('swal', [
                    'text' => 'Staff phone number already exists, occupied by another user. Thank you.',
                    'icon' => 'warning',
                ]);
            }
        }

        $roleId = ((int) $staff->roleID === (int) $authUser->roleID) ? $staff->roleID : $validated['roleID'];
        $status = ($staff->status === 'Active' && (int) $staff->roleID === (int) $authUser->roleID)
            ? 'Active'
            : $validated['status'];

        $staff->update([
            'firstname' => $validated['firstname'],
            'lastname' => $validated['lastname'],
            'gender' => $validated['gender'],
            'position' => $validated['position'] ?? '',
            'salary' => $validated['salary'] ?? 0,
            'dateofbirth' => $validated['dob'],
            'phonenumber' => $validated['phonenumber'],
            'status' => $status,
            'email' => $validated['email'],
            'hiredate' => $validated['hiredate'],
            'roleID' => $roleId,
        ]);

        return redirect()->route('staff.index')->with('swal', [
            'text' => 'Staff updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function resetPassword(Request $request, Staff $staff): RedirectResponse
    {
        if ($denied = $this->authorizeTenantStaff($staff)) {
            return $denied;
        }

        /** @var Staff $authUser */
        $authUser = Auth::user();

        if (! $authUser->isOwner()) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'Only the Owner has permission to reset staff passwords.',
                'icon' => 'error',
            ]);
        }

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
        ]);

        $input = trim($validated['identifier']);
        $staffPhone = trim((string) $staff->phonenumber);
        $staffEmail = trim((string) $staff->email);

        $matchesPhone = $staffPhone !== '' && hash_equals($staffPhone, $input);
        $matchesEmail = $staffEmail !== '' && strcasecmp($staffEmail, $input) === 0;

        if (! $matchesPhone && ! $matchesEmail) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'Confirmation failed. The entered phone number or email does not match '.$staff->full_name.'.',
                'icon' => 'error',
            ]);
        }

        $staff->update([
            'password' => Hash::make('password'),
        ]);

        return redirect()->route('staff.index')->with('swal', [
            'text' => 'Password for '.$staff->full_name.' has been reset to "password" successfully.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        if ($denied = $this->authorizeTenantStaff($staff)) {
            return $denied;
        }

        /** @var Staff $authUser */
        $authUser = Auth::user();

        if (
            (int) $staff->staffID === (int) $authUser->staffID
            || (int) $staff->roleID === 1
            || ((int) $staff->roleID === 2 && (int) $authUser->roleID === 2)
        ) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'You cannot delete this staff account.',
                'icon' => 'error',
            ]);
        }

        try {
            $staff->delete();

            return redirect()->route('staff.index')->with('swal', [
                'text' => 'Staff deleted successfully.',
                'icon' => 'success',
            ]);
        } catch (QueryException) {
            return redirect()->route('staff.index')->with('swal', [
                'text' => 'Cannot delete staff member with existing payment records.',
                'icon' => 'error',
            ]);
        }
    }
}
