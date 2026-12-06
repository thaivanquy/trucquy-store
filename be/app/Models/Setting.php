<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    public const LOYALTY_AMOUNT_PER_POINT_KEY = 'loyalty_amount_per_point';
    public const DEFAULT_LOYALTY_AMOUNT_PER_POINT = 1000;

    public const STORE_NAME_KEY = 'store_name';
    public const DEFAULT_STORE_NAME = 'TrucQuy Store';
    public const STORE_LOGO_KEY = 'store_logo';

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    /**
     * Retrieve a setting value by key, falling back to $default if missing.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (!Schema::hasTable('settings')) {
            return $default;
        }

        $value = static::where('key', $key)->value('value');

        return $value !== null ? $value : $default;
    }

    /**
     * Create or update a setting by key.
     */
    public static function setValue(string $key, mixed $value, array $attributes = []): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            array_merge($attributes, ['value' => $value !== null ? (string) $value : null])
        );
    }

    /**
     * Return the purchase amount (VND) required to earn 1 loyalty point.
     */
    public static function getLoyaltyAmountPerPoint(): int
    {
        $raw = static::getValue(self::LOYALTY_AMOUNT_PER_POINT_KEY, self::DEFAULT_LOYALTY_AMOUNT_PER_POINT);
        $amount = (int) $raw;

        return $amount > 0 ? $amount : 0;
    }

    /**
     * Return all system settings with defaults.
     */
    public static function getAllSettings(): array
    {
        $loyalty = static::getLoyaltyAmountPerPoint() ?: self::DEFAULT_LOYALTY_AMOUNT_PER_POINT;
        $storeName = (string) static::getValue(self::STORE_NAME_KEY, '');
        $storeLogo = static::getValue(self::STORE_LOGO_KEY, null);

        return [
            self::LOYALTY_AMOUNT_PER_POINT_KEY => $loyalty,
            self::STORE_NAME_KEY => $storeName,
            self::STORE_LOGO_KEY => $storeLogo ?: null,
        ];
    }
}
