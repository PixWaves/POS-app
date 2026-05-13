<?php

namespace App\Exports;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryBranchReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(
        protected int $businessId,
        protected ?string $search = null,
        protected ?string $status = null,
        protected ?int $branchId = null,
    ) {
    }

    public function headings(): array
    {
        return [
            'Item Name',
            'Model No',
            'HSN/SAC',
            'Branch',
            'Branch Type',
            'Opening Qty',
            'Opening Value',
            'Inward Qty',
            'Outward Qty',
            'Closing Qty',
            'Closing Value',
            'Display Qty',
            'Spares Qty',
            'List Price',
            'Cost Price',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        $productIds = Product::query()
            ->where('business_id', $this->businessId)
            ->when($this->search, function ($query) {
                $query->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('model_no', 'like', '%' . $this->search . '%')
                        ->orWhere('hsn_sac_code', 'like', '%' . $this->search . '%')
                        ->orWhere('item_code', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->status !== null && $this->status !== '', fn ($q) => $q->where('status', (int) $this->status))
            ->pluck('id');

        return ProductBranchStock::query()
            ->join('products', 'products.id', '=', 'product_branch_stocks.product_id')
            ->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')
            ->where('product_branch_stocks.business_id', $this->businessId)
            ->whereIn('product_branch_stocks.product_id', $productIds)
            ->when($this->branchId, fn ($q) => $q->where('product_branch_stocks.branch_id', $this->branchId))
            ->orderBy('products.name')
            ->orderBy('branches.name')
            ->get([
                'products.name as item_name',
                'products.model_no',
                'products.hsn_sac_code',
                'branches.name as branch_name',
                'branches.branch_type',
                'product_branch_stocks.opening_qty',
                'product_branch_stocks.opening_value',
                'product_branch_stocks.inward_qty',
                'product_branch_stocks.outward_qty',
                'product_branch_stocks.closing_qty',
                'product_branch_stocks.closing_value',
                'product_branch_stocks.display_qty',
                'product_branch_stocks.spares_qty',
                'products.sales_price',
                'products.purchase_price',
                'products.status',
            ])
            ->map(fn ($row) => [
                $row->item_name,
                $row->model_no,
                $row->hsn_sac_code,
                $row->branch_name,
                ucfirst($row->branch_type),
                $row->opening_qty,
                $row->opening_value,
                $row->inward_qty,
                $row->outward_qty,
                $row->closing_qty,
                $row->closing_value,
                $row->display_qty,
                $row->spares_qty,
                $row->sales_price,
                $row->purchase_price,
                (int) $row->status === 1 ? 'Active' : 'Inactive',
            ]);
    }
}
