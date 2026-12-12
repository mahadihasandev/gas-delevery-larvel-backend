<?php

namespace App\Core\Support;

final class Money
{
    /** Format an amount as Bangladeshi Taka, e.g. ৳1,450. Decimals only when needed. */
    public static function format(float|int|string|null $amount): string
    {
        $value = (float) $amount;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return config('gasdelivery.currency_symbol').number_format($value, $decimals);
    }
}
