<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function search(Request $request)
    {
        $products = Product::query()
            ->with(['unit', 'manufacturer'])
            ->where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = trim($request->q);

                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('model_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('part_no', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(25)
            ->get([
                'id',
                'name',
                'model_no',
                'serial_no',
                'item_code',
                'part_no',
                'barcode',
                'hsn_sac_code',
                'sales_price',
                'unit_id',
                'manufacturer_id',
                'tax_percent',
                'cgst_percent',
                'sgst_percent',
                'igst_percent',
                'current_stock',
                'reorder_level',
                'description',
            ])
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'model_no' => $product->model_no,
                    'serial_no' => $product->serial_no,
                    'item_code' => $product->item_code,
                    'part_no' => $product->part_no,
                    'barcode' => $product->barcode,
                    'hsn_code' => $product->hsn_sac_code,
                    'sales_price' => (float) $product->sales_price,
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
            'ignore_id' => ['nullable', 'integer'],
        ]);

        $modelNo = strtoupper(trim($request->model_no));

        $exists = Product::query()
            ->where('business_id', auth()->user()->business_id)
            ->where('model_no', $modelNo)
            ->when($request->filled('ignore_id'), function ($q) use ($request) {
                $q->where('id', '!=', $request->ignore_id);
            })
            ->exists();

        return response()->json([
            'exists' => $exists,
            'message' => $exists
                ? 'This product is already added.'
                : 'Model number available.',
        ]);
    }
}
