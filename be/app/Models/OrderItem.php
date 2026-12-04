<?php

namespace App\Models;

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

