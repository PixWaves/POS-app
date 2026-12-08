<?php

namespace Tests\Unit;

use App\Support\InvoiceItemDisplay;
use PHPUnit\Framework\TestCase;

class InvoiceItemDisplayTest extends TestCase
{
    public function test_legacy_domestic_invoice_uses_mrp_as_gross_price_and_derives_discount(): void
    {
        $pricing = InvoiceItemDisplay::pricing([
            'product_type' => 'domestic',
            'qty' => 15,
            'mrp_snapshot' => 985,
            'unit_price' => 493,
            'discount_amount' => 0,
        ]);

        self::assertSame(985.0, $pricing['unit_price']);
        self::assertSame(493.0, $pricing['net_unit_price']);
        self::assertSame(7380.0, $pricing['discount_amount']);
        self::assertSame(14775.0, $pricing['gross_amount']);
    }

    public function test_current_domestic_invoice_keeps_mrp_and_saved_discount(): void
    {
        $pricing = InvoiceItemDisplay::pricing([
            'product_type' => 'domestic',
            'qty' => 2,
            'mrp_snapshot' => 1000,
            'unit_price' => 1000,
            'discount_amount' => 300,
        ]);

        self::assertSame(1000.0, $pricing['unit_price']);
        self::assertSame(700.0, $pricing['net_unit_price']);
        self::assertSame(600.0, $pricing['discount_amount']);
        self::assertSame(30.0, $pricing['discount_percent']);
    }

    public function test_professional_invoice_is_not_rebased_to_mrp(): void
    {
        $pricing = InvoiceItemDisplay::pricing([
            'product_type' => 'professional',
            'qty' => 2,
            'mrp_snapshot' => 1000,
            'unit_price' => 825,
            'discount_amount' => 0,
        ]);

        self::assertSame(825.0, $pricing['unit_price']);
        self::assertSame(0.0, $pricing['discount_amount']);
        self::assertSame(1650.0, $pricing['gross_amount']);
    }
}
