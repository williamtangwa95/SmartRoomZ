<?php

namespace App\Providers;

use App\Services\LodgeQueryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $service = app(LodgeQueryService::class);
                $view->with('sidebarCounts', $service->getSidebarCounts());
                $view->with('authStaff', Auth::user()->loadMissing('role'));
            }
        });
    }
}
