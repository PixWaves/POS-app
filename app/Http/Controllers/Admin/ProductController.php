<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function search(Request $request)
    {
        $columns = [
            'id',
            'name',
            'model_no',
            'item_code',
            'part_no',
            'hsn_sac_code',
            'sales_price',
            'mrp',
            'dealer_price',
            'category_id',
            'unit_id',
            'manufacturer_id',
            'tax_percent',
            'cgst_percent',
            'sgst_percent',
            'igst_percent',
            'current_stock',
            'reorder_level',
            'description',
            'invoice_group',
            'is_serialized',
            'image',
        ];

        foreach (['listing_price', 'reseller_price', 'price_15', 'price_20', 'price_25', 'price_50', 'price_55'] as $optionalPriceColumn) {
            if (Schema::hasColumn('products', $optionalPriceColumn)) {
                $columns[] = $optionalPriceColumn;
            }
        }

        $products = Product::query()
            ->with(['unit', 'manufacturer', 'category'])
            ->where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = trim($request->q);
                $likeSearch = addcslashes($search, '\\%_');

                $q->where(function ($sub) use ($likeSearch) {
                    $sub->where('name', 'like', "%{$likeSearch}%")
                        ->orWhere('model_no', 'like', "%{$likeSearch}%")
                        ->orWhere('item_code', 'like', "%{$likeSearch}%")
                        ->orWhere('part_no', 'like', "%{$likeSearch}%")
                        ->orWhere('description', 'like', "%{$likeSearch}%");
                });
                $q->orderByRaw(
                    'CASE WHEN UPPER(model_no) = ? THEN 0 WHEN UPPER(item_code) = ? THEN 1 WHEN UPPER(name) LIKE ? THEN 2 ELSE 3 END',
                    [Str::upper($search), Str::upper($search), Str::upper($search).'%']
                );
            })
            ->orderBy('name')
            ->limit(25)
            ->get($columns)
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'model_no' => $product->model_no,
                    'item_code' => $product->item_code,
                    'part_no' => $product->part_no,
                    'hsn_code' => $product->hsn_sac_code,
                    'sales_price' => (float) $product->sales_price,
                    'listing_price' => (float) ($product->listing_price ?? $product->sales_price),
                    'mrp' => (float) ($product->mrp ?? 0),
                    'dealer_price' => (float) ($product->dealer_price ?? 0),
                    'reseller_price' => (float) ($product->reseller_price ?? 0),
                    'price_15' => (float) ($product->price_15 ?? 0),
                    'price_20' => (float) ($product->price_20 ?? 0),
                    'price_25' => (float) ($product->price_25 ?? 0),
                    'price_50' => (float) ($product->price_50 ?? 0),
                    'price_55' => (float) ($product->price_55 ?? 0),
                    'invoice_group' => $product->invoice_group,
                    'is_serialized' => (bool) $product->is_serialized,
                    'image_url' => $product->image ? asset('storage/'.$product->image) : null,
                    'enabled_price_fields' => array_keys(
                        $product->category?->enabledPriceFields() ?? ProductCategory::PRICE_FIELDS
                    ),
                    'tax_percent' => (float) $product->tax_percent,
                    'cgst_percent' => (float) $product->cgst_percent,
                    'sgst_percent' => (float) $product->sgst_percent,
                    'igst_percent' => (float) $product->igst_percent,
                    'unit_id' => $product->unit_id,
                    'unit_name' => optional($product->unit)->name,
                    'manufacturer_id' => $product->manufacturer_id,
                    'manufacturer_name' => optional($product->manufacturer)->name,
                    'current_stock' => (float) $product->current_stock,
                    'reorder_level' => (float) $product->reorder_level,
                    'description' => $product->description,
                ];
            });

        return response()->json($products);
    }

    public function checkDuplicateModel(Request $request)
    {
        $request->validate([
            'model_no' => ['required', 'string', 'max:150'],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('business_id', auth()->user()->business_id),
            ],
            'ignore_id' => ['nullable', 'integer'],
        ]);

        $modelNo = strtoupper(trim((string) $request->model_no));
        $branchId = (int) $request->branch_id;

        $exists = Product::query()
            ->where('business_id', auth()->user()->business_id)
            ->whereRaw('UPPER(TRIM(model_no)) = ?', [$modelNo])
            ->where('branch_id', $branchId)
            ->when($request->filled('ignore_id'), function ($q) use ($request) {
                $q->where('id', '!=', $request->ignore_id);
            })
            ->exists();

        return response()->json([
            'exists' => $exists,
            'message' => $exists
                ? 'A product with this Model Number already exists in the selected branch.'
                : 'Model number available.',
        ]);
    }
}
