<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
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

    protected $appends = [
        'amount_formatted',
        'payment_date_formatted',
    ];

    public function getAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->amount);
    }

    public function getPaymentDateFormattedAttribute(): string
    {
        return FormatHelper::formatDateTime($this->payment_date ?? $this->created_at);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }
}
