<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierDebtPayment extends Model
{
    use HasFactory;

    protected $table = 'supplier_debt_payments';

    protected $fillable = [
        'supplier_id',
        'purchase_id',
        'staff_id',
        'staff_name',
        'amount',
        'payment_method',
        'payment_date',
        'note',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'purchase_id' => 'integer',
        'staff_id' => 'integer',
        'amount' => 'float',
        'payment_date' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }
}
