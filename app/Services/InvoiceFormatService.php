<?php

namespace App\Services;

use App\Models\Product;
use RuntimeException;

class InvoiceFormatService
{
    public const DOMESTIC = 'domestic';

    public const PROFESSIONAL = 'professional';

    public function resolveForItems(array $items, int $businessId, int $branchId): string
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return self::PROFESSIONAL;
        }

        $products = Product::query()
            ->with('category:id,name')
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->whereIn('id', $productIds)
            ->get();

        if ($products->count() !== $productIds->count()) {
            throw new RuntimeException('One or more selected products are unavailable for this branch.');
        }

        $groups = $products
            ->map(fn (Product $product) => $this->groupForProduct($product))
            ->unique()
            ->values();

        if ($groups->count() > 1) {
            throw new RuntimeException('Domestic and Professional products must be billed on separate invoices.');
        }

        return (string) ($groups->first() ?: self::PROFESSIONAL);
    }

    public function groupForProduct(Product $product): string
    {
        $saved = strtolower(trim((string) $product->invoice_group));
        if (in_array($saved, [self::DOMESTIC, self::PROFESSIONAL], true)) {
            return $saved;
        }

        // Product type is an explicit master-data value. Never infer it from
        // a product or category name.
        return self::PROFESSIONAL;
    }
}
