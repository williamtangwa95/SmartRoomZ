<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var Staff $staff */
        $staff = Auth::user();

        $validated = $request->validate([
            'dob' => ['required', 'date', 'before_or_equal:today'],
            'phonenumber' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:60'],
            'file' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($validated['phonenumber'] !== $staff->phonenumber) {
            $exists = Staff::query()
                ->where('phonenumber', $validated['phonenumber'])
                ->where('staffID', '!=', $staff->staffID)
                ->exists();

            if ($exists) {
                return back()->with('swal', [
                    'text' => 'Your phone number entered already exists, check it and try again. Thank you.',
                    'icon' => 'warning',
                ]);
            }
        }

        $staff->dateofbirth = $validated['dob'];
        $staff->phonenumber = $validated['phonenumber'];
        $staff->email = $validated['email'];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $pd = Carbon::now('Africa/Nairobi')->format('Ymd_His');
            $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg';
            $filename = md5('profile_'.$pd).'.'.$extension;

            $destination = public_path('images/profile');
            if (! is_dir($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $staff->profilepicture = $filename;
        }

        $staff->save();

        return back()->with('swal', [
            'text' => 'User profile updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function changePassword(Request $request): RedirectResponse
    {
        /** @var Staff $staff */
        $staff = Auth::user();

        $validated = $request->validate([
            'currentpassword' => ['required', 'string'],
            'newpassword' => ['required', 'string', 'min:4'],
            'confirmpassword' => ['required', 'same:newpassword'],
        ]);

        if (! $staff->verifyPassword($validated['currentpassword'])) {
            return back()->with('swal', [
                'text' => 'Something went wrong, current password is incorrect. No password change made.',
                'icon' => 'error',
            ]);
        }

        $staff->password = Hash::make($validated['newpassword']);
        $staff->save();

        return back()->with('swal', [
            'text' => 'Password changed successfully, Thank you.',
            'icon' => 'success',
        ]);
    }
}
