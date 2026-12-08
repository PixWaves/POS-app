<?php

namespace App\Http\Controllers\Admin;

use App\Exports\InventoryItemsExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\ProductItemCodeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class InventoryItemController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Directors')) {
            return 'directors';
        }
        if ($user->hasRole('Accounts')) {
            return 'accounts';
        }
        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }
        if ($user->hasRole('Billing')) {
            return 'billing';
        }
        if ($user->hasRole('Sales')) {
            return 'sales';
        }

        return 'admin';
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function resolveItem(
        Product|Branch|string|int $item,
        Product|string|int|null $nestedItem = null
    ): Product {
        if ($item instanceof Product) {
            return $item;
        }

        if ($nestedItem instanceof Product) {
            return $nestedItem;
        }

        $id = $nestedItem ?: $item;

        return Product::query()->findOrFail((int) $id);
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');

            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        $user = auth()->user();
        if ($user) {
            return $user->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
        }

        return Branch::where('business_id', $this->businessId())->orderBy('id')->value('id');
    }

    protected function isRestrictedBranchRole(): bool
    {
        return ! in_array($this->rolePrefix(), ['admin', 'directors', 'accounts'], true);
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
            ->when(! $this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId));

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
                    ->orWhere('model_no', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('hsn_sac_code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
            $query->orderByRaw(
                'CASE WHEN UPPER(model_no) = ? THEN 0 WHEN UPPER(item_code) = ? THEN 1 WHEN UPPER(name) LIKE ? THEN 2 ELSE 3 END',
                [Str::upper($search), Str::upper($search), Str::upper($search).'%']
            );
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
                    ->where(function ($q) {
                        $q->whereColumn('current_stock', '<=', 'reorder_level')
                            ->orWhere('current_stock', '<=', 3);
                    });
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
            ->when(! $this->isRestrictedBranchRole() && $branchId, fn ($q) => $q->where('branch_id', $branchId));

        if ($request->filled('category_id')) {
            $summaryBase->where('category_id', (int) $request->category_id);
        }

        $summary = [
            'total_products' => (clone $summaryBase)->count(),
            'total_stock' => (float) (clone $summaryBase)->sum('current_stock'),
            'total_value' => (float) (clone $summaryBase)->selectRaw('SUM(current_stock * purchase_price) as total')->value('total'),
            'low_stock_count' => (clone $summaryBase)
                ->where('current_stock', '>', 0)
                ->where(function ($q) {
                    $q->whereColumn('current_stock', '<=', 'reorder_level')
                        ->orWhere('current_stock', '<=', 3);
                })
                ->count(),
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
        $request->merge(['model_no' => Str::upper(trim((string) $request->model_no))]);

        $branchId = $this->isRestrictedBranchRole()
            ? (int) $this->activeBranchId()
            : (int) $request->branch_id;

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'model_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'model_no')
                    ->where(fn ($query) => $query
                        ->where('business_id', $this->businessId())
                        ->where('branch_id', $branchId)
                    ),
            ],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('business_id', $this->businessId()),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('product_categories', 'id')->where('business_id', $this->businessId()),
            ],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'listing_price' => ['nullable', 'numeric', 'min:0'],
            'sales_price' => ['nullable', 'numeric', 'min:0'],
            'dealer_price' => ['nullable', 'numeric', 'min:0'],
            'price_15' => ['nullable', 'numeric', 'min:0'],
            'price_20' => ['nullable', 'numeric', 'min:0'],
            'price_25' => ['nullable', 'numeric', 'min:0'],
            'price_30' => ['nullable', 'numeric', 'min:0'],
            'price_40' => ['nullable', 'numeric', 'min:0'],
            'price_50' => ['nullable', 'numeric', 'min:0'],
            'price_55' => ['nullable', 'numeric', 'min:0'],
            'invoice_group' => ['required', Rule::in(['domestic', 'professional'])],
            ...(Schema::hasColumn('products', 'reseller_price') ? ['reseller_price' => ['nullable', 'numeric', 'min:0']] : []),
            'received_stock' => ['nullable', 'integer', 'min:0'],
            'current_stock' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
        ], [
            'model_no.unique' => 'A product with this Model Number already exists in the selected branch.',
        ]);

        $category = $this->categoryFromRequest($request);

        try {
            DB::transaction(function () use ($request, $category, $branchId) {

                $receivedStock = (int) ($request->received_stock ?? 0);
                $currentStock = $receivedStock;
                $prices = $this->priceValuesForCategory($request, $category);
                $purchasePrice = (float) $prices['purchase_price'];
                $persistablePrices = $this->persistablePriceValues($prices);
                $imagePath = $request->hasFile('image')
                    ? $request->file('image')->store('products', 'public')
                    : null;

                $product = Product::create([
                    'business_id' => $this->businessId(),
                    'branch_id' => $branchId,
                    'name' => Str::upper($request->name),
                    'type' => 'goods',
                    'item_type' => 'single',
                    'item_code' => app(ProductItemCodeService::class)->generate($this->businessId(), $branchId),
                    'sku' => null,
                    'barcode' => null,
                    'model_no' => strtoupper((string) $request->model_no),
                    'serial_no' => $request->serial_no,
                    'part_no' => $request->part_no,
                    'hsn_sac_code' => $request->hsn_sac_code,
                    ...$persistablePrices,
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
                    'invoice_group' => $request->invoice_group,
                    'description' => $request->description,
                    'status' => $request->boolean('status', true),
                    'category_id' => $category?->id,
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

                ProductBranchStock::updateOrCreate(
                    [
                        'business_id' => $this->businessId(),
                        'product_id' => $product->id,
                        'branch_id' => $branchId,
                    ],
                    [
                        'opening_qty' => $receivedStock,
                        'opening_value' => round($receivedStock * $purchasePrice, 2),
                        'closing_qty' => $currentStock,
                        'closing_value' => round($currentStock * $purchasePrice, 2),
                        'updated_by' => auth()->id(),
                        'last_movement_at' => now(),
                    ]
                );
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->with('warning', 'A product with this Model Number already exists in the selected branch.');
            }

            throw $exception;
        }

        return redirect()
            ->route($this->rolePrefix().'.inventory.items.index', $this->routeParams())
            ->with('success', 'Inventory item created successfully.');
    }

    public function show(Product|Branch|string|int $item, Product|string|int|null $nestedItem = null): View
    {
        $item = $this->resolveItem($item, $nestedItem);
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

    public function edit(Product|Branch|string|int $item, Product|string|int|null $nestedItem = null): View
    {
        $item = $this->resolveItem($item, $nestedItem);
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

    public function update(Request $request, Product|Branch|string|int $item, Product|string|int|null $nestedItem = null): RedirectResponse
    {
        $item = $this->resolveItem($item, $nestedItem);
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $request->merge(['model_no' => Str::upper(trim((string) $request->model_no))]);

        $branchId = $this->isRestrictedBranchRole()
            ? (int) $this->activeBranchId()
            : (int) ($request->branch_id ?: $item->branch_id ?: $this->activeBranchId());

        $modelChanged = Str::upper(trim((string) $item->model_no)) !== (string) $request->model_no;
        $branchChanged = (int) ($item->branch_id ?? 0) !== $branchId;

        $modelNumberRules = ['required', 'string', 'max:255'];
        if ($modelChanged || $branchChanged) {
            $modelNumberRules[] = Rule::unique('products', 'model_no')
                ->ignore($item->id)
                ->where(fn ($query) => $query
                    ->where('business_id', $this->businessId())
                    ->where('branch_id', $branchId)
                );
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'model_no' => $modelNumberRules,
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('business_id', $this->businessId()),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('product_categories', 'id')->where('business_id', $this->businessId()),
            ],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'listing_price' => ['nullable', 'numeric', 'min:0'],
            'sales_price' => ['nullable', 'numeric', 'min:0'],
            'dealer_price' => ['nullable', 'numeric', 'min:0'],
            'price_15' => ['nullable', 'numeric', 'min:0'],
            'price_20' => ['nullable', 'numeric', 'min:0'],
            'price_25' => ['nullable', 'numeric', 'min:0'],
            'price_30' => ['nullable', 'numeric', 'min:0'],
            'price_40' => ['nullable', 'numeric', 'min:0'],
            'price_50' => ['nullable', 'numeric', 'min:0'],
            'price_55' => ['nullable', 'numeric', 'min:0'],
            'invoice_group' => ['required', Rule::in(['domestic', 'professional'])],
            ...(Schema::hasColumn('products', 'reseller_price') ? ['reseller_price' => ['nullable', 'numeric', 'min:0']] : []),
            'received_stock' => ['nullable', 'integer', 'min:0'],
            'current_stock' => ['nullable', 'integer', 'min:0'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'model_no.unique' => 'A product with this Model Number already exists in the selected branch.',
        ]);

        $category = $this->categoryFromRequest($request);

        try {
            DB::transaction(function () use ($request, $item, $category, $branchId) {
                $oldCurrentStock = (int) ($item->current_stock ?? 0);
                $oldReceivedStock = (int) ($item->opening_stock ?? 0);

                $receivedStock = (int) ($request->received_stock ?? $oldReceivedStock);
                $prices = $this->priceValuesForCategory($request, $category, $item);
                $purchasePrice = (float) $prices['purchase_price'];
                $persistablePrices = $this->persistablePriceValues($prices);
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

                $requestCurrentStock = $request->input('current_stock');
                $currentStock = ($requestCurrentStock === null || $requestCurrentStock === '')
                    ? $oldCurrentStock
                    : (int) $requestCurrentStock;

                $item->update([
                    'branch_id' => $branchId,
                    'name' => Str::upper($request->name),
                    'item_code' => $item->item_code ?: app(ProductItemCodeService::class)->generate($this->businessId(), $branchId),
                    'sku' => null,
                    'barcode' => null,
                    'model_no' => strtoupper((string) $request->model_no),
                    'serial_no' => $request->serial_no,
                    'part_no' => $request->part_no,
                    'hsn_sac_code' => $request->hsn_sac_code,
                    ...$persistablePrices,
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
                    'invoice_group' => $request->invoice_group,
                    'description' => $request->description,
                    'status' => $request->boolean('status', true),
                    'category_id' => $category?->id,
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

                ProductBranchStock::updateOrCreate(
                    [
                        'business_id' => $this->businessId(),
                        'product_id' => $item->id,
                        'branch_id' => $branchId,
                    ],
                    [
                        'opening_qty' => $receivedStock,
                        'opening_value' => round($receivedStock * $purchasePrice, 2),
                        'closing_qty' => $currentStock,
                        'closing_value' => round($currentStock * $purchasePrice, 2),
                        'updated_by' => auth()->id(),
                        'last_movement_at' => now(),
                    ]
                );
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->with('warning', 'A product with this Model Number already exists in the selected branch.');
            }

            throw $exception;
        }

        return redirect()
            ->route($this->rolePrefix().'.inventory.items.index', $this->routeParams())
            ->with('success', 'Inventory item updated successfully.');
    }

    public function destroy(Product|Branch|string|int $item, Product|string|int|null $nestedItem = null): RedirectResponse
    {
        $item = $this->resolveItem($item, $nestedItem);
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $hasTransferHistory = DB::table('stock_transfer_items')
            ->where('product_id', $item->id)
            ->exists();

        if ($hasTransferHistory) {
            $item->update(['status' => false]);

            return redirect()
                ->route($this->rolePrefix().'.inventory.items.index', $this->routeParams())
                ->with('warning', 'Product has stock transfer history, so it was marked inactive instead of deleted.');
        }

        try {
            if ($item->image) {
                Storage::disk('public')->delete($item->image);
            }

            ProductBranchStock::where('product_id', $item->id)->delete();
            StockMovement::where('product_id', $item->id)->delete();
            $item->delete();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $item->update(['status' => false]);

            return redirect()
                ->route($this->rolePrefix().'.inventory.items.index', $this->routeParams())
                ->with('warning', 'Product is used in other records, so it was marked inactive instead of deleted.');
        }

        return redirect()
            ->route($this->rolePrefix().'.inventory.items.index', $this->routeParams())
            ->with('success', 'Inventory item deleted successfully.');
    }

    public function toggleStatus(Product|Branch|string|int $item, Product|string|int|null $nestedItem = null): RedirectResponse
    {
        $item = $this->resolveItem($item, $nestedItem);
        abort_if((int) $item->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole() && (int) $item->branch_id !== (int) $this->activeBranchId()) {
            abort(403);
        }

        $item->update(['status' => ! $item->status]);

        return back()->with('success', 'Status updated successfully.');
    }

    protected function categoryFromRequest(Request $request): ?ProductCategory
    {
        if (! $request->filled('category_id')) {
            return null;
        }

        return ProductCategory::query()
            ->where('business_id', $this->businessId())
            ->findOrFail((int) $request->category_id);
    }

    protected function priceValuesForCategory(
        Request $request,
        ?ProductCategory $category,
        ?Product $existing = null
    ): array {
        $values = [];

        foreach (array_keys(ProductCategory::PRICE_FIELDS) as $field) {
            $requestField = $field;

            // sales_price was the legacy name for listing price.
            $submitted = $field === 'listing_price'
                ? $request->input('listing_price', $request->input('sales_price'))
                : $request->input($requestField);

            // Price-category visibility must never discard a legitimate value.
            // Preserve the current value only when the field was not submitted.
            $values[$field] = ($submitted === null || $submitted === '')
                ? (float) ($existing?->getAttribute($field) ?? 0)
                : round(max(0, (float) $submitted), 2);
        }

        // Keep legacy invoice and reporting code compatible while listing_price
        // becomes the user-facing field.
        $values['sales_price'] = $values['listing_price'];

        $purchase = $values['purchase_price'];
        foreach ([15, 20, 25] as $percent) {
            $field = 'price_'.$percent;
            if (($values[$field] ?? 0) <= 0 && $purchase > 0) {
                $values[$field] = round($purchase * (1 + ($percent / 100)), 2);
            }
        }
        if ($values['listing_price'] <= 0 && $purchase > 0) {
            $values['listing_price'] = round($purchase * 1.30, 2);
            $values['sales_price'] = $values['listing_price'];
        }
        if ($values['mrp'] <= 0 && $purchase > 0) {
            $values['mrp'] = round($purchase * 1.30, 2);
        }
        $mrp = $values['mrp'] ?? 0;
        foreach ([50, 55] as $percent) {
            $field = 'price_'.$percent;
            if (($values[$field] ?? 0) <= 0 && $mrp > 0) {
                $values[$field] = round($mrp * ($percent / 100), 2);
            }
        }

        return $values;
    }

    /**
     * Keep product create/update available during a rolling deployment where
     * application code may be released just before optional price columns.
     */
    protected function persistablePriceValues(array $prices): array
    {
        static $productColumns;

        $productColumns ??= array_fill_keys(Schema::getColumnListing('products'), true);

        return array_intersect_key($prices, $productColumns);
    }

    public function exportExcel(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        if ($this->isRestrictedBranchRole()) {
            $branchId = $this->activeBranchId();
        }

        $categoryName = null;
        $categoryId = $request->filled('category_id') ? (int) $request->category_id : null;

        if ($categoryId) {
            $categoryName = ProductCategory::where('business_id', $this->businessId())
                ->whereKey($categoryId)
                ->value('name');
        }

        $fileCategory = $categoryName ? Str::slug($categoryName) : 'all-categories';
        $fileName = 'inventory-items-'.$fileCategory.'-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new InventoryItemsExport(
                $this->businessId(),
                $branchId,
                $categoryId,
                $request->filled('stock_status') ? (string) $request->stock_status : null,
                $request->filled('search') ? trim((string) $request->search) : null,
                $this->isRestrictedBranchRole()
            ),
            $fileName
        );
    }
}
