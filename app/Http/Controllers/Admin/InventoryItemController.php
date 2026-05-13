<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class InventoryItemController extends Controller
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

        if (!empty(auth()->user()->default_branch_id)) {
            return (int) auth()->user()->default_branch_id;
        }

        return Branch::where('business_id', $this->businessId())->orderBy('id')->value('id');
    }

    protected function isRestrictedBranchRole(): bool
    {
        return !in_array($this->rolePrefix(), ['admin', 'directors', 'accounts'], true);
    }

    protected function routeParams(array $extra = []): array
    {
        if ($this->rolePrefix() === 'admin') {
            return $extra;
        }

        return array_merge(['branch' => $this->activeBranchId()], $extra);
    }

    protected function visibleBranches()
    {
        $branches = Branch::where('business_id', $this->businessId())
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        if ($this->isRestrictedBranchRole()) {
            $branches = $branches->where('id', $this->activeBranchId())->values();
        }

        return $branches;
    }

    public function index(Request $request): View
    {
        $businessId = $this->businessId();
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        $query = Product::query()
            ->with(['category', 'brand', 'manufacturer', 'unit', 'branch'])
            ->where('business_id', $businessId);

        $summaryBase = Product::where('business_id', $businessId)
    ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
    ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId));

        if ($this->isRestrictedBranchRole()) {
            $query->where('branch_id', $this->activeBranchId());
            $branchId = $this->activeBranchId();
        } elseif ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('model_no', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('hsn_sac_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->category_id;
            $query->where('category_id', $categoryId);
            $summaryBase->where('category_id', $categoryId);
        }

        if ($request->filled('stock_status')) {
            $status = $request->stock_status;

            if ($status === 'out_of_stock') {
                $query->where('current_stock', '<=', 0);
            } elseif ($status === 'low_stock') {
                $query->where('current_stock', '>', 0)
                    ->whereColumn('current_stock', '<=', 'reorder_level');
            } elseif ($status === 'available') {
                $query->where('current_stock', '>', 0);
            }
        }

        $items = $query->orderBy('name')->paginate(20)->withQueryString();

        $branches = Branch::where('business_id', $businessId)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
        $categories = ProductCategory::where('business_id', $businessId)
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $summaryBase = Product::where('business_id', $businessId)
            ->when($this->isRestrictedBranchRole(), fn ($q) => $q->where('branch_id', $this->activeBranchId()))
            ->when(!$this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId));

        if ($request->filled('category_id')) {
            $summaryBase->where('category_id', (int) $request->category_id);
        }

        $summary = [
            'total_products' => (clone $summaryBase)->count(),
            'total_stock' => (float) (clone $summaryBase)->sum('current_stock'),
            'total_value' => (float) (clone $summaryBase)->selectRaw('SUM(current_stock * purchase_price) as total')->value('total'),
            'low_stock_count' => (clone $summaryBase)->whereColumn('current_stock', '<=', 'reorder_level')->count(),
        ];

        return view('admin.inventory.index', compact('items', 'branches', 'categories', 'summary', 'branchId'));
    }

    public function create(): View
    {
        $businessId = $this->businessId();

        $branches = $this->visibleBranches();
        $categories = ProductCategory::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $brands = Brand::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $manufacturers = Manufacturer::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $units = Unit::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();

        return view('admin.inventory.create', compact(
            'branches',
            'categories',
            'brands',
            'manufacturers',
            'units'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'model_no' => ['required', 'string', 'max:255'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'sales_price' => ['nullable', 'numeric', 'min:0'],
            'dealer_price' => ['nullable', 'numeric', 'min:0'],
            'received_stock' => ['nullable', 'integer', 'min:0'],
            'current_stock' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        DB::transaction(function () use ($request) {
            $branchId = $this->isRestrictedBranchRole()
                ? (int) $this->activeBranchId()
                : (int) $request->branch_id;

            $receivedStock = (int) ($request->received_stock ?? 0);
            $currentStock = $receivedStock;
            $purchasePrice = (float) ($request->purchase_price ?? 0);
            $sellingPrice = (float) ($request->sales_price ?? $request->mrp ?? 0);
            $dealerPrice = (float) ($request->dealer_price ?? 0);
            $imagePath = $request->hasFile('image')
                ? $request->file('image')->store('products', 'public')
                : null;

            $product = Product::create([
                'business_id' => $this->businessId(),
                'branch_id' => $branchId,
                'name' => Str::upper($request->name),
                'type' => 'goods',
                'item_type' => 'single',
                'item_code' => $request->item_code,
                'sku' => $request->sku,
                'barcode' => $request->barcode,
                'model_no' => strtoupper((string) $request->model_no),
                'serial_no' => $request->serial_no,
                'part_no' => $request->part_no,
                'hsn_sac_code' => $request->hsn_sac_code,
                'purchase_price' => $purchasePrice,
                'dealer_price' => $dealerPrice,
                'sales_price' => $sellingPrice,
                'mrp' => $sellingPrice,
                'image' => $imagePath,
                'preferred_vendor' => $request->preferred_vendor,
                'tax_preference' => 'Taxable',
                'tax_percent' => (float) ($request->tax_percent ?? 0),
                'opening_stock' => $receivedStock,
                'current_stock' => $currentStock,
                'reorder_level' => (int) ($request->reorder_level ?? 0),
                'returnable_item' => $request->boolean('returnable_item'),
                'track_inventory' => $request->boolean('track_inventory', true),
                'is_serialized' => $request->boolean('is_serialized'),
                'description' => $request->description,
                'status' => $request->boolean('status', true),
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'manufacturer_id' => $request->manufacturer_id,
                'unit_id' => $request->unit_id,
                'created_by' => auth()->id(),
            ]);

            if ($receivedStock > 0 || $currentStock > 0) {
                StockMovement::create([
                    'business_id' => $this->businessId(),
                    'product_id' => $product->id,
                    'branch_id' => $branchId,
                    'movement_date' => now()->toDateString(),
                    'movement_at' => now(),
                    'movement_type' => 'received',
                    'qty' => $receivedStock,
                    'balance_qty' => $currentStock,
                    'unit_cost' => $purchasePrice,
                    'amount' => round($receivedStock * $purchasePrice, 2),
                    'reference_type' => 'product_create',
                    'reference_id' => $product->id,
                    'notes' => 'Initial stock received',
                    'created_by' => auth()->id(),
                    'performed_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route($this->rolePrefix() . '.inventory.items.index', $this->routeParams())
            ->with('success', 'Inventory item created successfully.');
    }

    public function show(Product $item): View
    {
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $movements = StockMovement::where('product_id', $item->id)
            ->where('business_id', $this->businessId())
            ->latest('movement_at')
            ->limit(20)
            ->get();

        return view('admin.inventory.show', compact('item', 'movements'));
    }

    public function edit(Product $item): View
    {
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $businessId = $this->businessId();

        $branches = $this->visibleBranches();
        $categories = ProductCategory::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $brands = Brand::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $manufacturers = Manufacturer::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();
        $units = Unit::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();

        return view('admin.inventory.edit', compact(
            'item',
            'branches',
            'categories',
            'brands',
            'manufacturers',
            'units'
        ));
    }

    public function update(Request $request, Product $item): RedirectResponse
        {
            abort_if((int) $item->business_id !== $this->businessId(), 403);

            if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
                abort(403);
            }

            $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'model_no' => ['required', 'string', 'max:255'],
                'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
                'purchase_price' => ['nullable', 'numeric', 'min:0'],
                'sales_price' => ['nullable', 'numeric', 'min:0'],
                'dealer_price' => ['nullable', 'numeric', 'min:0'],
                'received_stock' => ['nullable', 'integer', 'min:0'],
                'current_stock' => ['nullable', 'integer', 'min:0'],
                'reorder_level' => ['nullable', 'integer', 'min:0'],
                'image' => ['nullable', 'image', 'max:5120'],
                'remove_image' => ['nullable', 'boolean'],
            ]);

            DB::transaction(function () use ($request, $item) {
                $oldCurrentStock = (int) ($item->current_stock ?? 0);
                $oldReceivedStock = (int) ($item->opening_stock ?? 0);

                $branchId = $this->isRestrictedBranchRole()
                    ? (int) $this->activeBranchId()
                    : (int) ($request->branch_id ?: $item->branch_id ?: $this->activeBranchId());

                $receivedStock = (int) ($request->received_stock ?? $oldReceivedStock);
                $purchasePrice = (float) ($request->purchase_price ?? 0);
                $sellingPrice = (float) ($request->sales_price ?? $request->mrp ?? 0);
                $dealerPrice = (float) ($request->dealer_price ?? 0);
                $imagePath = $item->image;

                if ($request->boolean('remove_image') && $imagePath) {
                    Storage::disk('public')->delete($imagePath);
                    $imagePath = null;
                }

                if ($request->hasFile('image')) {
                    if ($imagePath) {
                        Storage::disk('public')->delete($imagePath);
                    }

                    $imagePath = $request->file('image')->store('products', 'public');
                }

                // If current_stock is not explicitly changed, auto-set it same as received stock
                $requestCurrentStock = $request->input('current_stock');

                if ($requestCurrentStock === null || $requestCurrentStock === '' || (int) $requestCurrentStock === $oldCurrentStock) {
                    $currentStock = $receivedStock;
                } else {
                    $currentStock = (int) $requestCurrentStock;
                }

                $item->update([
                    'branch_id' => $branchId,
                    'name' => Str::upper($request->name),
                    'item_code' => $request->item_code,
                    'sku' => $request->sku,
                    'barcode' => $request->barcode,
                    'model_no' => strtoupper((string) $request->model_no),
                    'serial_no' => $request->serial_no,
                    'part_no' => $request->part_no,
                    'hsn_sac_code' => $request->hsn_sac_code,
                    'purchase_price' => $purchasePrice,
                    'dealer_price' => $dealerPrice,
                    'sales_price' => $sellingPrice,
                    'mrp' => $sellingPrice,
                    'image' => $imagePath,
                    'preferred_vendor' => $request->preferred_vendor,
                    'tax_preference' => 'Taxable',
                    'tax_percent' => (float) ($request->tax_percent ?? 0),
                    'opening_stock' => $receivedStock,
                    'current_stock' => $currentStock,
                    'reorder_level' => (int) ($request->reorder_level ?? 0),
                    'returnable_item' => $request->boolean('returnable_item'),
                    'track_inventory' => $request->boolean('track_inventory', true),
                    'is_serialized' => $request->boolean('is_serialized'),
                    'description' => $request->description,
                    'status' => $request->boolean('status', true),
                    'category_id' => $request->category_id,
                    'brand_id' => $request->brand_id,
                    'manufacturer_id' => $request->manufacturer_id,
                    'unit_id' => $request->unit_id,
                ]);

                if ($oldCurrentStock !== $currentStock) {
                    $diff = $currentStock - $oldCurrentStock;

                    StockMovement::create([
                        'business_id' => $this->businessId(),
                        'product_id' => $item->id,
                        'branch_id' => $branchId,
                        'movement_date' => now()->toDateString(),
                        'movement_at' => now(),
                        'movement_type' => $diff >= 0 ? 'adjustment_in' : 'adjustment_out',
                        'qty' => abs($diff),
                        'balance_qty' => $currentStock,
                        'unit_cost' => $purchasePrice,
                        'amount' => round(abs($diff) * $purchasePrice, 2),
                        'reference_type' => 'product_update',
                        'reference_id' => $item->id,
                        'notes' => 'Stock corrected in product edit',
                        'created_by' => auth()->id(),
                        'performed_by' => auth()->id(),
                    ]);
                }
            });

            return redirect()
                ->route($this->rolePrefix() . '.inventory.items.index', $this->routeParams())
                ->with('success', 'Inventory item updated successfully.');
        }

    public function destroy(Product $item): RedirectResponse
    {
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        if ($item->image) {
            Storage::disk('public')->delete($item->image);
        }

        StockMovement::where('product_id', $item->id)->delete();
        $item->delete();

        return redirect()
            ->route($this->rolePrefix() . '.inventory.items.index', $this->routeParams())
            ->with('success', 'Inventory item deleted successfully.');
    }

    public function toggleStatus(Product $item): RedirectResponse
    {
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $item->update(['status' => !$item->status]);

        return back()->with('success', 'Status updated successfully.');
    }

    public function exportExcel()
    {
        abort(501, 'Export Excel can be added next.');
    }
}
