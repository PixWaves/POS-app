<?php

namespace App\Support;

final class InvoiceItemDisplay
{
    /**
     * Build a consistent gross-MRP presentation without changing the saved payable amount.
     *
     * Invoice items store discount per unit; proforma items store discount per line.
     *
     * @return array{
     *     qty: float,
     *     mrp: float,
     *     unit_price: float,
     *     net_unit_price: float,
     *     discount_percent: float,
     *     discount_per_unit: float,
     *     discount_amount: float,
     *     gross_amount: float
     * }
     */
    public static function pricing(mixed $item, bool $discountIsPerUnit = true): array
    {
        $qty = max(0, (float) data_get($item, 'qty', 0));
        $rate = (float) data_get($item, 'unit_price', data_get($item, 'rate', 0));
        if ($rate <= 0) {
            $rate = (float) data_get($item, 'rate', 0);
        }

        $savedDiscount = max(0, (float) data_get($item, 'discount_amount', 0));
        $savedDiscountPerUnit = $discountIsPerUnit
            ? $savedDiscount
            : ($qty > 0 ? $savedDiscount / $qty : 0);
        $netUnitPrice = round(max(0, $rate - $savedDiscountPerUnit), 2);
        $productType = trim((string) data_get($item, 'product_type', ''));
        if ($productType === '') {
            $productType = (string) data_get($item, 'product.invoice_group', 'professional');
        }
        $productType = strtolower(trim($productType));
        $mrp = (float) data_get($item, 'mrp_snapshot', 0);
        if ($mrp <= 0) {
            $mrp = (float) data_get($item, 'product.mrp', 0);
        }
        if ($mrp <= 0) {
            $mrp = $rate;
        }

        $unitPrice = $rate;
        $discountPerUnit = $savedDiscountPerUnit;

        if ($productType === 'domestic' && $mrp > 0 && $netUnitPrice <= $mrp) {
            $unitPrice = $mrp;
            $discountPerUnit = round($mrp - $netUnitPrice, 2);
        }

        $discountAmount = round($discountPerUnit * $qty, 2);
        $grossAmount = round($unitPrice * $qty, 2);
        $discountPercent = $unitPrice > 0
            ? round(($discountPerUnit / $unitPrice) * 100, 2)
            : 0.0;

        return [
            'qty' => $qty,
            'mrp' => round($mrp, 2),
            'unit_price' => round($unitPrice, 2),
            'net_unit_price' => $netUnitPrice,
            'discount_percent' => $discountPercent,
            'discount_per_unit' => round($discountPerUnit, 2),
            'discount_amount' => $discountAmount,
            'gross_amount' => $grossAmount,
        ];
    }
}
