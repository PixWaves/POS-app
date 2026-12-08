<?php

namespace App\Support;

class InvoiceTaxSplit
{
    public static function isIntraState(?string $taxLabel): bool
    {
        $label = strtoupper(trim((string) $taxLabel));

        return $label === 'GST'
            || $label === 'CGST/SGST'
            || $label === 'CGST-SGST'
            || $label === 'CGST SGST';
    }

    /**
     * @return array{label: string, igst: float, cgst: float, sgst: float, total: float}
     */
    public static function split(float $taxTotal, ?string $taxLabel): array
    {
        $taxTotal = round($taxTotal, 2);

        if (self::isIntraState($taxLabel)) {
            $half = round($taxTotal / 2, 2);

            return [
                'label' => 'CGST/SGST',
                'igst' => 0.0,
                'cgst' => $half,
                'sgst' => round($taxTotal - $half, 2),
                'total' => $taxTotal,
            ];
        }

        return [
            'label' => 'IGST',
            'igst' => $taxTotal,
            'cgst' => 0.0,
            'sgst' => 0.0,
            'total' => $taxTotal,
        ];
    }
}
