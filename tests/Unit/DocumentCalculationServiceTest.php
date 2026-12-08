<?php

namespace Tests\Unit;

use App\Services\DocumentCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentCalculationServiceTest extends TestCase
{
    #[DataProvider('taxCases')]
    public function test_it_applies_the_tax_rule_for_each_product_type(
        string $productType,
        float $qty,
        float $price,
        float $taxPercent,
        float $expectedTax,
        float $expectedTaxable,
        float $expectedTotal,
    ): void {
        $result = (new DocumentCalculationService)->calculateLine([
            'qty' => $qty,
            'unit_price' => $price,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'tax_percent' => $taxPercent,
            'product_type' => $productType,
        ], DocumentCalculationService::DISCOUNT_PER_LINE);

        self::assertSame($expectedTax, $result['tax_amount']);
        self::assertSame($expectedTaxable, $result['taxable_value']);
        self::assertSame($expectedTotal, $result['line_total']);
    }

    public static function taxCases(): array
    {
        return [
            'domestic five percent' => ['domestic', 1, 500, 5, 23.81, 476.19, 500.0],
            'domestic twelve percent' => ['domestic', 1, 500, 12, 53.57, 446.43, 500.0],
            'domestic eighteen percent' => ['domestic', 1, 500, 18, 76.27, 423.73, 500.0],
            'domestic quantity change' => ['domestic', 3, 500, 5, 71.43, 1428.57, 1500.0],
            'professional five percent' => ['professional', 1, 500, 5, 25.0, 500.0, 525.0],
            'professional quantity change' => ['professional', 3, 500, 5, 75.0, 1500.0, 1575.0],
            'professional fractional quantity' => ['professional', 0.5, 500, 5, 12.5, 250.0, 262.5],
        ];
    }

    public function test_discount_is_applied_before_the_tax_split(): void
    {
        $result = (new DocumentCalculationService)->calculateLine([
            'qty' => 1,
            'unit_price' => 500,
            'discount_percent' => 10,
            'tax_percent' => 5,
            'product_type' => 'domestic',
        ], DocumentCalculationService::DISCOUNT_PER_LINE);

        self::assertSame(50.0, $result['line_discount']);
        self::assertSame(21.43, $result['tax_amount']);
        self::assertSame(428.57, $result['taxable_value']);
        self::assertSame(450.0, $result['line_total']);
    }

    public function test_domestic_fixed_discount_uses_reverse_tax_extraction(): void
    {
        $result = (new DocumentCalculationService)->calculateLine([
            'qty' => 2,
            'unit_price' => 500,
            'discount_amount' => 100,
            'tax_percent' => 5,
            'product_type' => 'domestic',
        ], DocumentCalculationService::DISCOUNT_PER_LINE);

        self::assertSame(100.0, $result['line_discount']);
        self::assertSame(857.14, $result['taxable_value']);
        self::assertSame(42.86, $result['tax_amount']);
        self::assertSame(900.0, $result['line_total']);
    }

    public function test_professional_tax_is_added_to_the_unit_price(): void
    {
        $result = (new DocumentCalculationService)->calculateLine([
            'qty' => 1,
            'unit_price' => 31746,
            'tax_percent' => 18,
            'product_type' => 'professional',
        ], DocumentCalculationService::DISCOUNT_PER_LINE);

        self::assertSame(31746.0, $result['taxable_value']);
        self::assertSame(5714.28, $result['tax_amount']);
        self::assertSame(37460.28, $result['line_total']);
    }

    public function test_cash_discount_only_changes_the_invoice_payable_amount(): void
    {
        $service = new DocumentCalculationService;
        $cashDiscount = $service->validateCashDiscount('dealer', 25, 500);
        $totals = $service->applyCashDiscountToTotals(0, 25, 475, 500, 0, $cashDiscount);

        self::assertSame([0.0, 25.0, 475.0, 475.0, 0.0], $totals);
    }

    public function test_normal_customer_cash_discount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DocumentCalculationService)->validateCashDiscount('customer', 1, 500);
    }
}
