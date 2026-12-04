<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Advance extends Model
{
    protected $table = 'advance';
    protected $primaryKey = 'advID';
    public $timestamps = false;

    protected $fillable = [
        'adv_Amount',
        'Adv_Remain',
        'Adv_Date',
        'Adv_PayMethod',
        'Adv_Remarks',
        'Adv_Status',
        'paymentID',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'paymentID', 'paymentID');
    }
}
