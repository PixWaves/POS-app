<?php

namespace App\Services;

use App\Models\Product;
use RuntimeException;

class ProductPriceService
{
    public const TYPES = [
        'mrp' => 'MRP',
        // Retained for existing saved documents only. New invoice rows use the
        // product-group lists below.
        'listing_price' => 'Listing Price',
        'dealer_price' => 'Dealer Price',
        'reseller_price' => 'Reseller Price',
        'price_15' => '15%',
        'price_20' => '20%',
        'price_25' => '25%',
        'price_30' => '30%',
        'price_40' => '40%',
        'price_50' => '50%',
        'price_55' => '55%',
    ];

    public const DOMESTIC_TYPES = [
        'mrp',
        'price_55',
        'price_50',
        'price_40',
        'price_30',
        'price_25',
        'price_20',
    ];

    public const PROFESSIONAL_TYPES = [
        'dealer_price',
        'reseller_price',
        'price_15',
        'price_20',
        'price_25',
        'price_30',
    ];

    public const ALLOTTED_TYPES = [
        'dealer_price',
        'reseller_price',
        'price_15',
        'price_20',
        'price_25',
        'price_30',
        'price_40',
        'price_50',
        'price_55',
    ];

    public function applyAuthoritativePrice(
        array $item,
        int $businessId,
        ?int $branchId = null,
        bool $requireProduct = true,
        bool $overwriteSubmittedPrice = false,
        ?Product $resolvedProduct = null,
    ): array {
        $priceType = array_key_exists((string) ($item['price_type'] ?? ''), self::TYPES)
            ? (string) $item['price_type']
            : 'listing_price';
        $productId = (int) ($item['product_id'] ?? 0);

        if ($productId <= 0) {
            if ($requireProduct) {
                throw new RuntimeException('A valid product is required for every invoice item.');
            }

            $item['price_type'] = $priceType;

            return $item;
        }

        $product = $resolvedProduct;
        if (! $product || (int) $product->id !== $productId) {
            $product = Product::query()
                ->with('unit:id,name')
                ->where('business_id', $businessId)
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->where('id', $productId)
                ->first();
        }

        if (! $product) {
            throw new RuntimeException('The selected product is unavailable for this business and branch.');
        }

        $this->assertPriceTypeAllowed($product, $priceType);

        $price = $this->priceForProduct($product, $priceType);

        $item['price_type'] = $priceType;
        if ($overwriteSubmittedPrice || ! array_key_exists('unit_price', $item) || $item['unit_price'] === '') {
            $item['unit_price'] = $price;
        } else {
            $item['unit_price'] = round(max(0, (float) $item['unit_price']), 2);
        }
        $item['item_name'] = ($item['item_name'] ?? null) ?: $product->name;
        $item['description'] = ($item['description'] ?? null) ?: $product->description;
        $item['model_number'] = ($item['model_number'] ?? null) ?: $product->model_no;
        $item['hsn_code'] = ($item['hsn_code'] ?? null) ?: $product->hsn_sac_code;
        $item['unit_name'] = ($item['unit_name'] ?? null) ?: ($product->unit?->name ?? 'PCS');

        return $item;
    }

    public function defaultPriceType(?string $partyType, ?string $customerAllottedPriceType = null): string
    {
        return match (strtolower(trim((string) $partyType))) {
            'dealer' => 'dealer_price',
            'reseller' => 'reseller_price',
            default => $this->normalizedPriceType($customerAllottedPriceType, 'mrp'),
        };
    }

    public function isTradeParty(?string $partyType): bool
    {
        return in_array(strtolower(trim((string) $partyType)), ['dealer', 'reseller'], true);
    }

    public function isAllottedPriceType(?string $priceType): bool
    {
        return in_array((string) $priceType, self::ALLOTTED_TYPES, true);
    }

