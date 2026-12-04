<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    use BelongsToTenant;

    protected $table = 'roomtype';
    protected $primaryKey = 'roomtypeID';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'description',
        'pricepernight',
        'pricepernightForeigner',
        'capacity',
        'hotelID',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'roomtypeID', 'roomtypeID');
    }
}
