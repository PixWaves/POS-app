<?php

namespace App\Support;

final class MoneyFormat
{
    public static function display(mixed $value): string
    {
        $formatted = number_format(round((float) $value, 2), 2, '.', ',');

        return str_ends_with($formatted, '.00') ? substr($formatted, 0, -3) : $formatted;
    }
}
