<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class Staff extends Authenticatable
{
    protected $table = 'staff';
    protected $primaryKey = 'staffID';
    public $timestamps = false;

    protected $fillable = [
        'firstname',
        'lastname',
        'gender',
        'position',
        'salary',
        'dateofbirth',
        'phonenumber',
        'status',
        'email',
        'hiredate',
        'password',
        'profilepicture',
        'roleID',
        'hotelID',
    ];

    protected $hidden = [
        'password',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'roleID', 'roleID');
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotelID', 'hotelID');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'staffID', 'staffID');
    }

    public function cashReceives(): HasMany
    {
        return $this->hasMany(CashReceive::class, 'staff_ID', 'staffID');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->firstname.' '.$this->lastname);
    }

    public function getAvatarUrlAttribute(): string
    {
        $pic = $this->profilepicture;
        if (empty($pic) || strtoupper($pic) === 'NULL' || ! file_exists(public_path('images/profile/'.$pic))) {
            return asset('images/profile/avatar.png');
        }

        return asset('images/profile/'.$pic);
    }

    public function isSuperAdmin(): bool
    {
        return (int) $this->roleID === 5;
    }

    public function isOwner(): bool
    {
        return (int) $this->roleID === 1;
    }

    public function canAccessManagement(): bool
    {
        return in_array((int) $this->roleID, [1, 2], true);
    }

    public function canAccessReports(): bool
    {
        return in_array((int) $this->roleID, [1, 2], true);
    }

    /**
     * Verify password against either modern Laravel Hash or legacy MD5 hash.
     */
    public function verifyPassword(string $plain): bool
    {
        if (empty($this->password)) {
            return false;
        }

        // Legacy 32-char hex MD5 hash compatibility
        if (preg_match('/^[a-f0-9]{32}$/i', $this->password)) {
            return hash_equals(strtolower($this->password), md5($plain));
        }

        return Hash::check($plain, $this->password);
    }
}
