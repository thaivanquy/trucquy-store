<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerDebtItem extends Model
{
    use HasFactory;

    protected $table = 'customer_debt_items';

    protected $fillable = [
        'customer_debt_id',
        'product_id',
        'unit_id',
        'product_code',
        'product_name',
        'unit_name',
        'quantity',
        'unit_price',
        'total_price',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'total_price' => 'float',
    ];

    protected $appends = [
        'total_price_formatted',
    ];

    public function getTotalPriceFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->total_price);
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(CustomerDebt::class, 'customer_debt_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
