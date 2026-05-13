<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductBranchStock;
use Illuminate\Support\Facades\DB;

class InventoryTrackerController extends Controller
{
    public function index()
    {
        $businessId = auth()->user()->business_id;

        $summary = [
            'product_count' => Product::where('business_id', $businessId)->count(),
            'stock_count' => (float) ProductBranchStock::where('business_id', $businessId)->sum('closing_qty'),
            'stock_value' => (float) ProductBranchStock::where('business_id', $businessId)->sum('closing_value'),
            'manufacturer_count' => Product::where('business_id', $businessId)->whereNotNull('manufacturer_id')->distinct('manufacturer_id')->count('manufacturer_id'),
            'vendor_count' => Product::where('business_id', $businessId)->whereNotNull('preferred_vendor')->where('preferred_vendor', '!=', '')->distinct('preferred_vendor')->count('preferred_vendor'),
            'available_stock_count' => ProductBranchStock::where('business_id', $businessId)->where('closing_qty', '>', 0)->distinct('product_id')->count('product_id'),
            'active_count' => Product::where('business_id', $businessId)->where('status', 1)->count(),
            'inactive_count' => Product::where('business_id', $businessId)->where('status', 0)->count(),
        ];

        $salesStats = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoices.business_id', $businessId)
            ->selectRaw('COUNT(DISTINCT invoice_items.product_id) as sold_product_count, SUM(invoice_items.qty) as sold_qty, SUM(invoice_items.line_total) as total_income')
            ->first();

        $branchWise = ProductBranchStock::query()
            ->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')
            ->where('product_branch_stocks.business_id', $businessId)
            ->groupBy('branches.id', 'branches.name', 'branches.branch_type')
            ->selectRaw('branches.name, branches.branch_type, SUM(product_branch_stocks.opening_qty) as opening_qty, SUM(product_branch_stocks.closing_qty) as closing_qty, SUM(product_branch_stocks.closing_value) as closing_value, SUM(product_branch_stocks.display_qty) as display_qty, SUM(product_branch_stocks.spares_qty) as spares_qty')
            ->orderBy('branches.name')
            ->get();

        $locationTypeSummary = Branch::query()
            ->leftJoin('product_branch_stocks', 'product_branch_stocks.branch_id', '=', 'branches.id')
            ->where('branches.business_id', $businessId)
            ->groupBy('branches.branch_type')
            ->selectRaw('branches.branch_type, SUM(product_branch_stocks.closing_qty) as total_qty, SUM(product_branch_stocks.closing_value) as total_value')
            ->get();

        $highMovingProducts = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->where('invoices.business_id', $businessId)
            ->whereNotNull('invoice_items.product_id')
            ->groupBy('invoice_items.product_id', 'products.name', 'products.model_no')
            ->selectRaw('invoice_items.product_id, products.name, products.model_no, SUM(invoice_items.qty) as total_qty, SUM(invoice_items.line_total) as total_income')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $lowStockProducts = ProductBranchStock::query()
            ->join('products', 'products.id', '=', 'product_branch_stocks.product_id')
            ->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')
            ->where('product_branch_stocks.business_id', $businessId)
            ->whereColumn('product_branch_stocks.closing_qty', '<=', 'products.reorder_level')
            ->orderBy('product_branch_stocks.closing_qty')
            ->limit(10)
            ->get([
                'products.id',
                'products.name',
                'products.model_no',
                'products.reorder_level',
                'product_branch_stocks.closing_qty as current_stock',
                'branches.name as branch_name',
            ]);

        return view('admin.inventory.tracker', compact(
            'summary',
            'salesStats',
            'branchWise',
            'locationTypeSummary',
            'highMovingProducts',
            'lowStockProducts'
        ));
    }
}
