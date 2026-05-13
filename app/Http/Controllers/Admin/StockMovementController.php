<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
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

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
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
        $businessId = $this->businessId();
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        $query = StockMovement::query()
            ->with(['branch', 'fromBranch', 'toBranch', 'product', 'performer'])
            ->where('business_id', $businessId);

        if ($this->isRestrictedBranchRole()) {
            $query->where('branch_id', $this->activeBranchId());
        } elseif ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->product_id);
        }

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('movement_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('movement_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($p) use ($search) {
                        $p->where('name', 'like', "%{$search}%")
                          ->orWhere('sku', 'like', "%{$search}%")
                          ->orWhere('model_no', 'like', "%{$search}%");
                    });
            });
        }

        $movements = $query->orderByDesc('movement_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $branches = Branch::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $products = Product::where('business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'model_no']);

        $movementTypes = [
            'received',
            'sold',
            'transfer_in',
            'transfer_out',
            'adjustment_in',
            'adjustment_out',
        ];

        return view('admin.inventory.movements.index', compact(
            'movements',
            'branches',
            'products',
            'movementTypes'
        ));
    }
}
