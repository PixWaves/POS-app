<?php

namespace App\Imports;

use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;

class ProductsImport implements ToCollection
{
    public function __construct(
        protected int $businessId,
        protected int $userId,
        protected int $branchId
    ) {
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $index => $row) {
                $row = array_values($row->toArray());

                if ($index === 0) {
                    continue;
                }

                if ($this->isRowEmpty($row)) {
                    continue;
                }

                $name            = $this->clean($row[1] ?? '');
                $modelNo         = strtoupper($this->clean($row[2] ?? ''));
                $hsn             = $this->clean($row[3] ?? '');
                $taxPercent      = $this->toFloat($row[4] ?? 0);
                $purchasePrice   = $this->toFloat($row[5] ?? 0);
                $salesPrice      = $this->toFloat($row[6] ?? 0);
                $dealerPrice     = $this->toFloat($row[7] ?? 0);
                $qty             = $this->toInt($row[8] ?? 0);
                $unitName        = $this->clean($row[9] ?? 'Piece');
                $manufacturer    = $this->clean($row[10] ?? '');
                $category        = $this->clean($row[11] ?? '');
                $preferredVendor = $this->clean($row[12] ?? '');
                $description     = $this->clean($row[13] ?? '');
                $itemCode        = $this->clean($row[14] ?? '');
                $sku             = $this->clean($row[15] ?? '');
                $barcode         = $this->clean($row[16] ?? '');
                $reorderLevel    = $this->toInt($row[17] ?? 0);
                $trackInventory  = $this->toBool($row[18] ?? 'Yes');
                $status          = $this->toBool($row[19] ?? 'Active');

                if ($name === '' || $modelNo === '') {
                    continue;
                }

                $categoryId = $this->resolveCategoryId($category);
                $manufacturerId = $this->resolveManufacturerId($manufacturer);
                $unitId = $this->resolveUnitId($unitName);

                $product = Product::where('business_id', $this->businessId)
                    ->where('branch_id', $this->branchId)
                    ->where('model_no', $modelNo)
                    ->first();

                if (!$product) {
                    $product = new Product();
                    $product->business_id = $this->businessId;
                    $product->branch_id = $this->branchId;
                    $product->created_by = $this->userId;
                }

                $oldCurrentStock = (int) ($product->exists ? ($product->current_stock ?? 0) : 0);
                $isNewProduct = !$product->exists;

                $product->name = Str::upper($name);
                $product->type = 'goods';
                $product->item_type = 'single';
                $product->item_code = $itemCode ?: null;
                $product->sku = $sku ?: null;
                $product->barcode = $barcode ?: null;
                $product->hsn_sac_code = $hsn ?: null;
                $product->tax_preference = 'Taxable';
                $product->tax_percent = $taxPercent;
                $product->model_no = $modelNo;
                $product->purchase_price = $purchasePrice;
                $product->dealer_price = $dealerPrice;
                $product->sales_price = $salesPrice;
                $product->mrp = $salesPrice;
                $product->preferred_vendor = $preferredVendor ?: null;
                $product->opening_stock = $qty;
                $product->current_stock = $qty;
                $product->reorder_level = $reorderLevel;
                $product->track_inventory = $trackInventory ? 1 : 0;
                $product->returnable_item = 1;
                $product->description = $description ?: null;
                $product->status = $status ? 1 : 0;
                $product->category_id = $categoryId;
                $product->manufacturer_id = $manufacturerId;
                $product->unit_id = $unitId;
                $product->save();

                $stockDifference = $qty - $oldCurrentStock;

                if (($isNewProduct && $qty > 0) || (!$isNewProduct && $stockDifference !== 0)) {
                    StockMovement::create([
                        'business_id' => $this->businessId,
                        'product_id' => $product->id,
                        'branch_id' => $this->branchId,
                        'movement_date' => now()->toDateString(),
                        'movement_at' => now(),
                        'movement_type' => $isNewProduct
                            ? 'received'
                            : ($stockDifference > 0 ? 'adjustment_in' : 'adjustment_out'),
                        'qty' => abs($stockDifference ?: $qty),
                        'balance_qty' => $qty,
                        'unit_cost' => $purchasePrice,
                        'amount' => round(abs($stockDifference ?: $qty) * $purchasePrice, 2),
                        'reference_type' => 'import',
                        'reference_id' => $product->id,
                        'notes' => $isNewProduct ? 'Imported opening stock' : 'Imported stock update',
                        'created_by' => $this->userId,
                        'performed_by' => $this->userId,
                    ]);
                }
            }
        });
    }

    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    protected function clean($value): string
    {
        $text = (string) $value;
        $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    protected function toFloat($value): float
    {
        $value = str_replace(',', '', (string) $value);
        return is_numeric($value) ? (float) $value : 0.0;
    }

    protected function toInt($value): int
    {
        return (int) round($this->toFloat($value));
    }

    protected function toBool($value): bool
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, ['yes', 'y', '1', 'true', 'active'], true);
    }

    protected function resolveCategoryId(?string $name): ?int
    {
        if (!$name) return null;

        return ProductCategory::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['status' => 1]
        )->id;
    }

    protected function resolveManufacturerId(?string $name): ?int
    {
        if (!$name) return null;

        return Manufacturer::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['status' => 1]
        )->id;
    }

    protected function resolveUnitId(?string $name): ?int
    {
        if (!$name) return null;

        return Unit::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['short_name' => substr($name, 0, 5), 'status' => 1]
        )->id;
    }
}
