<?php

namespace App\Support;

class DocumentFormInput
{
    public static function resolveLeadTime(mixed $leadTime, mixed $items = null): ?string
    {
        $resolved = trim((string) ($leadTime ?? ''));

        if ($resolved !== '') {
            return $resolved;
        }

        if (! is_array($items)) {
            return null;
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $itemLeadTime = trim((string) ($item['lead_time'] ?? ''));
            if ($itemLeadTime !== '') {
                return $itemLeadTime;
            }
        }

        return null;
    }

    public static function itemLeadTime(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    /**
     * Keep each line's lead time as entered. Empty lines stay empty.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    public static function keepItemLeadTimes(array $items): array
    {
        foreach ($items as &$item) {
            if (! is_array($item)) {
                continue;
            }

            $item['lead_time'] = self::itemLeadTime($item['lead_time'] ?? null);
        }
        unset($item);

        return $items;
    }

    /**
     * @param  iterable<mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function snapshotDocumentItems(iterable $items, bool $discountIsPerUnit = false): array
    {
        $snapshot = [];

        foreach ($items as $item) {
            $qty = max(1, (int) ($item->qty ?? 1));
            $discountAmount = (float) ($item->discount_amount ?? 0);
            if ($discountIsPerUnit) {
                $discountAmount = round($discountAmount * $qty, 2);
            }

            $product = is_object($item) ? ($item->product ?? null) : null;
            $productId = (int) ($item->product_id ?? $product?->id ?? 0);
            $itemName = trim((string) ($item->item_name ?? ''));
            if ($itemName === '' && $product) {
                $itemName = (string) ($product->name ?? '');
            }
            $modelNumber = trim((string) ($item->model_number ?? ''));
            if ($modelNumber === '' && $product) {
                $modelNumber = (string) ($product->model_no ?? '');
            }

            $row = [
                'product_id' => $productId > 0 ? $productId : null,
                'item_name' => $itemName,
                'description' => $item->description,
                'hsn_code' => $item->hsn_code,
                'model_number' => $modelNumber,
                'lead_time' => self::itemLeadTime($item->lead_time),
                'serial_numbers' => $item->serial_numbers,
                'qty' => $qty,
                'unit_name' => $item->unit_name ?: 'PCS',
                'price_type' => $item->price_type ?: 'mrp',
                'unit_price' => (float) ($item->unit_price ?? $item->rate ?? 0),
                'discount_percent' => (float) ($item->discount_percent ?? 0),
                'discount_amount' => $discountAmount,
                'taxable_value' => (float) ($item->taxable_value ?? 0),
                'final_total' => (float) ($item->final_total ?? 0),
                'tax_type' => $item->tax_type,
                'tax_percent' => (float) ($item->tax_percent ?? 0),
                'tax_amount' => (float) ($item->tax_amount ?? 0),
                'amount' => (float) ($item->amount ?? 0),
                'line_total' => (float) ($item->line_total ?? 0),
            ];
            $row['line_total'] = self::lineAmount($row);

            $snapshot[] = $row;
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public static function lineAmount(array $item): float
    {
        $lineTotal = (float) ($item['line_total'] ?? 0);
        if ($lineTotal > 0) {
            return round($lineTotal, 2);
        }

        $taxable = (float) ($item['taxable_value'] ?? 0);
        $taxAmount = (float) ($item['tax_amount'] ?? 0);
        if ($taxAmount <= 0) {
            $taxAmount = $taxable * ((float) ($item['tax_percent'] ?? 0)) / 100;
        }

        return round($taxable + $taxAmount, 2);
    }

    public static function restoreItems(mixed $items, mixed $payload = null, mixed $fallback = []): array
    {
        $normalized = self::normalizeItems($items);

        if ($normalized !== []) {
            return $normalized;
        }

        if (is_string($payload) && trim($payload) !== '') {
            $decoded = json_decode($payload, true);
            $normalized = self::normalizeItems($decoded);

            if ($normalized !== []) {
                return $normalized;
            }
        }

        return self::normalizeItems($fallback);
    }

    public static function hasSelectableItems(mixed $items): bool
    {
        if (! is_array($items)) {
            return false;
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if ((int) ($item['product_id'] ?? 0) > 0) {
                return true;
            }

            if (trim((string) ($item['item_name'] ?? '')) !== '') {
                return true;
            }

            if (trim((string) ($item['model_number'] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $submitted
     * @return array<string, mixed>
     */
    public static function overlaySubmittedDocumentFields(array $snapshot, array $submitted): array
    {
        $preserved = [];

        foreach ($submitted as $key => $value) {
            if ($key === 'items') {
                if (self::hasSelectableItems($value)) {
                    $preserved[$key] = $value;
                }

                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $preserved[$key] = $value;
        }

        return array_replace($snapshot, $preserved);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function normalizeItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, function ($item) {
            if (! is_array($item)) {
                return false;
            }

            return (int) ($item['product_id'] ?? 0) > 0
                || trim((string) ($item['item_name'] ?? '')) !== ''
                || trim((string) ($item['model_number'] ?? '')) !== '';
        }));
    }
}