    /** @return array<string, mixed> */
    public function applyMrpBasedPricing(
        array $item,
        Product $product,
        ?string $partyType = null,
        string $discountScope = 'unit',
        bool $forceAllottedDiscount = false,
    ): array {
        $priceType = $this->normalizedPriceType($item['price_type'] ?? null, $this->defaultPriceType($partyType));
        $this->assertPriceTypeAllowed($product, $priceType);
        $item['price_type'] = $priceType;

        $productGroup = $this->productGroup($product);
        $domesticDiscountPercent = $productGroup === InvoiceFormatService::DOMESTIC
            ? $this->domesticDiscountPercent($priceType)
            : null;

        if ($domesticDiscountPercent !== null) {
            $qty = max(0, (float) ($item['qty'] ?? 0));
            $unitPrice = $this->priceForProduct($product, 'mrp');
            $perUnitDiscount = round($unitPrice * $domesticDiscountPercent / 100, 2);

            $item['unit_price'] = $unitPrice;
            $item['discount_percent'] = $domesticDiscountPercent;
            $item['discount_amount'] = $discountScope === DocumentCalculationService::DISCOUNT_PER_LINE
                ? round($perUnitDiscount * $qty, 2)
                : $perUnitDiscount;
        } elseif ($forceAllottedDiscount || ! array_key_exists('unit_price', $item) || $item['unit_price'] === '' || $item['unit_price'] === null) {
            $item['unit_price'] = $this->priceForProduct($product, $priceType);
        } else {
            $item['unit_price'] = round(max(0, (float) $item['unit_price']), 2);
        }

        if ($productGroup === InvoiceFormatService::PROFESSIONAL) {
            $item['discount_percent'] = 0;
            $item['discount_amount'] = 0;
        }

        return $item;
    }

    public function normalizedPriceType(?string $priceType, string $fallback = 'mrp'): string
    {
        $priceType = (string) $priceType;

        return array_key_exists($priceType, self::TYPES) ? $priceType : $fallback;
    }

    public function priceForProduct(Product $product, string $priceType): float
    {
        if ($this->productGroup($product) === InvoiceFormatService::DOMESTIC
            && $this->domesticDiscountPercent($priceType) !== null) {
            return round(max(0, $this->firstPositivePrice($product->mrp, $product->listing_price, $product->sales_price)), 2);
        }

        $price = match ($priceType) {
            'mrp' => $this->firstPositivePrice($product->mrp, $product->listing_price, $product->sales_price),
            'dealer_price' => (float) ($product->dealer_price ?? 0),
            'reseller_price' => (float) ($product->reseller_price ?? 0),
            'price_15' => (float) ($product->price_15 ?? 0),
            'price_20' => (float) ($product->price_20 ?? 0),
            'price_25' => (float) ($product->price_25 ?? 0),
            'price_30' => (float) ($product->price_30 ?? 0),
            'price_40' => (float) ($product->price_40 ?? 0),
            'price_50' => (float) ($product->price_50 ?? 0),
            'price_55' => (float) ($product->price_55 ?? 0),
            default => $this->firstPositivePrice($product->listing_price, $product->sales_price, $product->mrp),
        };

        return round(max(0, $price), 2);
    }

    public function domesticDiscountPercent(string $priceType): ?float
    {
        if (! preg_match('/^price_(\d{1,2})$/', $priceType, $matches)) {
            return null;
        }

        $percent = (float) $matches[1];

        return $percent > 0 && $percent < 100 ? $percent : null;
    }

    /** @return list<string> */
    public function typesForProduct(Product $product): array
    {
        return $this->productGroup($product) === InvoiceFormatService::DOMESTIC
            ? self::DOMESTIC_TYPES
            : self::PROFESSIONAL_TYPES;
    }

    public function assertPriceTypeAllowed(Product $product, string $priceType): void
    {
        if (! in_array($priceType, $this->typesForProduct($product), true)) {
            $group = ucfirst($this->productGroup($product));
            throw new RuntimeException("The selected price type is not valid for this {$group} product.");
        }
    }

    public function productGroup(Product $product): string
    {
        $group = strtolower(trim((string) $product->invoice_group));

        return in_array($group, [InvoiceFormatService::DOMESTIC, InvoiceFormatService::PROFESSIONAL], true)
            ? $group
            : InvoiceFormatService::PROFESSIONAL;
    }

    private function firstPositivePrice(mixed ...$prices): float
    {
        foreach ($prices as $price) {
            $value = (float) $price;
            if ($value > 0) {
                return $value;
            }
        }

        return 0.0;
    }
}
