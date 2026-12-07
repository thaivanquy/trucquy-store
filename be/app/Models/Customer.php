<?php

namespace App\Models;

use App\Support\Common\FormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'gender',
        'date_of_birth',
        'address',
        'province_id',
        'ward_id',
        'customer_group',
        'points',
        'debt',
        'total_spent',
        'total_orders',
        'note',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'points' => 'integer',
        'debt' => 'float',
        'total_spent' => 'float',
        'total_orders' => 'integer',
        'province_id' => 'integer',
        'ward_id' => 'integer',
        'date_of_birth' => 'date:Y-m-d',
    ];

    protected $appends = [
        'debt_formatted',
        'total_spent_formatted',
        'points_formatted',
        'total_orders_formatted',
    ];

    public function getDebtFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->debt);
    }

    public function getTotalSpentFormattedAttribute(): string
    {
        return FormatHelper::formatPrice($this->total_spent);
    }

    public function getPointsFormattedAttribute(): string
    {
        return FormatHelper::formatNumber($this->points);
    }

    public function getTotalOrdersFormattedAttribute(): string
    {
        return FormatHelper::formatNumber($this->total_orders);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'code');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'ward_id', 'code');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function debts(): HasMany
    {
        return $this->hasMany(CustomerDebt::class, 'customer_id')->latest('purchase_date')->latest('id');
    }

    public function debtPayments(): HasMany
    {
        return $this->hasMany(CustomerDebtPayment::class, 'customer_id')->latest('payment_date')->latest('id');
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            if (empty($customer->code)) {
                $customer->code = static::generateCustomerCode();
            }
        });
    }

    public static function generateCustomerCode(): string
    {
        $lastCustomer = static::withTrashed()
            ->where('code', 'like', 'KH-%')
            ->orderByRaw("CAST(SUBSTRING(code, 4) AS UNSIGNED) DESC")
            ->first();

        if ($lastCustomer) {
            $lastNumber = (int) substr($lastCustomer->code, 3);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        $code = 'KH-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('code', $code)->exists()) {
            $nextNumber++;
            $code = 'KH-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, string $search)
    {
        $search = trim($search);

        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }
}
