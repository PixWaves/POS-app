<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DealerSalesReportExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly Collection $invoices) {}

    public function headings(): array
    {
        return [
            'Dealer Name', 'Invoice Number', 'Invoice Date', 'Customer Name', 'Sales Person',
            'Item Type', 'Taxable Amount', 'Tax Amount', 'Invoice Total', 'Paid Amount',
            'Balance Amount', 'Payment Status',
        ];
    }

    public function collection(): Collection
    {
        return $this->invoices->map(fn ($invoice) => [
            $invoice->dealer?->business_name ?: '',
            $invoice->document_no,
            optional($invoice->document_date)->format('Y-m-d'),
            $invoice->customer_name,
            $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: ''),
            ucfirst((string) ($invoice->invoice_format ?: 'professional')),
            round((float) $invoice->taxable_amount, 2),
            round((float) $invoice->tax_total, 2),
            round((float) $invoice->grand_total, 2),
            round((float) $invoice->paid_amount, 2),
            round((float) $invoice->pending_amount, 2),
            ucfirst((string) $invoice->payment_status),
        ]);
    }
}
