<?php

namespace App\Support\Common;

use Carbon\Carbon;
use DateTimeInterface;

class FormatHelper
{
    public static function formatPrice(float|int|string|null $amount): string
    {
        $num = (float) ($amount ?? 0);

        return number_format(round($num), 0, ',', '.') . ' ₫';
    }

    public static function formatNumber(float|int|string|null $value, int $decimals = 2): string
    {
        $num = (float) ($value ?? 0);

        if (abs($num - round($num)) < 0.0001) {
            return number_format(round($num), 0, ',', '.');
        }

        $formatted = number_format($num, $decimals, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    public static function formatDateTime(DateTimeInterface|string|null $value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            $dt = $value instanceof DateTimeInterface
                ? Carbon::instance($value)
                : Carbon::parse($value);

            return $dt->timezone(config('app.timezone', 'Asia/Ho_Chi_Minh'))->format('H:i d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function formatDate(DateTimeInterface|string|null $value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            $dt = $value instanceof DateTimeInterface
                ? Carbon::instance($value)
                : Carbon::parse($value);

            return $dt->timezone(config('app.timezone', 'Asia/Ho_Chi_Minh'))->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
