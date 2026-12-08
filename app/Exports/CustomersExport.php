<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomersExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(protected Builder $query) {}

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Customer Name', 'Mobile', 'Email', 'GST / VAT / TRN', 'PAN', 'Address',
            'Customer Type', 'Created Date', 'Status',
        ];
    }

    public function map($customer): array
    {
        $addresses = collect([$customer->billing_address, $customer->shipping_address])
            ->filter()
            ->unique()
            ->implode(' | ');

        return [
            $customer->name ?: $customer->company_name,
            $customer->phone,
            $customer->email,
            $customer->gstin,
            $customer->pan,
            $addresses,
            $customer->tax_type ?: 'Customer',
            optional($customer->created_at)->format('Y-m-d H:i:s'),
            $customer->status ? 'Active' : 'Inactive',
        ];
    }
}
