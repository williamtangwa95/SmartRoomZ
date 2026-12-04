<?php

namespace App\Models\Concerns;

use App\Models\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (! Auth::hasUser()) {
                return;
            }

            /** @var Staff|null $user */
            $user = Auth::user();
            if ($user && ! $user->isSuperAdmin() && $user->hotelID !== null) {
                $builder->where($builder->getModel()->getTable().'.hotelID', $user->hotelID);
            }
        });

        static::creating(function (Model $model) {
            if (! empty($model->hotelID) || ! Auth::hasUser()) {
                return;
            }

            /** @var Staff|null $user */
            $user = Auth::user();
            if ($user && ! $user->isSuperAdmin() && $user->hotelID !== null) {
                $model->hotelID = $user->hotelID;
            }
        });
    }
}
