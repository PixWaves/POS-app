<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class VoucherReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(protected Collection $rows)
    {
    }

    public function headings(): array
    {
        return [
            'Date',
            'Source',
            'Reference No',
            'Branch',
            'Type',
            'Category',
            'Ledger',
            'Payment Account',
            'Party Name',
            'Receiver GSTIN',
            'Taxable Amount',
            'GST %',
            'GST Amount',
            'TDS %',
            'TDS Amount',
            'Net After TDS',
            'Amount',
            'Payment Mode',
            'Reference Number',
            'Created By',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(function ($row) {
            return [
                optional($row->entry_date)->format('Y-m-d'),
                $row->entry_source_label,
                $row->voucher_no,
                $row->branch_name,
                ucfirst((string) $row->type),
                $row->category_label,
                $row->ledger_name,
                $row->payment_account_name,
                $row->party_name,
                $row->receiver_gstin,
                round((float) $row->effective_taxable_amount, 2),
                round((float) $row->effective_gst_percent, 2),
                round((float) $row->effective_gst_amount, 2),
                round((float) ($row->effective_tds_percent ?? 0), 2),
                round((float) ($row->effective_tds_amount ?? 0), 2),
                round(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0)), 2),
                round((float) $row->amount, 2),
                strtoupper((string) $row->payment_mode),
                $row->reference_number,
                $row->creator_name,
            ];
        });
    }
}
