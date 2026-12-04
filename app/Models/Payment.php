<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToTenant;

    protected $table = 'payment';
    protected $primaryKey = 'paymentID';
    public $timestamps = false;

    protected $fillable = [
        'amount',
        'paymentDate',
        'paymentMethod',
        'paymentstatus',
        'bookingID',
        'staffID',
        'hotelID',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'bookingID', 'bookingID');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staffID', 'staffID');
    }

    public function advances(): HasMany
    {
        return $this->hasMany(Advance::class, 'paymentID', 'paymentID');
    }
}
