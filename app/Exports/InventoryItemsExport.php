<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventoryItemsExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(
        protected int $businessId,
        protected ?int $branchId = null,
        protected ?int $categoryId = null,
        protected ?string $stockStatus = null,
        protected ?string $search = null,
        protected bool $branchRestricted = false,
    ) {
    }

    public function headings(): array
    {
        return [
            'Item Name',
            'Item Code',
            'Model No',
            'HSN/SAC',
            'Category',
            'Branch',
            'Purchase Price',
            'Selling Price',
            'MRP',
            'Dealer Price',
            'Reseller Price',
            '15% Price',
            '20% Price',
            '25% Price',
            '30% Price',
            '40% Price',
            '50% Price',
            '55% Price',
            'Product Type',
            'Received Stock',
            'Current Stock',
            'Reorder Level',
            'Stock Status',
            'Product Status',
        ];
    }

    public function collection(): Collection
    {
        return Product::query()
            ->with(['category', 'branch'])
            ->where('business_id', $this->businessId)
            ->when($this->branchId, fn ($query) => $query->where('branch_id', $this->branchId))
            ->when($this->categoryId, fn ($query) => $query->where('category_id', $this->categoryId))
            ->when($this->search, function ($query) {
                $query->where(function ($nested) {
                    $nested->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('model_no', 'like', '%' . $this->search . '%')
                        ->orWhere('item_code', 'like', '%' . $this->search . '%')
                        ->orWhere('hsn_sac_code', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->stockStatus, function ($query) {
                if ($this->stockStatus === 'out_of_stock') {
                    $query->where('current_stock', '<=', 0);
                } elseif ($this->stockStatus === 'low_stock') {
                    $query->where('current_stock', '>', 0)
                        ->where(function ($nested) {
                            $nested->whereColumn('current_stock', '<=', 'reorder_level')
                                ->orWhere('current_stock', '<=', 3);
                        });
                } elseif ($this->stockStatus === 'available') {
                    $query->where('current_stock', '>', 0);
                }
            })
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                $currentStock = (float) ($product->current_stock ?? 0);
                $reorderLevel = (float) ($product->reorder_level ?? 0);
                $stockStatus = 'Available';

                if ($currentStock <= 0) {
                    $stockStatus = 'Out of Stock';
                } elseif ($currentStock <= $reorderLevel || $currentStock <= 3) {
                    $stockStatus = 'Low Stock';
                }

                return [
                    $product->name,
                    $product->item_code,
                    $product->model_no,
                    $product->hsn_sac_code,
                    $product->category?->name,
                    $product->branch?->name,
                    $product->purchase_price,
                    $product->sales_price,
                    $product->mrp,
                    $product->dealer_price,
                    $product->reseller_price,
                    $product->price_15,
                    $product->price_20,
                    $product->price_25,
                    $product->price_30,
                    $product->price_40,
                    $product->price_50,
                    $product->price_55,
                    ucfirst((string) $product->invoice_group),
                    $product->opening_stock,
                    $product->current_stock,
                    $product->reorder_level,
                    $stockStatus,
                    $product->status ? 'Active' : 'Inactive',
                ];
            });
    }
}
