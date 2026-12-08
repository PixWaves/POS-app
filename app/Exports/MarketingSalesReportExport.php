<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MarketingSalesReportExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(protected Collection $rows) {}

    public function headings(): array
    {
        return [
            'Marketing Person', 'Marketing ID', 'Team', 'Invoices', 'Total Sales',
            'Taxable Amount', 'Tax Amount', 'Discount', 'Paid Amount', 'Balance Amount',
            'Cancelled / Returned Amount', 'Domestic Sales', 'Professional Sales',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn ($row) => [
            $row->marketing_person_name,
            $row->employee_id ?: '',
            $row->team ?: '',
            (int) $row->invoice_count,
            round((float) $row->total_sales, 2),
            round((float) $row->taxable_amount, 2),
            round((float) $row->tax_amount, 2),
            round((float) $row->discount_amount, 2),
            round((float) $row->paid_amount, 2),
            round((float) $row->balance_amount, 2),
            round((float) $row->cancelled_returned_amount, 2),
            round((float) $row->domestic_sales, 2),
            round((float) $row->professional_sales, 2),
        ]);
    }
}
