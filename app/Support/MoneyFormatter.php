<?php

namespace App\Support;

final class MoneyFormatter
{
    public static function egp(int|float|string|null $amount): string
    {
        if ($amount === null || ! is_numeric($amount)) {
            return '—';
        }

        return number_format((float) $amount, 2, '.', ',').' ج.م';
    }
}
