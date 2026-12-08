<?php

namespace App\Services;

use InvalidArgumentException;

class DocumentCalculationService
{
    public const DISCOUNT_PER_LINE = 'line';

    public const DISCOUNT_PER_UNIT = 'unit';

    public function validateCashDiscount(?string $customerType, float $cashDiscount, float $maximum): float
    {
        $cashDiscount = round(max(0, $cashDiscount), 2);
        $allowed = in_array(strtolower(trim((string) $customerType)), ['dealer', 'reseller'], true);

        if (! $allowed && $cashDiscount > 0) {
            throw new InvalidArgumentException('Cash discount is available only for Dealer and Reseller customers.');
        }

        if ($cashDiscount > round(max(0, $maximum), 2)) {
            throw new InvalidArgumentException('Cash discount cannot exceed the invoice amount.');
        }

        return $allowed ? $cashDiscount : 0.0;
    }

    /**
     * Allocate a document-level cash discount across taxable product lines.
     * The allocation is proportional and the final line absorbs rounding.
     */
    public function allocateCashDiscount(
        array $items,
        float $cashDiscount,
        string $discountScope = self::DISCOUNT_PER_UNIT,
    ): array {
        $cashDiscount = max(0, round($cashDiscount, 2));
        if ($cashDiscount <= 0 || $items === []) {
            return $items;
        }

        $bases = [];
        foreach ($items as $index => $item) {
            $qty = max(0, (float) ($item['qty'] ?? 0));
            $price = max(0, (float) ($item['unit_price'] ?? $item['rate'] ?? 0));
            $gross = round($qty * $price, 2);
            $existingDiscount = max(0, (float) ($item['discount_amount'] ?? 0))
                * ($discountScope === self::DISCOUNT_PER_UNIT ? $qty : 1);
            if ($existingDiscount <= 0 && (float) ($item['discount_percent'] ?? 0) > 0) {
                $existingDiscount = round($gross * min(99, (float) $item['discount_percent']) / 100, 2);
            }
            $bases[$index] = max(0, round($gross - min($gross, $existingDiscount), 2));
        }

        $totalBase = round(array_sum($bases), 2);
        if ($totalBase <= 0) {
            return $items;
        }

        $cashDiscount = min($cashDiscount, $totalBase);
        $remaining = $cashDiscount;
        $eligible = array_keys(array_filter($bases, fn (float $base): bool => $base > 0));

        foreach ($eligible as $position => $index) {
            $item = $items[$index];
            $qty = max(0, (float) ($item['qty'] ?? 0));
            $price = max(0, (float) ($item['unit_price'] ?? $item['rate'] ?? 0));
            $gross = round($qty * $price, 2);
            $existingDiscount = max(0, (float) ($item['discount_amount'] ?? 0))
                * ($discountScope === self::DISCOUNT_PER_UNIT ? $qty : 1);
            if ($existingDiscount <= 0 && (float) ($item['discount_percent'] ?? 0) > 0) {
                $existingDiscount = round($gross * min(99, (float) $item['discount_percent']) / 100, 2);
            }

            $share = $position === array_key_last($eligible)
                ? $remaining
                : min($remaining, round($cashDiscount * ($bases[$index] / $totalBase), 2));

            $combinedDiscount = round(min($gross, $existingDiscount + $share), 2);
            $items[$index]['discount_amount'] = $discountScope === self::DISCOUNT_PER_UNIT
                ? ($qty > 0 ? round($combinedDiscount / $qty, 2) : 0)
                : $combinedDiscount;
            $items[$index]['discount_percent'] = 0;
            $items[$index]['taxable_value'] = 0;
            $items[$index]['final_total'] = 0;
            $remaining = round(max(0, $remaining - $share), 2);
        }

        return $items;
    }

