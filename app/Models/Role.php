<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'role';
    protected $primaryKey = 'roleID';
    public $timestamps = false;

    protected $fillable = ['rolename'];

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'roleID', 'roleID');
    }
}
