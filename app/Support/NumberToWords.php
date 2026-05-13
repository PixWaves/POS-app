<?php

namespace App\Support;

class NumberToWords
{
    protected array $ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen'
    ];

    protected array $tens = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'
    ];
    public function convert(float $amount): string
    {
        $number = (int) round($amount);

        if ($number === 0) {
            return 'Zero';
        }

        return trim($this->convertIndian($number));
    }

    protected function convertIndian(int $number): string
    {
        $result = '';

        $crore = intdiv($number, 10000000);
        $number %= 10000000;

        $lakh = intdiv($number, 100000);
        $number %= 100000;

        $thousand = intdiv($number, 1000);
        $number %= 1000;

        $hundred = intdiv($number, 100);
        $number %= 100;

        if ($crore) {
            $result .= $this->convertBelowHundred($crore) . ' Crore ';
        }

        if ($lakh) {
            $result .= $this->convertBelowHundred($lakh) . ' Lakh ';
        }

        if ($thousand) {
            $result .= $this->convertBelowHundred($thousand) . ' Thousand ';
        }

        if ($hundred) {
            $result .= $this->ones[$hundred] . ' Hundred ';
        }

        if ($number) {
            if ($result !== '') {
                $result .= '';
            }
            $result .= $this->convertBelowHundred($number);
        }

        return trim($result);
    }

    protected function convertBelowHundred(int $number): string
    {
        if ($number < 20) {
            return $this->ones[$number];
        }

        $ten = intdiv($number, 10);
        $one = $number % 10;

        return trim($this->tens[$ten] . ' ' . $this->ones[$one]);
    }
}
