<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseNeededController extends Controller
{
    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function lowStockQuery(Request $request)
    {
        $query = Product::query()
            ->with('branch')
            ->where('products.business_id', $this->businessId())
            ->where('products.status', 1)
            ->where(function ($builder) {
                $builder->where(function ($nested) {
                    $nested->where('products.reorder_level', '>', 0)
                        ->whereColumn('products.current_stock', '<=', 'products.reorder_level');
                })->orWhere('products.current_stock', '<=', 0);
            });

        if ($request->filled('branch_id')) {
            $query->where('products.branch_id', (int) $request->branch_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($builder) use ($search) {
                $builder->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.item_code', 'like', "%{$search}%")
                    ->orWhere('products.model_no', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $query = $this->lowStockQuery($request);

        $items = (clone $query)
            ->orderBy('branch_id')
            ->orderBy('current_stock')
            ->paginate(20)
            ->withQueryString();

        $summary = (clone $query)
            ->selectRaw('
                COUNT(*) as total_items,
                SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END) as out_of_stock_items,
                COALESCE(SUM(CASE WHEN reorder_level > current_stock THEN reorder_level - current_stock ELSE 0 END), 0) as suggested_qty,
                COALESCE(SUM(CASE WHEN reorder_level > current_stock THEN (reorder_level - current_stock) * COALESCE(purchase_price, 0) ELSE 0 END), 0) as estimated_cost
            ')
            ->first();

        $branchWise = (clone $query)
            ->leftJoin('branches', 'branches.id', '=', 'products.branch_id')
            ->select(
                'branches.name as branch_name',
                'products.branch_id',
                DB::raw('COUNT(products.id) as total_items'),
                DB::raw('SUM(CASE WHEN products.current_stock <= 0 THEN 1 ELSE 0 END) as out_of_stock_items'),
                DB::raw('COALESCE(SUM(CASE WHEN products.reorder_level > products.current_stock THEN products.reorder_level - products.current_stock ELSE 0 END), 0) as suggested_qty')
            )
            ->groupBy('products.branch_id', 'branches.name')
            ->orderBy('branches.name')
            ->get();

        $branches = Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        return view('admin.inventory.purchase-needed.index', [
            'items' => $items,
            'summary' => $summary,
            'branchWise' => $branchWise,
            'branches' => $branches,
            'filters' => [
                'branch_id' => $request->input('branch_id'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    public function generatePo(Request $request): RedirectResponse
    {
        $productIds = collect($request->input('items', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return back()->with('error', 'Select at least one low-stock product to generate a purchase order.');
        }

        $products = Product::query()
            ->where('business_id', $this->businessId())
            ->whereIn('id', $productIds)
            ->get(['id', 'branch_id']);

        if ($products->pluck('branch_id')->filter()->unique()->count() > 1) {
            return back()->with('error', 'Please select products from the same branch for one purchase order.');
        }

        return redirect()->route('admin.inventory.purchase-orders.create', [
            'branch_id' => $products->pluck('branch_id')->filter()->first() ?: $request->input('branch_id'),
            'products' => $productIds->implode(','),
        ]);
    }
}
