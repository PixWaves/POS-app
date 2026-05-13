<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;

class InventoryStockService
{
    public static function syncOpeningStockToBranch(
        Product $product,
        int $branchId,
        float $openingQty,
        float $currentQty,
        ?int $userId = null,
        string $notes = 'Inventory created/imported'
    ): ProductBranchStock {
        $branch = Branch::findOrFail($branchId);
        $unitCost = (float) ($product->purchase_price ?? 0);

        $stock = ProductBranchStock::firstOrNew([
            'business_id' => $product->business_id,
            'product_id' => $product->id,
            'branch_id' => $branchId,
        ]);

        $stock->branch_code_snapshot = $branch->code;
        $stock->opening_qty = $openingQty;
        $stock->opening_value = round($openingQty * $unitCost, 2);
        $stock->closing_qty = $currentQty;
        $stock->closing_value = round($currentQty * $unitCost, 2);
        $stock->updated_by = $userId;
        $stock->last_movement_at = now();
        $stock->save();

        StockMovement::create([
            'business_id' => $product->business_id,
            'product_id' => $product->id,
            'branch_id' => $branchId,
            'movement_date' => now()->toDateString(),
            'movement_at' => now(),
            'movement_type' => 'opening',
            'qty' => $currentQty,
            'balance_qty' => $currentQty,
            'unit_cost' => $unitCost,
            'amount' => round($currentQty * $unitCost, 2),
            'reference_type' => 'product',
            'reference_id' => $product->id,
            'notes' => $notes,
            'created_by' => $userId,
            'performed_by' => $userId,
        ]);

        return $stock;
    }
}
