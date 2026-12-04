<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashReceive extends Model
{
    use BelongsToTenant;

    protected $table = 'cashreceive';
    protected $primaryKey = 'r_id';
    public $timestamps = false;

    protected $fillable = [
        'amount',
        'staff_ID',
        'received_date',
        'comments',
        'status',
        'hotelID',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_ID', 'staffID');
    }
}
