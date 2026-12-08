<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\InvoiceFormatService;
use PHPUnit\Framework\TestCase;

class InvoiceFormatServiceTest extends TestCase
{
    public function test_product_type_comes_only_from_the_explicit_invoice_group(): void
    {
        $service = new InvoiceFormatService;

        self::assertSame(
            InvoiceFormatService::DOMESTIC,
            $service->groupForProduct(new Product(['invoice_group' => 'DOMESTIC'])),
        );
        self::assertSame(
            InvoiceFormatService::PROFESSIONAL,
            $service->groupForProduct(new Product(['invoice_group' => 'professional'])),
        );
    }

    public function test_missing_or_invalid_product_type_defaults_to_professional(): void
    {
        $service = new InvoiceFormatService;

        self::assertSame(
            InvoiceFormatService::PROFESSIONAL,
            $service->groupForProduct(new Product(['name' => 'Domestic appliance'])),
        );
        self::assertSame(
            InvoiceFormatService::PROFESSIONAL,
            $service->groupForProduct(new Product(['invoice_group' => 'retail'])),
        );
    }
}
