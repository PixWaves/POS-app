<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductLookupController extends Controller
{
    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');

            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        return auth()->user()?->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
    }

    public function search(Request $request)
    {
        // Accept both legacy `query` and frontend `q` params
        $query = trim((string) $request->get('q', $request->get('query', '')));
        $branchId = $this->activeBranchId();

        if ($query === '') {
            return response()->json([]);
        }

        $likeQuery = addcslashes($query, '\\%_');
        $products = Product::with(['unit', 'brand', 'category'])
            ->where('business_id', auth()->user()->business_id)
            ->when($branchId, fn ($builder) => $builder->where('branch_id', $branchId))
            ->where('status', true)
            ->where(function ($q) use ($likeQuery) {
                $q->where('name', 'like', "%{$likeQuery}%")
                    ->orWhere('model_no', 'like', "%{$likeQuery}%")
                    ->orWhere('item_code', 'like', "%{$likeQuery}%")
                    ->orWhere('part_no', 'like', "%{$likeQuery}%")
                    ->orWhere('description', 'like', "%{$likeQuery}%")
                    ->orWhere('hsn_sac_code', 'like', "%{$likeQuery}%");
            })
            ->orderByRaw(
                'CASE WHEN UPPER(model_no) = ? THEN 0 WHEN UPPER(item_code) = ? THEN 1 WHEN UPPER(name) LIKE ? THEN 2 ELSE 3 END',
                [Str::upper($query), Str::upper($query), Str::upper($query).'%']
            )
            ->orderBy('name')
            ->limit(15)
            ->get();

        return response()->json(
            $products->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => trim($item->name.' | '.($item->model_no ?: '-').' | '.($item->item_code ?: '-')),
                    'name' => $item->name,
                    'model_no' => $item->model_no,
                    'item_code' => $item->item_code,
                    'part_no' => $item->part_no,
                    'hsn_code' => $item->hsn_sac_code,
                    'hsn_sac_code' => $item->hsn_sac_code,
                    'unit_name' => optional($item->unit)->name,
                    'price' => (float) ($item->listing_price ?? $item->sales_price ?? 0),
                    'sales_price' => (float) ($item->listing_price ?? $item->sales_price ?? 0),
                    'listing_price' => (float) ($item->listing_price ?? $item->sales_price ?? 0),
                    'mrp' => (float) ($item->mrp ?? 0),
                    'dealer_price' => (float) ($item->dealer_price ?? 0),
                    'reseller_price' => (float) ($item->reseller_price ?? 0),
                    'price_15' => (float) ($item->price_15 ?? 0),
                    'price_20' => (float) ($item->price_20 ?? 0),
                    'price_25' => (float) ($item->price_25 ?? 0),
                    'price_50' => (float) ($item->price_50 ?? 0),
                    'price_55' => (float) ($item->price_55 ?? 0),
                    'invoice_group' => $item->invoice_group,
                    'is_serialized' => (bool) $item->is_serialized,
                    'image_url' => $item->image ? asset('storage/'.$item->image) : null,
                    'enabled_price_fields' => array_keys($item->category?->enabledPriceFields() ?? ProductCategory::PRICE_FIELDS),
                    'tax' => (float) ($item->tax_percent ?? 0),
                    'tax_percent' => (float) ($item->tax_percent ?? 0),
                    'description' => $item->description,
                    'current_stock' => (float) ($item->current_stock ?? 0),
                ];
            })->values()
        );
    }
}
