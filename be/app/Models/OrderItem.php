<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'unit_id',
        'product_code',
        'product_name',
        'unit_name',
        'conversion_rate',
        'quantity',
        'cost_price',
        'unit_price',
        'discount_amount',
        'total_price',
    ];

    protected $casts = [
        'conversion_rate' => 'float',
        'quantity' => 'float',
        'cost_price' => 'float',
        'unit_price' => 'float',
        'discount_amount' => 'float',
        'total_price' => 'float',
    ];

    protected $appends = [
        'quantity_formatted',
        'unit_price_formatted',
        'discount_amount_formatted',
        'total_price_formatted',
    ];

    public function getQuantityFormattedAttribute(): string
    {
        return FormatHelper::formatNumber($this->quantity);
    }

    public function getUnitPriceFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->unit_price);
    }

    public function getDiscountAmountFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->discount_amount);
    }

    public function getTotalPriceFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->total_price);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}

