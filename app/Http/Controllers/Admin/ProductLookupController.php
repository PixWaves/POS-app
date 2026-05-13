<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductLookupController extends Controller
{
    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');
            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        if (session()->has('active_branch_id')) {
            return (int) session('active_branch_id');
        }

        return auth()->user()->default_branch_id;
    }

    public function search(Request $request)
    {
        $query = trim((string) $request->get('query', ''));
        $branchId = $this->activeBranchId();

        if ($query === '') {
            return response()->json([]);
        }

        $products = Product::with(['unit', 'brand', 'category'])
            ->where('business_id', auth()->user()->business_id)
            ->where('branch_id', $branchId)
            ->where('status', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('model_no', 'like', "%{$query}%")
                    ->orWhere('serial_no', 'like', "%{$query}%")
                    ->orWhere('item_code', 'like', "%{$query}%")
                    ->orWhere('part_no', 'like', "%{$query}%")
                    ->orWhere('barcode', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(15)
            ->get();

        return response()->json(
            $products->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => trim($item->name . ' | ' . ($item->model_no ?: '-') . ' | ' . ($item->item_code ?: '-')),
                    'name' => $item->name,
                    'model_no' => $item->model_no,
                    'serial_no' => $item->serial_no,
                    'item_code' => $item->item_code,
                    'part_no' => $item->part_no,
                    'barcode' => $item->barcode,
                    'sku' => $item->sku,
                    'hsn_code' => $item->hsn_sac_code,
                    'unit_name' => optional($item->unit)->name,
                    'price' => (float) ($item->sales_price ?? 0),
                    'mrp' => (float) ($item->mrp ?? 0),
                    'tax' => (float) ($item->tax_percent ?? 0),
                    'description' => $item->description,
                    'current_stock' => (float) ($item->current_stock ?? 0),
                ];
            })->values()
        );
    }
}
