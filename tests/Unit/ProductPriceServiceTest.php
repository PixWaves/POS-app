<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\ProductPriceService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProductPriceServiceTest extends TestCase
{
    public function test_domestic_and_professional_price_type_lists_are_separate(): void
    {
        $service = new ProductPriceService;

        self::assertSame(
            ['mrp', 'price_55', 'price_50', 'price_40', 'price_30', 'price_25', 'price_20'],
            $service->typesForProduct(new Product(['invoice_group' => 'domestic'])),
        );
        self::assertSame(
            ['dealer_price', 'reseller_price', 'price_15', 'price_20', 'price_25', 'price_30'],
            $service->typesForProduct(new Product(['invoice_group' => 'professional'])),
        );
    }

    public function test_domestic_percentage_price_type_uses_mrp_as_the_gross_unit_price(): void
    {
        $service = new ProductPriceService;
        $product = new Product([
            'invoice_group' => 'domestic',
            'mrp' => 1000,
            'price_20' => 820,
        ]);

        self::assertSame(1000.0, $service->priceForProduct($product, 'price_20'));
    }

    public function test_domestic_percentage_price_type_automatically_calculates_discount_from_mrp(): void
    {
        $service = new ProductPriceService;
        $product = new Product([
            'invoice_group' => 'domestic',
            'mrp' => 1000,
            'price_30' => 0,
        ]);

        $item = $service->applyMrpBasedPricing([
            'price_type' => 'price_30',
            'qty' => 2,
            'unit_price' => 0,
            'discount_percent' => 0,
            'discount_amount' => 0,
        ], $product, null, 'line');

        self::assertSame(1000.0, $item['unit_price']);
        self::assertSame(30.0, $item['discount_percent']);
        self::assertSame(600.0, $item['discount_amount']);
    }

    public function test_manual_unit_price_is_preserved_but_professional_discounts_are_removed(): void
    {
        $service = new ProductPriceService;
        $product = new Product([
            'invoice_group' => 'professional',
            'dealer_price' => 31746,
        ]);

        $item = $service->applyMrpBasedPricing([
            'price_type' => 'dealer_price',
            'unit_price' => 32000,
            'discount_percent' => 10,
            'discount_amount' => 100,
        ], $product);

        self::assertSame(32000.0, $item['unit_price']);
        self::assertSame(0, $item['discount_percent']);
        self::assertSame(0, $item['discount_amount']);
    }

    public function test_professional_percentage_named_price_is_used_as_unit_price_without_discount(): void
    {
        $service = new ProductPriceService;
        $product = new Product([
            'invoice_group' => 'professional',
            'mrp' => 1000,
            'price_20' => 825,
        ]);

        $item = $service->applyMrpBasedPricing([
            'price_type' => 'price_20',
            'qty' => 2,
            'discount_percent' => 20,
            'discount_amount' => 400,
        ], $product);

        self::assertSame(825.0, $item['unit_price']);
        self::assertSame(0, $item['discount_percent']);
        self::assertSame(0, $item['discount_amount']);
    }

    public function test_cross_group_price_type_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        (new ProductPriceService)->assertPriceTypeAllowed(
            new Product(['invoice_group' => 'professional']),
            'mrp',
        );
    }
}
