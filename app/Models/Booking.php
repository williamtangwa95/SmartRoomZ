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
        'release_reason',
        'released_by',
        'released_at',
        'refund_amount',
        'refund_method',
        'reschedule_reason',
        'rescheduled_by',
        'rescheduled_at',
        'swapped_from_room_id',
        'swap_reason',
        'swapped_by',
        'swapped_at',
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

    public function releasedByStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'released_by', 'staffID');
    }

    public function rescheduledByStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'rescheduled_by', 'staffID');
    }

    public function swappedByStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'swapped_by', 'staffID');
    }

    public function swappedFromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'swapped_from_room_id', 'roomID');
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

        return (float) $roomType->pricepernight;
    }
}