    public function calculateLine(array $item, string $discountScope): array
    {
        if (! in_array($discountScope, [self::DISCOUNT_PER_LINE, self::DISCOUNT_PER_UNIT], true)) {
            throw new InvalidArgumentException('Unsupported discount amount scope.');
        }

        $qty = max(0, (float) ($item['qty'] ?? 0));
        $unitPrice = max(0, (float) ($item['unit_price'] ?? $item['rate'] ?? 0));
        $amount = round($qty * $unitPrice, 2);
        $taxPercent = max(0, min(100, (float) ($item['tax_percent'] ?? 0)));
        $discountPercent = max(0, min(99, (float) ($item['discount_percent'] ?? 0)));
        $submittedDiscount = max(0, (float) ($item['discount_amount'] ?? 0));

        if ($discountScope === self::DISCOUNT_PER_UNIT) {
            $perUnitDiscount = $submittedDiscount;
            if ($perUnitDiscount <= 0 && $discountPercent > 0) {
                $perUnitDiscount = round(($unitPrice * $discountPercent) / 100, 2);
            }

            $perUnitDiscount = min($perUnitDiscount, $unitPrice);
            $lineDiscount = round($perUnitDiscount * $qty, 2);
        } else {
            $lineDiscount = $submittedDiscount;
            if ($lineDiscount <= 0 && $discountPercent > 0) {
                $lineDiscount = round(($amount * $discountPercent) / 100, 2);
            }

            $lineDiscount = min($lineDiscount, $amount);
        }

        // Domestic prices include tax, while Professional prices exclude tax.
        // Submitted taxable/final fields are display values and are never trusted.
        $netAmount = round(max(0, $amount - $lineDiscount), 2);
        $productType = strtolower(trim((string) ($item['product_type'] ?? $item['invoice_group'] ?? 'professional')));

        if ($productType === 'domestic') {
            $taxableValue = $taxPercent > 0
                ? round(($netAmount * 100) / (100 + $taxPercent), 2)
                : $netAmount;
            $taxAmount = round(max(0, $netAmount - $taxableValue), 2);
            $lineTotal = $netAmount;
        } else {
            $taxableValue = $netAmount;
            $taxAmount = round(($taxableValue * $taxPercent) / 100, 2);
            $lineTotal = round($taxableValue + $taxAmount, 2);
        }

        $perUnitDiscount = $qty > 0 ? round($lineDiscount / $qty, 2) : 0.0;
        $discountPercent = $unitPrice > 0
            ? round(($perUnitDiscount / $unitPrice) * 100, 2)
            : 0.0;
        return [
            'qty' => $qty,
            'unit_price' => round($unitPrice, 2),
            'amount' => $amount,
            'discount_percent' => $discountPercent,
            'line_discount' => round($lineDiscount, 2),
            'per_unit_discount' => $perUnitDiscount,
            'taxable_value' => $taxableValue,
            'tax_percent' => round($taxPercent, 2),
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
        ];
    }

    /**
     * Apply a document-level cash discount as a payable-only adjustment.
     *
     * @return array{0: float, 1: float, 2: float, 3: float, 4: float} discount, tax, taxable, raw total, round-off
     */
    public function applyCashDiscountToTotals(
        float $discountTotal,
        float $taxTotal,
        float $taxableTotal,
        float $grandTotal,
        float $roundOff,
        float $cashDiscount,
    ): array {
        $rawItemsTotal = round($grandTotal - $roundOff, 2);
        $cashDiscount = max(0, round($cashDiscount, 2));

        if ($cashDiscount <= 0 || $rawItemsTotal <= 0) {
            return [$discountTotal, $taxTotal, $taxableTotal, $rawItemsTotal, 0.0];
        }

        // Cash discount is an invoice-level payable adjustment. It must not
        // rewrite item discounts, taxable values, or tax snapshots.
        $cashDiscount = min($cashDiscount, $rawItemsTotal);

        return [
            round($discountTotal, 2),
            round($taxTotal, 2),
            round($taxableTotal, 2),
            round($rawItemsTotal - $cashDiscount, 2),
            0.0,
        ];
    }

    public function applyCourierCharge(float $grandTotal, float $roundOff, float $courierCharge): array
    {
        $rawItemsTotal = round($grandTotal - $roundOff, 2);
        $rawTotal = round($rawItemsTotal + max(0, $courierCharge), 2);
        $adjustedRoundOff = round(round($rawTotal) - $rawTotal, 2);
        $adjustedGrandTotal = round($rawTotal + $adjustedRoundOff, 2);

        return [$adjustedGrandTotal, $adjustedRoundOff];
    }

    public function applyAdditionalCharges(
        float $grandTotal,
        float $roundOff,
        array $charges,
        float $taxPercent = 0,
    ): array {
        $rawItemsTotal = round($grandTotal - $roundOff, 2);
        $chargesTotal = round(array_sum(array_map(
            fn ($charge): float => max(0, (float) $charge),
            $charges,
        )), 2);
        $taxPercent = max(0, min(100, $taxPercent));
        $chargesTax = round(($chargesTotal * $taxPercent) / 100, 2);
        $rawTotal = round($rawItemsTotal + $chargesTotal + $chargesTax, 2);
        $adjustedRoundOff = round(round($rawTotal) - $rawTotal, 2);
        $adjustedGrandTotal = round($rawTotal + $adjustedRoundOff, 2);

        return [$adjustedGrandTotal, $adjustedRoundOff, $chargesTax];
    }
}
