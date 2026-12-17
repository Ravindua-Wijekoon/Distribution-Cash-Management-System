<?php

namespace App\Support;

class Money
{
    /** Format a decimal value as the configured currency (e.g. "Rs. 25,278.79"). */
    public static function format(int|float|string|null $amount): string
    {
        $symbol = config('kms.currency.symbol', 'Rs.');
        $decimals = (int) config('kms.currency.decimals', 2);

        return $symbol.' '.number_format((float) ($amount ?? 0), $decimals);
    }

    /** Round to the configured decimal places, killing float artefacts. */
    public static function round(int|float|string|null $amount): float
    {
        return round((float) ($amount ?? 0), (int) config('kms.currency.decimals', 2));
    }
}
