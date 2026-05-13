<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryTrackerController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Directors')) return 'directors';
        if ($user->hasRole('Accounts')) return 'accounts';
        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';

        return 'admin';
    }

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

    protected function isRestrictedBranchRole(): bool
    {
        return !in_array($this->rolePrefix(), ['admin', 'directors', 'accounts'], true);
    }

    public function index(Request $request): View
    {
        $businessId = auth()->user()->business_id;
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        $base = Product::where('business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId));

        $summary = [
            'product_count' => (clone $base)->count(),
            'available_stock_count' => (clone $base)->where('current_stock', '>', 0)->count(),
            'stock_count' => (float) (clone $base)->sum('current_stock'),
            'stock_value' => (float) (clone $base)->selectRaw('SUM(current_stock * purchase_price) as total')->value('total'),
        ];

        $branchWise = Product::query()
            ->join('branches', 'branches.id', '=', 'products.branch_id')
            ->where('products.business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('products.branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('products.branch_id', $branchId))
            ->groupBy('branches.id', 'branches.name', 'branches.code')
            ->selectRaw('
                branches.name,
                branches.code,
                SUM(products.opening_stock) as received_qty,
                SUM(products.current_stock) as current_qty,
                SUM(products.current_stock * products.purchase_price) as stock_value
            ')
            ->orderBy('branches.name')
            ->get();

        $recentMovements = StockMovement::with(['product', 'branch'])
            ->where('business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('movement_at')
            ->limit(20)
            ->get();

        $receivedSummary = StockMovement::where('business_id', $businessId)
            ->whereIn('movement_type', ['received', 'transfer_in'])
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('qty');

        $soldSummary = StockMovement::where('business_id', $businessId)
            ->whereIn('movement_type', ['sold', 'transfer_out'])
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('qty');

        $lowStockProducts = Product::where('business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->with('branch')
            ->orderBy('current_stock')
            ->limit(20)
            ->get();

        $branches = Branch::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();

        return view('admin.inventory.tracker', compact(
            'summary',
            'branchWise',
            'recentMovements',
            'receivedSummary',
            'soldSummary',
            'lowStockProducts',
            'branches',
            'branchId'
        ));
    }
}
