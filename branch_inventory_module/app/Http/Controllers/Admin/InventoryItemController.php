<?php

namespace App\Http\Controllers\Admin;

use App\Exports\InventoryBranchReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Models\AccountLedger;
use App\Models\Brand;
use App\Models\Branch;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\StockMovement;
use App\Models\TaxRate;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class InventoryItemController extends Controller
{
    protected function rolePrefix(): string
    {
        if (auth()->user()->hasRole('Billing')) {
            return 'billing';
        }

        if (auth()->user()->hasRole('Sales')) {
            return 'sales';
        }

        if (auth()->user()->hasRole('Store Manager')) {
            return 'store-manager';
        }

        return 'admin';
    }

    protected function ensureDefaultBranches(int $businessId): void
    {
        $defaults = [
            ['name' => 'Chennai Showroom', 'code' => 'CHN_SHOWROOM', 'city' => 'Chennai', 'branch_type' => 'showroom'],
            ['name' => 'Chennai Warehouse', 'code' => 'CHN_WAREHOUSE', 'city' => 'Chennai', 'branch_type' => 'warehouse'],
            ['name' => 'Chennai Spares', 'code' => 'CHN_SPARES', 'city' => 'Chennai', 'branch_type' => 'spares'],
            ['name' => 'Coimbatore Showroom', 'code' => 'CBE_SHOWROOM', 'city' => 'Coimbatore', 'branch_type' => 'showroom'],
            ['name' => 'Coimbatore Warehouse', 'code' => 'CBE_WAREHOUSE', 'city' => 'Coimbatore', 'branch_type' => 'warehouse'],
            ['name' => 'Coimbatore Spares', 'code' => 'CBE_SPARES', 'city' => 'Coimbatore', 'branch_type' => 'spares'],
        ];

        foreach ($defaults as $branch) {
            Branch::firstOrCreate(
                ['business_id' => $businessId, 'code' => $branch['code']],
                $branch + ['status' => true]
            );
        }
    }

    protected function masters(): array
    {
        $businessId = auth()->user()->business_id;
        $this->ensureDefaultBranches($businessId);

        return [
            'categories' => ProductCategory::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'brands' => Brand::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'manufacturers' => Manufacturer::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'units' => Unit::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'salesAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'sales')->where('status', true)->orderBy('name')->get(),
            'purchaseAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'cogs')->where('status', true)->orderBy('name')->get(),
            'inventoryAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'inventory')->where('status', true)->orderBy('name')->get(),
            'taxRates' => TaxRate::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'branches' => Branch::where('business_id', $businessId)->where('status', true)->orderBy('city')->orderBy('branch_type')->get(),
        ];
    }

    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $this->ensureDefaultBranches($businessId);

        $search = trim((string) $request->get('search'));
        $status = $request->get('status');
        $branchId = $request->integer('branch_id') ?: null;

        $items = Product::query()
            ->with(['category', 'brand', 'manufacturer', 'unit'])
            ->where('business_id', $businessId)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('model_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('item_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('hsn_sac_code', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status', (int) $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $productIds = $items->pluck('id');

        $branchStockRows = ProductBranchStock::query()
            ->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')
            ->where('product_branch_stocks.business_id', $businessId)
            ->whereIn('product_branch_stocks.product_id', $productIds)
            ->when($branchId, fn ($q) => $q->where('product_branch_stocks.branch_id', $branchId))
            ->orderBy('branches.name')
            ->get([
                'product_branch_stocks.*',
                'branches.name as branch_name',
                'branches.branch_type',
                'branches.city',
            ])
            ->groupBy('product_id');

        $summary = [
            'total_stock' => (float) ProductBranchStock::where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('closing_qty'),
            'total_stock_value' => (float) ProductBranchStock::where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->sum('closing_value'),
            'available_stock_count' => ProductBranchStock::where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->where('closing_qty', '>', 0)->distinct('product_id')->count('product_id'),
            'showroom_stock' => (float) ProductBranchStock::query()->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')->where('product_branch_stocks.business_id', $businessId)->where('branches.branch_type', 'showroom')->sum('product_branch_stocks.closing_qty'),
            'warehouse_stock' => (float) ProductBranchStock::query()->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')->where('product_branch_stocks.business_id', $businessId)->where('branches.branch_type', 'warehouse')->sum('product_branch_stocks.closing_qty'),
            'spares_stock' => (float) ProductBranchStock::query()->join('branches', 'branches.id', '=', 'product_branch_stocks.branch_id')->where('product_branch_stocks.business_id', $businessId)->where('branches.branch_type', 'spares')->sum('product_branch_stocks.closing_qty'),
            'active_count' => Product::where('business_id', $businessId)->where('status', 1)->count(),
            'inactive_count' => Product::where('business_id', $businessId)->where('status', 0)->count(),
        ];

        $branches = Branch::where('business_id', $businessId)->where('status', true)->orderBy('name')->get();

        return view('admin.inventory.index', compact('items', 'summary', 'branches', 'branchStockRows'));
    }

    public function create()
    {
        return view('admin.inventory.create', $this->masters());
    }

    public function store(StoreInventoryItemRequest $request)
    {
        try {
            $businessId = auth()->user()->business_id;

            DB::transaction(function () use ($request, $businessId) {
                $frontImage = $request->hasFile('front_image') ? $request->file('front_image')->store('inventory/front', 'public') : null;
                $rearImage = $request->hasFile('rear_image') ? $request->file('rear_image')->store('inventory/rear', 'public') : null;

                $item = Product::create($this->payload($request, [
                    'business_id' => $businessId,
                    'front_image' => $frontImage,
                    'rear_image' => $rearImage,
                    'created_by' => auth()->id(),
                ]));

                if ($request->hasFile('other_images')) {
                    foreach ($request->file('other_images') as $index => $image) {
                        ProductImage::create([
                            'product_id' => $item->id,
                            'image_path' => $image->store('inventory/other', 'public'),
                            'image_type' => 'other',
                            'sort_order' => $index + 1,
                        ]);
                    }
                }

                $this->syncBranchStocks($item, $request->input('branch_stocks', []));
            });

            return redirect()->route($this->rolePrefix() . '.inventory.items.index')->with('success', 'Inventory item created successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Inventory item creation failed: ' . $e->getMessage());
        }
    }

    public function show(Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        $branchStocks = ProductBranchStock::query()
            ->with('branch')
            ->where('business_id', auth()->user()->business_id)
            ->where('product_id', $item->id)
            ->orderBy('branch_id')
            ->get();

        return view('admin.inventory.show', compact('item', 'branchStocks'));
    }

    public function edit(Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        $data = $this->masters();
        $data['item'] = $item->load('images');
        $data['branchStocksById'] = ProductBranchStock::where('business_id', auth()->user()->business_id)
            ->where('product_id', $item->id)
            ->get()
            ->keyBy('branch_id');

        return view('admin.inventory.edit', $data);
    }

    public function update(UpdateInventoryItemRequest $request, Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        try {
            DB::transaction(function () use ($request, $item) {
                $frontImage = $item->front_image;
                $rearImage = $item->rear_image;

                if ($request->hasFile('front_image')) {
                    $frontImage = $request->file('front_image')->store('inventory/front', 'public');
                }

                if ($request->hasFile('rear_image')) {
                    $rearImage = $request->file('rear_image')->store('inventory/rear', 'public');
                }

                $item->update($this->payload($request, [
                    'front_image' => $frontImage,
                    'rear_image' => $rearImage,
                ], $item));

                $this->syncBranchStocks($item, $request->input('branch_stocks', []));
            });

            return redirect()->route($this->rolePrefix() . '.inventory.items.index')->with('success', 'Inventory item updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Inventory item update failed: ' . $e->getMessage());
        }
    }

    protected function syncBranchStocks(Product $item, array $rows): void
    {
        $totalOpening = 0;
        $totalClosing = 0;
        $unitCost = (float) ($item->purchase_price ?? 0);

        foreach ($rows as $row) {
            $branchId = (int) ($row['branch_id'] ?? 0);

            if (! $branchId) {
                continue;
            }

            $openingQty = (float) ($row['opening_qty'] ?? 0);
            $closingQty = (float) ($row['closing_qty'] ?? $openingQty);
            $inwardQty = (float) ($row['inward_qty'] ?? 0);
            $outwardQty = (float) ($row['outward_qty'] ?? 0);
            $displayQty = (float) ($row['display_qty'] ?? 0);
            $sparesQty = (float) ($row['spares_qty'] ?? 0);
            $openingValue = (float) ($row['opening_value'] ?? ($openingQty * $unitCost));
            $closingValue = (float) ($row['closing_value'] ?? ($closingQty * $unitCost));

            ProductBranchStock::updateOrCreate(
                [
                    'business_id' => $item->business_id,
                    'product_id' => $item->id,
                    'branch_id' => $branchId,
                ],
                [
                    'opening_qty' => $openingQty,
                    'opening_value' => $openingValue,
                    'inward_qty' => $inwardQty,
                    'outward_qty' => $outwardQty,
                    'closing_qty' => $closingQty,
                    'closing_value' => $closingValue,
                    'display_qty' => $displayQty,
                    'spares_qty' => $sparesQty,
                ]
            );

            StockMovement::updateOrCreate(
                [
                    'business_id' => $item->business_id,
                    'product_id' => $item->id,
                    'branch_id' => $branchId,
                    'movement_type' => 'opening',
                    'reference_type' => Product::class,
                    'reference_id' => $item->id,
                ],
                [
                    'movement_date' => now()->toDateString(),
                    'qty' => $openingQty,
                    'unit_cost' => $unitCost,
                    'amount' => $openingValue,
                    'notes' => 'Opening stock from inventory item form',
                    'created_by' => auth()->id(),
                ]
            );

            $totalOpening += $openingQty;
            $totalClosing += $closingQty;
        }

        $item->update([
            'opening_stock' => $totalOpening,
            'current_stock' => $totalClosing,
        ]);
    }

    protected function payload(Request $request, array $extra = [], ?Product $item = null): array
    {
        $openingStock = 0;
        $currentStock = 0;

        foreach ((array) $request->input('branch_stocks', []) as $row) {
            $openingStock += (float) ($row['opening_qty'] ?? 0);
            $currentStock += (float) ($row['closing_qty'] ?? ($row['opening_qty'] ?? 0));
        }

        return array_merge([
            'category_id' => $request->category_id,
            'brand_id' => $request->brand_id,
            'manufacturer_id' => $request->manufacturer_id,
            'unit_id' => $request->unit_id,
            'name' => $this->upper($request->name),
            'type' => $request->type,
            'item_type' => $request->item_type,
            'item_code' => $this->upper($request->item_code),
            'sku' => $this->upper($request->sku),
            'model_no' => $this->upper($request->model_no),
            'serial_no' => $this->upper($request->serial_no),
            'part_no' => $this->upper($request->part_no),
            'barcode' => $this->upper($request->barcode),
            'identifier_type' => $request->identifier_type,
            'identifier_value' => $request->identifier_value,
            'hsn_sac_code' => $this->upper($request->hsn_sac_code),
            'tax_preference' => $request->tax_preference,
            'tax_percent' => $request->tax_percent,
            'cgst_percent' => $request->cgst_percent,
            'sgst_percent' => $request->sgst_percent,
            'igst_percent' => $request->igst_percent,
            'sales_price' => $request->sales_price,
            'mrp' => $request->mrp,
            'sales_account_id' => $request->sales_account_id,
            'sales_description' => $request->sales_description,
            'purchase_price' => $request->purchase_price,
            'purchase_account_id' => $request->purchase_account_id,
            'purchase_description' => $request->purchase_description,
            'preferred_vendor' => $request->preferred_vendor,
            'intra_tax_rate_id' => $request->intra_tax_rate_id,
            'inter_tax_rate_id' => $request->inter_tax_rate_id,
            'opening_stock' => $openingStock,
            'current_stock' => $currentStock,
            'track_inventory' => $request->has('track_inventory') ? $request->boolean('track_inventory') : true,
            'inventory_account_id' => $request->inventory_account_id,
            'inventory_valuation_method' => $request->inventory_valuation_method,
            'reorder_level' => $request->reorder_level ?? ($item?->reorder_level ?? 0),
            'returnable_item' => $request->boolean('returnable_item'),
            'is_serialized' => $request->boolean('is_serialized'),
            'length' => $request->length,
            'width' => $request->width,
            'height' => $request->height,
            'dimension_unit' => $request->dimension_unit,
            'weight' => $request->weight,
            'weight_unit' => $request->weight_unit,
            'color' => $request->color,
            'size' => $request->size,
            'description' => $request->description,
            'notes' => $request->notes,
            'status' => $request->boolean('status', true),
        ], $extra);
    }

    protected function upper($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);
        return $value === '' ? null : strtoupper($value);
    }

    public function toggleStatus(Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);
        $item->update(['status' => ! $item->status]);

        return back()->with('success', 'Item status updated successfully.');
    }

    public function destroy(Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        try {
            ProductBranchStock::where('business_id', auth()->user()->business_id)->where('product_id', $item->id)->delete();
            StockMovement::where('business_id', auth()->user()->business_id)->where('product_id', $item->id)->delete();
            $item->delete();

            return back()->with('success', 'Inventory item deleted successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Inventory item deletion failed: ' . $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new InventoryBranchReportExport(
                auth()->user()->business_id,
                trim((string) $request->get('search')) ?: null,
                $request->get('status'),
                $request->integer('branch_id') ?: null,
            ),
            'inventory-branch-report.xlsx'
        );
    }

    public function priceLookup(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $term = trim((string) $request->get('q'));

        $results = Product::query()
            ->where('business_id', $businessId)
            ->where('status', 1)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('model_no', 'like', "%{$term}%")
                        ->orWhere('hsn_sac_code', 'like', "%{$term}%")
                        ->orWhere('item_code', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'model_no', 'hsn_sac_code', 'sales_price', 'mrp', 'current_stock'])
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'model_no' => $product->model_no,
                'hsn_sac_code' => $product->hsn_sac_code,
                'list_price' => (float) $product->sales_price,
                'mrp' => (float) $product->mrp,
                'current_stock' => (float) $product->current_stock,
                'label' => trim($product->name . ' | ' . $product->model_no . ' | LIST PRICE: ' . number_format((float) $product->sales_price, 2)),
            ])
            ->values();

        return response()->json($results);
    }
}
