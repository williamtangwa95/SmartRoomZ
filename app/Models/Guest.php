<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    use BelongsToTenant;

    protected $table = 'guest';
    protected $primaryKey = 'guestID';
    public $timestamps = false;

    protected $fillable = [
        'firstname',
        'lastname',
        'dateofbirth',
        'title',
        'country',
        'address',
        'phone',
        'email',
        'guestDate',
        'adult_count',
        'children_count',
        'gender',
        'tribe',
        'occupation',
        'travel_from',
        'travel_to',
        'hotelID',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'guestID', 'guestID');
    }

    public function isTanzanian(): bool
    {
        return $this->country === 'Tanzania, United Republic of';
    }

    public function getCurrencyAttribute(): string
    {
        return $this->isTanzanian() ? 'TZS.' : 'USD.';
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->title} {$this->firstname} {$this->lastname}");
    }
}
