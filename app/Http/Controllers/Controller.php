<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    protected function currentHotel(): ?Hotel
    {
        /** @var Staff|null $user */
        $user = Auth::user();
        if ($user && $user->hotelID !== null) {
            return Hotel::query()->find($user->hotelID);
        }

        return Hotel::query()->first();
    }
}
