<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use BelongsToTenant;

    protected $table = 'booking';
    protected $primaryKey = 'bookingID';
    public $timestamps = false;

    protected $fillable = [
        'checkindate',
        'checkoutdate',
        'bookingdays',
        'totalprice',
        'bookingstatus',
        'roomID',
        'guestID',
        'hotelID',
    ];

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guestID', 'guestID');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'roomID', 'roomID');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'bookingID', 'bookingID');
    }

    public function getDateInAttribute(): string
    {
        return $this->checkindate ? substr((string) $this->checkindate, 0, 10) : '';
    }

    public function getDateOutAttribute(): string
    {
        return $this->checkoutdate ? substr((string) $this->checkoutdate, 0, 10) : '';
    }

    public function getRoomRateAttribute(): float
    {
        $roomType = $this->room?->roomType;
        if (! $roomType) {
            return 0;
        }

        return $this->guest && $this->guest->isTanzanian()
            ? (float) $roomType->pricepernight
            : (float) $roomType->pricepernightForeigner;
    }
}
