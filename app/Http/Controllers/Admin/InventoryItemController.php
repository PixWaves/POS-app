<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Models\AccountLedger;
use App\Models\Brand;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\TaxRate;
use App\Models\Unit;

class InventoryItemController extends Controller
{
    protected function masters()
    {
        $businessId = auth()->user()->business_id;

        return [
            'categories' => ProductCategory::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'brands' => Brand::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'manufacturers' => Manufacturer::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'units' => Unit::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'salesAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'sales')->where('status', true)->orderBy('name')->get(),
            'purchaseAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'cogs')->where('status', true)->orderBy('name')->get(),
            'inventoryAccounts' => AccountLedger::where('business_id', $businessId)->where('ledger_type', 'inventory')->where('status', true)->orderBy('name')->get(),
            'taxRates' => TaxRate::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
        ];
    }

    public function index()
    {
        $items = Product::with(['category', 'brand', 'manufacturer', 'unit'])
            ->where('business_id', auth()->user()->business_id)
            ->latest('id')
            ->paginate(15);

        return view('admin.inventory.index', compact('items'));
    }

    public function create()
    {
        return view('admin.inventory.create', $this->masters());
    }

    public function store(StoreInventoryItemRequest $request)
    {
        try {
            $frontImage = $request->hasFile('front_image')
                ? $request->file('front_image')->store('inventory/front', 'public')
                : null;

            $rearImage = $request->hasFile('rear_image')
                ? $request->file('rear_image')->store('inventory/rear', 'public')
                : null;

            $item = Product::create([
                'business_id' => auth()->user()->business_id,
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'manufacturer_id' => $request->manufacturer_id,
                'unit_id' => $request->unit_id,
                'name' => $request->name,
                'type' => $request->type,
                'item_type' => $request->item_type,
                'sku' => $request->sku,
                'identifier_type' => $request->identifier_type,
                'identifier_value' => $request->identifier_value,
                'hsn_sac_code' => $request->hsn_sac_code,
                'tax_preference' => $request->tax_preference,

                'front_image' => $frontImage,
                'rear_image' => $rearImage,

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

                'track_inventory' => $request->boolean('track_inventory'),
                'inventory_account_id' => $request->inventory_account_id,
                'inventory_valuation_method' => $request->inventory_valuation_method,
                'reorder_level' => $request->reorder_level ?? 0,

                'returnable_item' => $request->boolean('returnable_item'),

                'length' => $request->length,
                'width' => $request->width,
                'height' => $request->height,
                'dimension_unit' => $request->dimension_unit,
                'weight' => $request->weight,
                'weight_unit' => $request->weight_unit,

                'status' => $request->boolean('status', true),
                'created_by' => auth()->id(),
            ]);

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

            return redirect()->route('inventory.items.index')
                ->with('success', 'Inventory item created successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Inventory item creation failed: ' . $e->getMessage());
        }
    }

    public function edit(Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        $data = $this->masters();
        $data['item'] = $item->load('images');

        return view('admin.inventory.edit', $data);
    }

    public function update(UpdateInventoryItemRequest $request, Product $item)
    {
        abort_if($item->business_id !== auth()->user()->business_id, 403);

        try {
            $frontImage = $item->front_image;
            $rearImage = $item->rear_image;

            if ($request->hasFile('front_image')) {
                $frontImage = $request->file('front_image')->store('inventory/front', 'public');
            }

            if ($request->hasFile('rear_image')) {
                $rearImage = $request->file('rear_image')->store('inventory/rear', 'public');
            }

            $item->update([
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'manufacturer_id' => $request->manufacturer_id,
                'unit_id' => $request->unit_id,
                'name' => $request->name,
                'type' => $request->type,
                'item_type' => $request->item_type,
                'sku' => $request->sku,
                'identifier_type' => $request->identifier_type,
                'identifier_value' => $request->identifier_value,
                'hsn_sac_code' => $request->hsn_sac_code,
                'tax_preference' => $request->tax_preference,
                'front_image' => $frontImage,
                'rear_image' => $rearImage,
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
                'track_inventory' => $request->boolean('track_inventory'),
                'inventory_account_id' => $request->inventory_account_id,
                'inventory_valuation_method' => $request->inventory_valuation_method,
                'reorder_level' => $request->reorder_level ?? 0,
                'returnable_item' => $request->boolean('returnable_item'),
                'length' => $request->length,
                'width' => $request->width,
                'height' => $request->height,
                'dimension_unit' => $request->dimension_unit,
                'weight' => $request->weight,
                'weight_unit' => $request->weight_unit,
                'status' => $request->boolean('status', true),
            ]);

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

            return redirect()->route('inventory.items.index')
                ->with('success', 'Inventory item updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Inventory item update failed: ' . $e->getMessage());
        }
    }
}
