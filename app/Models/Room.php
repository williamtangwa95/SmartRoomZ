<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use BelongsToTenant;

    protected $table = 'room';
    protected $primaryKey = 'roomID';
    public $timestamps = false;

    protected $fillable = [
        'roomnumber',
        'status',
        'hotelID',
        'roomtypeID',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotelID', 'hotelID');
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class, 'roomtypeID', 'roomtypeID');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'roomID', 'roomID');
    }
}
