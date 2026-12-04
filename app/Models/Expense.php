<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToTenant;
    public const CATEGORIES = [
        'Utilities',
        'Maintenance',
        'Cleaning & Supplies',
        'Staff & Wages',
        'Food & Beverages',
        'Transport & Fuel',
        'Marketing & Admin',
        'Other',
    ];

    public const METHODS = [
        'Cash',
        'Bank',
        'Mobile Money',
    ];

    protected $table = 'expenses';

    protected $primaryKey = 'expenseID';

    protected $fillable = [
        'title',
        'category',
        'amount',
        'payment_method',
        'expense_date',
        'reference_no',
        'description',
        'staffID',
        'hotelID',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date:Y-m-d',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staffID', 'staffID');
    }
}
