<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    public const PROPERTY_TYPES = [
        'Hotel',
        'Lodge',
        'Guest House',
    ];

    protected $table = 'hotel';
    protected $primaryKey = 'hotelID';
    public $timestamps = false;

    protected $fillable = [
        'hotelRegNo',
        'name',
        'property_type',
        'address',
        'phone',
        'email',
        'website',
        'stars',
        'checkintime',
        'checkouttime',
        'OperationHours',
        'status',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'hotelID', 'hotelID');
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class, 'hotelID', 'hotelID');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'hotelID', 'hotelID');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'hotelID', 'hotelID');
    }
}
