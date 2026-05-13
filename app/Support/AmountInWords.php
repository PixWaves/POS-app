<?php

namespace App\Support;

use NumberFormatter;

class AmountInWords
{
    public static function convert(float $amount, string $currency = 'Rupees'): string
    {
        $formatter = new NumberFormatter('en_IN', NumberFormatter::SPELLOUT);

        $amount = round($amount, 2);
        $integer = (int) floor($amount);
        $decimal = (int) round(($amount - $integer) * 100);

        $words = ucfirst($formatter->format($integer)) . ' ' . $currency;

        if ($decimal > 0) {
            $words .= ' and ' . $formatter->format($decimal) . ' Paise';
        }

        return $words . ' Only';
    }
}
