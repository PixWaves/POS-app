<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InvoiceReportExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(protected Collection $invoices) {}

    public function headings(): array
    {
        return [
            'Invoice Date', 'Invoice Number', 'Customer Name', 'Marketing Person', 'Item Type',
            'Taxable Amount', 'Tax Amount', 'Invoice Total', 'Cash Discount',
            'Paid Amount', 'Balance Amount', 'Payment Method', 'Payment Status', 'Invoice Status',
        ];
    }

    public function collection(): Collection
    {
        return $this->invoices->map(fn ($invoice) => [
            optional($invoice->document_date)->format('Y-m-d'),
            $invoice->document_no,
            $invoice->customer_name,
            $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: $invoice->marketer_id),
            ucfirst((string) ($invoice->invoice_format ?: 'professional')),
            round((float) ($invoice->taxable_amount ?? 0), 2),
            round((float) $invoice->tax_total, 2),
            round((float) $invoice->grand_total, 2),
            (float) $invoice->cash_discount > 0 ? round((float) $invoice->cash_discount, 2) : '',
            round((float) $invoice->paid_amount, 2),
            round((float) $invoice->pending_amount, 2),
            $invoice->payment_mode,
            $invoice->payment_status,
            $invoice->status,
        ]);
    }
}
