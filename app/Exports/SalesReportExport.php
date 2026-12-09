<?php

namespace App\Exports;

use App\Services\ProductPriceService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SalesReportExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(protected Collection $rows) {}

    public function headings(): array
    {
        return [
            'Date',
            'Invoice No',
            'Branch',
            'Customer',
            'Customer Type',
            'Invoice Type',
            'Products',
            'Product Types',
            'Price Types',
            'State',
            'Payment Mode',
            'Credit Period Days',
            'Payment Status',
            'Invoice Status',
            'Gross Selling',
            'Discount',
            'Cash Discount',
            'Taxable Amount',
            'Tax Type',
            'Tax Collected',
            'Courier Charge',
            'Installation Charge',
            'Advance Applied',
            'Filtered Item Total',
            'Purchase Cost',
            'Profit Amount',
            'Profit %',
            'Grand Total',
            'Collected',
            'Pending',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(function ($invoice) {
            return [
                optional($invoice->document_date)->format('Y-m-d'),
                $invoice->document_no,
                optional($invoice->branch)->name ?: 'Unassigned',
                $invoice->customer_name,
                ucfirst((string) ($invoice->dealer?->party_type ?: 'customer')),
                ucfirst((string) ($invoice->invoice_format ?: 'professional')),
                $invoice->items->pluck('item_name')->filter()->unique()->implode(', '),
                $invoice->items->pluck('product_type')->filter()->unique()->map(fn ($value) => ucfirst($value))->implode(', '),
                $invoice->items->pluck('price_type')->filter()->unique()->map(fn ($value) => ProductPriceService::TYPES[$value] ?? $value)->implode(', '),
                $invoice->customer_state,
                $invoice->payment_mode,
                strtoupper((string) $invoice->payment_mode) === 'CREDIT' ? (int) $invoice->credit_period_days : '',
                $invoice->payment_status,
                $invoice->status,
                round((float) ($invoice->item_selling_total ?? $invoice->subtotal ?? 0), 2),
                round((float) ($invoice->item_discount_total ?? $invoice->discount_total ?? 0), 2),
                round((float) ($invoice->cash_discount ?? 0), 2),
                round((float) ($invoice->taxable_value_total ?? 0), 2),
                $invoice->tax_split['label'] ?? (string) ($invoice->tax_label ?: 'IGST'),
                round((float) ($invoice->tax_total ?? $invoice->item_tax_collected_total ?? 0), 2),
                round((float) ($invoice->courier_charge ?? 0), 2),
                round((float) ($invoice->installation_charge ?? 0), 2),
                round((float) ($invoice->advance_applied_amount ?? 0), 2),
                round((float) ($invoice->item_final_collected_total ?? 0), 2),
                round((float) ($invoice->purchase_cost_total ?? 0), 2),
                round((float) ($invoice->profit_amount ?? 0), 2),
                round((float) ($invoice->profit_percent ?? 0), 2),
                round((float) ($invoice->grand_total ?? 0), 2),
                round((float) ($invoice->paid_amount ?? 0), 2),
                round((float) ($invoice->pending_amount ?? 0), 2),
            ];
        });
    }
}
