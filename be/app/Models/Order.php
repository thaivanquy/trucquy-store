<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'orders';

    protected $fillable = [
        'code',
        'order_type',
        'cashier_id',
        'cashier_name',
        'customer_id',
        'customer_name',
        'customer_phone',
        'total_items',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'vat_percent',
        'vat_amount',
        'total_amount',
        'payment_method',
        'note',
    ];

    protected $casts = [
        'total_items' => 'integer',
        'subtotal' => 'float',
        'discount_value' => 'float',
        'discount_amount' => 'float',
        'vat_percent' => 'float',
        'vat_amount' => 'float',
        'total_amount' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
