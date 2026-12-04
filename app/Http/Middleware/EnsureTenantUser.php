<?php

namespace App\Http\Middleware;

use App\Models\Staff;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Staff|null $user */
        $user = Auth::user();

        if ($user && $user->isSuperAdmin()) {
            return redirect()->route('super-admin.dashboard');
        }

        return $next($request);
    }
}
