<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function tablesReady(): bool
    {
        return Schema::hasTable('purchase_orders') && Schema::hasTable('purchase_order_items');
    }

    protected function branches()
    {
        return Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->orderBy('name')
            ->get();
    }

    protected function availableProducts(?int $branchId = null)
    {
        return Product::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('name')
            ->get(['id', 'branch_id', 'name', 'item_code', 'model_no', 'purchase_price', 'current_stock', 'reorder_level']);
    }

    protected function suggestedProducts(?int $branchId = null, ?string $productIds = null): Collection
    {
        $query = Product::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($productIds) {
            $ids = collect(explode(',', $productIds))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->values();

            $query->whereIn('id', $ids);
        } else {
            $query->where(function ($builder) {
                $builder->where(function ($nested) {
                    $nested->where('reorder_level', '>', 0)
                        ->whereColumn('current_stock', '<=', 'reorder_level');
                })->orWhere('current_stock', '<=', 0);
            });
        }

        return $query
            ->orderBy('name')
            ->get(['id', 'branch_id', 'name', 'item_code', 'model_no', 'purchase_price', 'current_stock', 'reorder_level'])
            ->map(function ($product) {
                $suggestedQty = max((int) $product->reorder_level - (int) $product->current_stock, 0);

                return [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'item_code' => $product->item_code,
                    'model_no' => $product->model_no,
                    'qty' => $suggestedQty > 0 ? $suggestedQty : 1,
                    'unit_cost' => (float) ($product->purchase_price ?? 0),
                    'remarks' => '',
                ];
            });
    }

    protected function nextPoNumber(): string
    {
        $count = $this->tablesReady()
            ? PurchaseOrder::query()->where('business_id', $this->businessId())->count() + 1
            : 1;

        return 'PO-' . now()->format('Ymd') . '-' . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    protected function findPurchaseOrderOrFail(string|int $purchaseOrder): PurchaseOrder
    {
        return PurchaseOrder::query()
            ->with(['branch', 'items.product', 'creator'])
            ->where('business_id', $this->businessId())
            ->findOrFail($purchaseOrder);
    }

    protected function branchProductSelectionIsValid(int $branchId, array $items): bool
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return false;
        }

        $count = Product::query()
            ->where('business_id', $this->businessId())
            ->where('branch_id', $branchId)
            ->whereIn('id', $productIds)
            ->count();

        return $count === $productIds->count();
    }

    public function index(Request $request): View
    {
        $setupRequired = !$this->tablesReady();
        $orders = collect();

        if (!$setupRequired) {
            $ordersQuery = PurchaseOrder::query()
                ->with(['branch', 'creator'])
                ->withCount('items')
                ->where('business_id', $this->businessId());

            if ($request->filled('branch_id')) {
                $ordersQuery->where('branch_id', (int) $request->branch_id);
            }

            if ($request->filled('status')) {
                $ordersQuery->where('status', $request->status);
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $ordersQuery->where(function ($builder) use ($search) {
                    $builder->where('po_number', 'like', "%{$search}%")
                        ->orWhere('vendor_name', 'like', "%{$search}%");
                });
            }

            $orders = $ordersQuery
                ->latest('po_date')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();
        }

        return view('admin.inventory.purchase-orders.index', [
            'orders' => $orders,
            'branches' => $this->branches(),
            'setupRequired' => $setupRequired,
            'filters' => [
                'branch_id' => $request->input('branch_id'),
                'status' => $request->input('status'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : null;
        $selectedItems = old('items');

        if (!$selectedItems) {
            $selectedItems = $this->suggestedProducts($branchId, $request->input('products'))->all();
        }

        if (empty($selectedItems)) {
            $selectedItems = [['product_id' => '', 'qty' => 1, 'unit_cost' => 0, 'remarks' => '']];
        }

        return view('admin.inventory.purchase-orders.create', [
            'purchaseOrder' => null,
            'poNumber' => $this->nextPoNumber(),
            'branches' => $this->branches(),
            'availableProducts' => $this->availableProducts($branchId),
            'selectedItems' => $selectedItems,
            'selectedBranchId' => old('branch_id', $branchId),
            'setupRequired' => !$this->tablesReady(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$this->tablesReady()) {
            return back()->withInput()->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'po_date' => ['required', 'date'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'ordered', 'received', 'cancelled'])],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        if (!$this->branchProductSelectionIsValid((int) $validated['branch_id'], $validated['items'])) {
            return back()->withInput()->with('error', 'Select purchase items from the chosen branch only.');
        }

        $purchaseOrder = DB::transaction(function () use ($validated) {
            $purchaseOrder = PurchaseOrder::create([
                'business_id' => $this->businessId(),
                'branch_id' => (int) $validated['branch_id'],
                'po_number' => $this->nextPoNumber(),
                'po_date' => $validated['po_date'],
                'vendor_name' => $validated['vendor_name'] ?? null,
                'status' => $validated['status'],
                'remarks' => $validated['remarks'] ?? null,
                'total_qty' => 0,
                'subtotal' => 0,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $totals = $this->syncItems($purchaseOrder, $validated['items']);

            $purchaseOrder->update([
                'total_qty' => $totals['total_qty'],
                'subtotal' => $totals['subtotal'],
            ]);

            return $purchaseOrder;
        });

        return redirect()
            ->route('admin.inventory.purchase-orders.show', $purchaseOrder->id)
            ->with('success', 'Purchase order created successfully.');
    }

    public function show(string|int $purchaseOrder): View|RedirectResponse
    {
        if (!$this->tablesReady()) {
            return redirect()->route('admin.inventory.purchase-orders.index')
                ->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        return view('admin.inventory.purchase-orders.show', [
            'purchaseOrder' => $this->findPurchaseOrderOrFail($purchaseOrder),
            'setupRequired' => false,
        ]);
    }

    public function edit(string|int $purchaseOrder): View|RedirectResponse
    {
        if (!$this->tablesReady()) {
            return redirect()->route('admin.inventory.purchase-orders.index')
                ->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        $purchaseOrderModel = $this->findPurchaseOrderOrFail($purchaseOrder);

        return view('admin.inventory.purchase-orders.create', [
            'purchaseOrder' => $purchaseOrderModel,
            'poNumber' => $purchaseOrderModel->po_number,
            'branches' => $this->branches(),
            'availableProducts' => $this->availableProducts($purchaseOrderModel->branch_id),
            'selectedItems' => old(
                'items',
                $purchaseOrderModel->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'qty' => (int) $item->qty,
                    'unit_cost' => (float) $item->unit_cost,
                    'remarks' => $item->remarks,
                ])->all()
            ),
            'selectedBranchId' => old('branch_id', $purchaseOrderModel->branch_id),
            'setupRequired' => false,
        ]);
    }

    public function update(Request $request, string|int $purchaseOrder): RedirectResponse
    {
        if (!$this->tablesReady()) {
            return redirect()->route('admin.inventory.purchase-orders.index')
                ->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'po_date' => ['required', 'date'],
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'ordered', 'received', 'cancelled'])],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        if (!$this->branchProductSelectionIsValid((int) $validated['branch_id'], $validated['items'])) {
            return back()->withInput()->with('error', 'Select purchase items from the chosen branch only.');
        }

        $purchaseOrderModel = $this->findPurchaseOrderOrFail($purchaseOrder);

        DB::transaction(function () use ($purchaseOrderModel, $validated) {
            $purchaseOrderModel->update([
                'branch_id' => (int) $validated['branch_id'],
                'po_date' => $validated['po_date'],
                'vendor_name' => $validated['vendor_name'] ?? null,
                'status' => $validated['status'],
                'remarks' => $validated['remarks'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $purchaseOrderModel->items()->delete();
            $totals = $this->syncItems($purchaseOrderModel, $validated['items']);

            $purchaseOrderModel->update([
                'total_qty' => $totals['total_qty'],
                'subtotal' => $totals['subtotal'],
            ]);
        });

        return redirect()
            ->route('admin.inventory.purchase-orders.show', $purchaseOrderModel->id)
            ->with('success', 'Purchase order updated successfully.');
    }

    public function destroy(string|int $purchaseOrder): RedirectResponse
    {
        if (!$this->tablesReady()) {
            return redirect()->route('admin.inventory.purchase-orders.index')
                ->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        $purchaseOrderModel = $this->findPurchaseOrderOrFail($purchaseOrder);
        $purchaseOrderModel->delete();

        return redirect()
            ->route('admin.inventory.purchase-orders.index')
            ->with('success', 'Purchase order deleted successfully.');
    }

    public function receive(string|int $purchaseOrder): RedirectResponse
    {
        if (!$this->tablesReady()) {
            return redirect()->route('admin.inventory.purchase-orders.index')
                ->with('error', 'Purchase order tables are not migrated yet. Please run php artisan migrate.');
        }

        $purchaseOrderModel = $this->findPurchaseOrderOrFail($purchaseOrder);

        if ($purchaseOrderModel->status === 'received') {
            return back()->with('info', 'Purchase order is already marked as received.');
        }

        DB::transaction(function () use ($purchaseOrderModel) {
            foreach ($purchaseOrderModel->items as $item) {
                $product = Product::query()
                    ->where('business_id', $this->businessId())
                    ->where('branch_id', $purchaseOrderModel->branch_id)
                    ->findOrFail($item->product_id);

                $product->current_stock = (int) ($product->current_stock ?? 0) + (int) $item->qty;
                $product->save();

                StockMovement::create([
                    'business_id' => $this->businessId(),
                    'product_id' => $product->id,
                    'branch_id' => $purchaseOrderModel->branch_id,
                    'movement_date' => now()->toDateString(),
                    'movement_at' => now(),
                    'movement_type' => 'received',
                    'qty' => (int) $item->qty,
                    'balance_qty' => (int) $product->current_stock,
                    'unit_cost' => (float) $item->unit_cost,
                    'amount' => (float) $item->amount,
                    'reference_type' => PurchaseOrder::class,
                    'reference_id' => $purchaseOrderModel->id,
                    'notes' => 'Stock received through purchase order ' . $purchaseOrderModel->po_number,
                    'created_by' => auth()->id(),
                    'performed_by' => auth()->id(),
                ]);
            }

            $purchaseOrderModel->update([
                'status' => 'received',
                'updated_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('admin.inventory.purchase-orders.show', $purchaseOrderModel->id)
            ->with('success', 'Purchase order marked as received and stock updated.');
    }

    protected function syncItems(PurchaseOrder $purchaseOrder, array $items): array
    {
        $products = Product::query()
            ->where('business_id', $this->businessId())
            ->whereIn('id', collect($items)->pluck('product_id')->all())
            ->get()
            ->keyBy('id');

        $totalQty = 0;
        $subtotal = 0;

        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);
            if (!$product) {
                continue;
            }

            $qty = (int) $item['qty'];
            $unitCost = (float) $item['unit_cost'];
            $amount = round($qty * $unitCost, 2);

            $purchaseOrder->items()->create([
                'business_id' => $this->businessId(),
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'model_no_snapshot' => $product->model_no,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'amount' => $amount,
                'remarks' => $item['remarks'] ?? null,
            ]);

            $totalQty += $qty;
            $subtotal += $amount;
        }

        return [
            'total_qty' => $totalQty,
            'subtotal' => $subtotal,
        ];
    }
}
