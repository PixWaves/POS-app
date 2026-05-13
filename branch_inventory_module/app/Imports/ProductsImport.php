<?php

namespace App\Imports;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        protected int $businessId,
        protected int $userId,
    ) {
    }

    public function collection(Collection $rows): void
    {
        $branches = Branch::where('business_id', $this->businessId)->pluck('id', 'code');

        foreach ($rows as $row) {
            $name = $this->upper($row['name'] ?? null);
            $modelNo = $this->upper($row['model_no'] ?? null);

            if (! $name || ! $modelNo) {
                continue;
            }

            $product = Product::updateOrCreate(
                [
                    'business_id' => $this->businessId,
                    'model_no' => $modelNo,
                ],
                [
                    'name' => $name,
                    'type' => strtolower((string) ($row['type'] ?? 'goods')),
                    'item_type' => strtolower((string) ($row['item_type'] ?? 'single')),
                    'item_code' => $this->upper($row['item_code'] ?? null),
                    'sku' => $this->upper($row['sku'] ?? null),
                    'serial_no' => $this->upper($row['serial_no'] ?? null),
                    'part_no' => $this->upper($row['part_no'] ?? null),
                    'barcode' => $this->upper($row['barcode'] ?? null),
                    'hsn_sac_code' => $this->upper($row['hsn_sac_code'] ?? null),
                    'tax_preference' => $row['tax_preference'] ?? 'Taxable',
                    'tax_percent' => (float) ($row['tax_percent'] ?? 0),
                    'sales_price' => (float) ($row['selling_price'] ?? 0),
                    'mrp' => (float) ($row['mrp'] ?? 0),
                    'purchase_price' => (float) ($row['cost_price'] ?? 0),
                    'preferred_vendor' => $row['preferred_vendor'] ?? null,
                    'opening_stock' => 0,
                    'current_stock' => 0,
                    'track_inventory' => (int) ($row['track_inventory'] ?? 1),
                    'reorder_level' => (float) ($row['reorder_level'] ?? 0),
                    'returnable_item' => (int) ($row['returnable_item'] ?? 0),
                    'is_serialized' => (int) ($row['is_serialized'] ?? 0),
                    'color' => $row['color'] ?? null,
                    'size' => $row['size'] ?? null,
                    'length' => $row['length'] ?? null,
                    'width' => $row['width'] ?? null,
                    'height' => $row['height'] ?? null,
                    'dimension_unit' => $row['dimension_unit'] ?? null,
                    'weight' => $row['weight'] ?? null,
                    'weight_unit' => $row['weight_unit'] ?? null,
                    'sales_description' => $row['sales_description'] ?? null,
                    'purchase_description' => $row['purchase_description'] ?? null,
                    'description' => $row['description'] ?? null,
                    'notes' => $row['notes'] ?? null,
                    'status' => 1,
                    'created_by' => $this->userId,
                ]
            );

            $totalOpening = 0;
            $totalClosing = 0;
            $unitCost = (float) ($product->purchase_price ?? 0);

            foreach ($branches as $code => $branchId) {
                $openingQty = (float) ($row[strtolower($code) . '_opening_qty'] ?? 0);
                $closingQty = (float) ($row[strtolower($code) . '_closing_qty'] ?? $openingQty);
                $displayQty = (float) ($row[strtolower($code) . '_display_qty'] ?? 0);
                $sparesQty = (float) ($row[strtolower($code) . '_spares_qty'] ?? 0);

                ProductBranchStock::updateOrCreate(
                    ['business_id' => $this->businessId, 'product_id' => $product->id, 'branch_id' => $branchId],
                    [
                        'opening_qty' => $openingQty,
                        'opening_value' => (float) ($row[strtolower($code) . '_opening_value'] ?? ($openingQty * $unitCost)),
                        'inward_qty' => 0,
                        'outward_qty' => 0,
                        'closing_qty' => $closingQty,
                        'closing_value' => (float) ($row[strtolower($code) . '_closing_value'] ?? ($closingQty * $unitCost)),
                        'display_qty' => $displayQty,
                        'spares_qty' => $sparesQty,
                    ]
                );

                $totalOpening += $openingQty;
                $totalClosing += $closingQty;
            }

            $product->update([
                'opening_stock' => $totalOpening,
                'current_stock' => $totalClosing,
            ]);
        }
    }

    protected function upper($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : strtoupper($value);
    }
}
