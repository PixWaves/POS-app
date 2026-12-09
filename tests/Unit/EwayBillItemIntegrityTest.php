<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\EwayBillController;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EwayBillItemIntegrityTest extends TestCase
{
    public function test_linked_item_uses_prorated_invoice_taxable_value_and_full_invoice_total(): void
    {
        $invoice = new Invoice([
            'tax_total' => 27,
            'grand_total' => 177,
        ]);
        $sourceItem = new InvoiceItem([
            'product_id' => 50,
            'item_name' => 'Discounted Product',
            'description' => 'Invoice snapshot',
            'hsn_code' => '8471',
            'qty' => 2,
            'unit_name' => 'NOS',
            'unit_price' => 100,
            'rate' => 100,
            'taxable_value' => 150,
            'tax_percent' => 18,
        ]);
        $sourceItem->id = 7;
        $invoice->setRelation('items', collect([$sourceItem]));

        $controller = $this->controller();
        $normalised = $controller->normaliseForTest([[
            'invoice_item_id' => 7,
            'product_id' => 999,
            'item_name' => 'Tampered Name',
            'description' => null,
            'hsn_code' => '9999',
            'qty' => 1,
            'unit_name' => 'PCS',
            'unit_price' => 999,
            'taxable_value' => 999,
            'tax_percent' => 99,
        ]], $invoice);

        $this->assertSame(75.0, $normalised[0]['taxable_value']);
        $this->assertSame(100.0, $normalised[0]['unit_price']);
        $this->assertSame(18.0, $normalised[0]['tax_percent']);
        $this->assertSame('Discounted Product', $normalised[0]['item_name']);

        $partialTotals = $controller->totalsForTest($normalised, $invoice);
        $this->assertSame(['subtotal' => 75.0, 'tax_total' => 13.5, 'invoice_value' => 88.5], $partialTotals);

        $normalised[0]['qty'] = 2.0;
        $normalised[0]['taxable_value'] = 150.0;
        $fullTotals = $controller->totalsForTest($normalised, $invoice);
        $this->assertSame(['subtotal' => 150.0, 'tax_total' => 27.0, 'invoice_value' => 177.0], $fullTotals);

        $normalised[] = [
            'invoice_item_id' => null,
            'qty' => 1.0,
            'unit_price' => 10.0,
            'taxable_value' => 10.0,
            'tax_percent' => 18.0,
        ];
        $mixedTotals = $controller->totalsForTest($normalised, $invoice);
        $this->assertSame(['subtotal' => 160.0, 'tax_total' => 28.8, 'invoice_value' => 188.8], $mixedTotals);
    }

    public function test_linked_quantities_cannot_exceed_the_invoice_quantity(): void
    {
        $invoice = new Invoice;
        $sourceItem = new InvoiceItem([
            'item_name' => 'Product',
            'hsn_code' => '8471',
            'qty' => 1,
            'unit_price' => 100,
            'taxable_value' => 100,
            'tax_percent' => 18,
        ]);
        $sourceItem->id = 3;
        $invoice->setRelation('items', collect([$sourceItem]));

        $this->expectException(ValidationException::class);

        $this->controller()->normaliseForTest([[
            'invoice_item_id' => 3,
            'item_name' => 'Product',
            'hsn_code' => '8471',
            'qty' => 2,
            'unit_price' => 100,
            'taxable_value' => 200,
            'tax_percent' => 18,
        ]], $invoice);
    }

    private function controller(): object
    {
        return new class extends EwayBillController
        {
            public function normaliseForTest(array $items, Invoice $invoice): array
            {
                return $this->normaliseItems($items, $invoice);
            }

            public function totalsForTest(array $items, Invoice $invoice): array
            {
                return $this->totals($items, $invoice);
            }
        };
    }
}
