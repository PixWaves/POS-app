<?php

namespace App\Support;

use NumberFormatter;

class AmountInWords
{
    public static function convert(float $amount, string $currency = 'Rupees'): string
    {
        $amount = round($amount, 2);
        $isNegative = $amount < 0;
        $amount = abs($amount);
        $integer = (int) floor($amount);
        $decimal = (int) round(($amount - $integer) * 100);

        $words = ucfirst(self::spellNumber($integer)) . ' ' . $currency;

        if ($decimal > 0) {
            $words .= ' and ' . self::spellNumber($decimal) . ' Paise';
        }

        if ($isNegative) {
            $words = 'Minus ' . $words;
        }

        return $words . ' Only';
    }

    protected static function spellNumber(int $number): string
    {
        if (class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter('en_IN', NumberFormatter::SPELLOUT);
            $formatted = $formatter->format($number);

            if ($formatted !== false) {
                return (string) $formatted;
            }
        }

        return self::spellNumberFallback($number);
    }

    protected static function spellNumberFallback(int $number): string
    {
        $units = [
            0 => 'zero',
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            7 => 'seven',
            8 => 'eight',
            9 => 'nine',
            10 => 'ten',
            11 => 'eleven',
            12 => 'twelve',
            13 => 'thirteen',
            14 => 'fourteen',
            15 => 'fifteen',
            16 => 'sixteen',
            17 => 'seventeen',
            18 => 'eighteen',
            19 => 'nineteen',
        ];

        $tens = [
            20 => 'twenty',
            30 => 'thirty',
            40 => 'forty',
            50 => 'fifty',
            60 => 'sixty',
            70 => 'seventy',
            80 => 'eighty',
            90 => 'ninety',
        ];

        if ($number < 20) {
            return $units[$number];
        }

        if ($number < 100) {
            $tenValue = intdiv($number, 10) * 10;
            $remainder = $number % 10;

            return $remainder === 0
                ? $tens[$tenValue]
                : $tens[$tenValue] . ' ' . $units[$remainder];
        }

        if ($number < 1000) {
            $remainder = $number % 100;
            $words = self::spellNumberFallback(intdiv($number, 100)) . ' hundred';

            return $remainder === 0
                ? $words
                : $words . ' and ' . self::spellNumberFallback($remainder);
        }

        if ($number < 100000) {
            return self::joinLargeNumber($number, 1000, 'thousand');
        }

        if ($number < 10000000) {
            return self::joinLargeNumber($number, 100000, 'lakh');
        }

        if ($number < 1000000000) {
            return self::joinLargeNumber($number, 10000000, 'crore');
        }

        return (string) $number;
    }

    protected static function joinLargeNumber(int $number, int $divisor, string $label): string
    {
        $major = intdiv($number, $divisor);
        $remainder = $number % $divisor;
        $words = self::spellNumberFallback($major) . ' ' . $label;

        if ($remainder === 0) {
            return $words;
        }

        $separator = $remainder < 100 ? ' and ' : ' ';

        return $words . $separator . self::spellNumberFallback($remainder);
    }
}
