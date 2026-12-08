<?php

namespace Tests\Unit;

use App\Models\Invoice;
use PHPUnit\Framework\TestCase;

class InvoiceDueDateTest extends TestCase
{
    public function test_credit_due_date_is_invoice_date_plus_credit_period(): void
    {
        $invoice = new Invoice;
        $invoice->setRawAttributes([
            'document_date' => '2026-09-16',
            'payment_mode' => 'CREDIT',
            'credit_period_days' => 30,
        ]);

        self::assertSame('2026-10-16', $invoice->due_date?->format('Y-m-d'));
    }

    public function test_non_credit_invoice_has_no_due_date(): void
    {
        $invoice = new Invoice;
        $invoice->setRawAttributes([
            'document_date' => '2026-09-16',
            'payment_mode' => 'CASH',
            'credit_period_days' => 30,
        ]);

        self::assertNull($invoice->due_date);
    }
}
