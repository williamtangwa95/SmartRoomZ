<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var Staff $user */
            $user = Auth::user();

            return redirect()->route($user->isSuperAdmin() ? 'super-admin.dashboard' : 'dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phonenumber' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $phonenumber = trim($validated['phonenumber']);
        $password = $validated['password'];

        $staff = Staff::query()
            ->with('hotel')
            ->where('phonenumber', $phonenumber)
            ->where('status', 'Active')
            ->first();

        if ($staff && $staff->verifyPassword($password)) {
            if (! $staff->isSuperAdmin() && $staff->hotel && strtolower((string) $staff->hotel->status) !== 'active') {
                return back()
                    ->withInput($request->only('phonenumber'))
                    ->with('toast', [
                        'icon' => 'error',
                        'title' => 'This property account is currently suspended. Please contact Super Admin.',
                    ]);
            }

            // Upgrade legacy MD5 password to modern Laravel Hash on login
            if (preg_match('/^[a-f0-9]{32}$/i', (string) $staff->password)) {
                $staff->password = Hash::make($password);
                $staff->save();
            }

            Auth::login($staff);
            $request->session()->regenerate();

            $targetRoute = $staff->isSuperAdmin() ? 'super-admin.dashboard' : 'dashboard';

            return redirect()->route($targetRoute)->with('toast', [
                'icon' => 'success',
                'title' => 'Login success, Thank you',
            ]);
        }

        return back()
            ->withInput($request->only('phonenumber'))
            ->with('toast', [
                'icon' => 'error',
                'title' => 'Sorry, either username or password is incorrect. Please check it and try again!',
            ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
