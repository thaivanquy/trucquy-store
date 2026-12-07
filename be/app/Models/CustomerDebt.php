<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerDebt extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_debts';

    protected $fillable = [
        'code',
        'customer_id',
        'order_id',
        'purchase_date',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'status',
        'note',
        'created_by',
    ];

    protected $casts = [
        'purchase_date' => 'date:Y-m-d',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'remaining_amount' => 'float',
    ];

    protected $appends = [
        'total_amount_formatted',
        'paid_amount_formatted',
        'remaining_amount_formatted',
        'purchase_date_formatted',
    ];

    public function getTotalAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->total_amount);
    }

    public function getPaidAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->paid_amount);
    }

    public function getRemainingAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->remaining_amount);
    }

    public function getPurchaseDateFormattedAttribute(): string
    {
        return FormatHelper::formatDate($this->purchase_date);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerDebtItem::class, 'customer_debt_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerDebtPayment::class, 'customer_debt_id')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function booted(): void
    {
        static::creating(function (CustomerDebt $debt) {
            if (empty($debt->code)) {
                $debt->code = static::generateDebtCode();
            }
        });
    }

    public static function generateDebtCode(): string
    {
        $lastDebt = static::withTrashed()
            ->where('code', 'like', 'CN-%')
            ->orderByRaw('CAST(SUBSTRING(code, 4) AS UNSIGNED) DESC')
            ->first();

        $nextNumber = $lastDebt ? ((int) substr($lastDebt->code, 3)) + 1 : 1;
        $code = 'CN-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('code', $code)->exists()) {
            $nextNumber++;
            $code = 'CN-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }
}
