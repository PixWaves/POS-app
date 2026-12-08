<?php

namespace App\Services;

use App\Models\DeletedInvoice;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class InvoiceDeletionService
{
    public function __construct(protected SerialNumberService $serialNumberService) {}

    public function deleteTaxInvoice(Invoice $invoice, string $reason, User $user): DeletedInvoice
    {
        return DB::transaction(function () use ($invoice, $reason, $user) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $invoice->load(['items.product', 'payments', 'branch', 'customer', 'dealer']);

            if ($invoice->trashed()) {
                throw new RuntimeException('This invoice has already been deleted.');
            }

            $movementSnapshot = StockMovement::query()
                ->where('business_id', $invoice->business_id)
                ->where('reference_id', $invoice->id)
                ->where('reference_type', 'like', 'invoice%')
                ->orderBy('id')
                ->get()
                ->toArray();
            $restored = $invoice->stock_restored_at
                ? []
                : $this->restoreTaxInvoiceStock($invoice, $reason, $user);

            $audit = DeletedInvoice::create([
                'business_id' => $invoice->business_id,
                'branch_id' => $invoice->branch_id,
                'invoice_type' => 'tax_invoice',
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->document_no,
                'deleted_by' => $user->id,
                'deletion_reason' => $reason,
                'invoice_snapshot' => $invoice->toArray(),
                'product_details' => $invoice->items->toArray(),
                'stock_movement_details' => $movementSnapshot,
                'restored_stock_details' => $restored,
                'stock_restored' => $restored !== [] || $invoice->stock_restored_at !== null,
                'deleted_on' => now(),
            ]);

            $invoice->forceFill([
                'deleted_by' => $user->id,
                'deletion_reason' => $reason,
                'stock_restored_at' => $invoice->stock_restored_at ?: now(),
            ])->save();
            $this->serialNumberService->releaseForInvoice($invoice);
            $invoice->delete();

            return $audit;
        });
    }

    public function deleteProforma(ProformaInvoice $proforma, string $reason, User $user): DeletedInvoice
    {
        return DB::transaction(function () use ($proforma, $reason, $user) {
            $proforma = ProformaInvoice::query()->lockForUpdate()->findOrFail($proforma->id);
            $proforma->load(['items.product', 'branch', 'customer', 'dealer']);

            if ($proforma->trashed()) {
                throw new RuntimeException('This proforma invoice has already been deleted.');
            }

            $outgoingMovements = StockMovement::query()
                ->where('business_id', $proforma->business_id)
                ->where('reference_id', $proforma->id)
                ->whereIn('reference_type', ['proforma', 'proforma_invoice'])
                ->orderBy('id')
                ->get();
            $restored = $proforma->stock_restored_at
                ? []
                : $this->restoreProformaReservations($proforma, $outgoingMovements, $reason, $user);

            $audit = DeletedInvoice::create([
                'business_id' => $proforma->business_id,
                'branch_id' => $proforma->branch_id,
                'invoice_type' => 'proforma_invoice',
                'invoice_id' => $proforma->id,
                'invoice_number' => $proforma->document_no,
                'deleted_by' => $user->id,
                'deletion_reason' => $reason,
                'invoice_snapshot' => $proforma->toArray(),
                'product_details' => $proforma->items->toArray(),
                'stock_movement_details' => $outgoingMovements->toArray(),
                'restored_stock_details' => $restored,
                'stock_restored' => $restored !== [],
                'deleted_on' => now(),
            ]);

            $proforma->forceFill([
                'deleted_by' => $user->id,
                'deletion_reason' => $reason,
                'stock_restored_at' => $restored !== [] ? now() : null,
            ])->save();
            $proforma->delete();

            return $audit;
        });
    }

    protected function restoreTaxInvoiceStock(Invoice $invoice, string $reason, User $user): array
    {
        $restored = [];

        foreach ($invoice->items->whereNotNull('product_id')->groupBy('product_id') as $productId => $items) {
            $product = Product::query()
                ->where('business_id', $invoice->business_id)
                ->where('branch_id', $invoice->branch_id)
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product || ! $product->track_inventory) {
                continue;
            }

            $quantity = (float) $items->sum('qty');
            $before = (float) $product->current_stock;
            $after = $before + $quantity;
            $product->update(['current_stock' => $after]);
            $this->syncBranchStock($product, (int) $invoice->branch_id, $quantity, $after, $user);

            $movement = $this->createRestorationMovement([
                'business_id' => $invoice->business_id,
                'product_id' => $product->id,
                'branch_id' => $invoice->branch_id,
                'movement_date' => now()->toDateString(),
                'movement_at' => now(),
                'movement_type' => 'invoice_delete_restore',
                'qty' => $quantity,
                'balance_qty' => $after,
                'unit_cost' => (float) ($product->purchase_price ?? 0),
                'amount' => round($quantity * (float) ($product->purchase_price ?? 0), 2),
                'reference_type' => 'invoice_delete_restore',
                'reference_id' => $invoice->id,
                'notes' => 'Stock restored after deleting invoice '.$invoice->document_no,
                'created_by' => $user->id,
                'performed_by' => $user->id,
            ], $reason);

            $restored[] = [
                'product_id' => $product->id,
                'model_number' => $product->model_no,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'reverse_movement_id' => $movement->id,
            ];
        }

        return $restored;
    }

    protected function restoreProformaReservations(
        ProformaInvoice $proforma,
        $movements,
        string $reason,
        User $user,
    ): array {
        $restored = [];
        $outgoing = $movements->filter(fn ($movement) => in_array(
            $movement->movement_type,
            ['sold', 'sale', 'reserved', 'reservation_out'],
            true,
        ));

        foreach ($outgoing->groupBy('product_id') as $productId => $productMovements) {
            $product = Product::query()
                ->where('business_id', $proforma->business_id)
                ->where('branch_id', $proforma->branch_id)
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product || ! $product->track_inventory) {
                continue;
            }

            $quantity = (float) $productMovements->sum('qty');
            $before = (float) $product->current_stock;
            $after = $before + $quantity;
            $product->update(['current_stock' => $after]);
            $this->syncBranchStock($product, (int) $proforma->branch_id, $quantity, $after, $user);

            $movement = $this->createRestorationMovement([
                'business_id' => $proforma->business_id,
                'product_id' => $product->id,
                'branch_id' => $proforma->branch_id,
                'movement_date' => now()->toDateString(),
                'movement_at' => now(),
                'movement_type' => 'proforma_delete_restore',
                'qty' => $quantity,
                'balance_qty' => $after,
                'unit_cost' => (float) ($product->purchase_price ?? 0),
                'amount' => round($quantity * (float) ($product->purchase_price ?? 0), 2),
                'reference_type' => 'proforma_delete_restore',
                'reference_id' => $proforma->id,
                'notes' => 'Reserved stock restored after deleting proforma '.$proforma->document_no,
                'created_by' => $user->id,
                'performed_by' => $user->id,
            ], $reason);

            $restored[] = [
                'product_id' => $product->id,
                'model_number' => $product->model_no,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'reverse_movement_id' => $movement->id,
            ];
        }

        return $restored;
    }

    protected function createRestorationMovement(array $attributes, string $reason): StockMovement
    {
        if (Schema::hasColumn('stock_movements', 'meta')) {
            $attributes['meta'] = ['deletion_reason' => $reason];
        }

        return StockMovement::create($attributes);
    }

    protected function syncBranchStock(Product $product, int $branchId, float $quantity, float $closingQty, User $user): void
    {
        $stock = ProductBranchStock::query()->firstOrNew([
            'business_id' => $product->business_id,
            'product_id' => $product->id,
            'branch_id' => $branchId,
        ]);
        if (! $stock->exists) {
            $stock->branch_code_snapshot = $product->branch?->code;
        }
        $stock->inward_qty = (float) ($stock->inward_qty ?? 0) + $quantity;
        $stock->closing_qty = $closingQty;
        $stock->closing_value = round($closingQty * (float) ($product->purchase_price ?? 0), 2);
        $stock->updated_by = $user->id;
        $stock->last_movement_at = now();
        $stock->save();
    }
}
