<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'purchases';

    protected $fillable = [
        'code',
        'supplier_id',
        'supplier_name',
        'supplier_phone',
        'staff_id',
        'staff_name',
        'status',
        'total_items',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'vat_percent',
        'vat_amount',
        'other_fee',
        'total_amount',
        'paid_amount',
        'debt_amount',
        'payment_method',
        'payment_status',
        'purchased_at',
        'note',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'staff_id' => 'integer',
        'total_items' => 'integer',
        'subtotal' => 'float',
        'discount_value' => 'float',
        'discount_amount' => 'float',
        'vat_percent' => 'float',
        'vat_amount' => 'float',
        'other_fee' => 'float',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'debt_amount' => 'float',
        'purchased_at' => 'datetime',
    ];

    protected $appends = [
        'total_items_formatted',
        'subtotal_formatted',
        'discount_amount_formatted',
        'other_fee_formatted',
        'total_amount_formatted',
        'paid_amount_formatted',
        'debt_amount_formatted',
        'purchased_at_formatted',
        'created_at_formatted',
    ];

    public function getTotalItemsFormattedAttribute(): string
    {
        return FormatHelper::formatNumber($this->total_items);
    }

    public function getSubtotalFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->subtotal);
    }

    public function getDiscountAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->discount_amount);
    }

    public function getOtherFeeFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->other_fee);
    }

    public function getTotalAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->total_amount);
    }

    public function getPaidAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->paid_amount);
    }

    public function getDebtAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->debt_amount);
    }

    public function getPurchasedAtFormattedAttribute(): string
    {
        return FormatHelper::formatDateTime($this->purchased_at ?? $this->created_at);
    }

    public function getCreatedAtFormattedAttribute(): string
    {
        return FormatHelper::formatDateTime($this->created_at);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierDebtPayment::class, 'purchase_id');
    }

    public static function generateCode(?\Carbon\CarbonInterface $dateTime = null): string
    {
        $dt = $dateTime ?? now();
        $base = 'PN-' . $dt->format('ymdHis');
        $code = $base;
        $suffix = 1;

        while (static::withTrashed()->where('code', $code)->exists()) {
            $code = $base . '-' . str_pad((string) $suffix, 2, '0', STR_PAD_LEFT);
            $suffix++;
        }

        return $code;
    }
}
