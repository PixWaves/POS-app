<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryImportRequest;
use App\Imports\ProductsImport;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InventoryImportController extends Controller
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

    public function create()
    {
        return view('admin.inventory.import');
    }

    public function store(InventoryImportRequest $request)
    {
        try {
            Excel::import(new ProductsImport(auth()->user()->business_id, auth()->id()), $request->file('file'));

            return redirect()->route($this->rolePrefix() . '.inventory.items.index')
                ->with('success', 'Inventory items imported successfully with branch-wise stock.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function template(): BinaryFileResponse
    {
        $dir = storage_path('app/public/templates');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'inventory_import_template.csv';

        $headers = [
            'name', 'type', 'item_type', 'item_code', 'sku', 'model_no', 'serial_no', 'part_no', 'barcode',
            'hsn_sac_code', 'tax_preference', 'tax_percent', 'selling_price', 'mrp', 'cost_price',
            'preferred_vendor', 'track_inventory', 'reorder_level', 'returnable_item', 'is_serialized',
            'color', 'size', 'length', 'width', 'height', 'dimension_unit', 'weight', 'weight_unit',
            'sales_description', 'purchase_description', 'description', 'notes',
            'chn_showroom_opening_qty', 'chn_showroom_opening_value', 'chn_showroom_closing_qty', 'chn_showroom_closing_value', 'chn_showroom_display_qty', 'chn_showroom_spares_qty',
            'chn_warehouse_opening_qty', 'chn_warehouse_opening_value', 'chn_warehouse_closing_qty', 'chn_warehouse_closing_value', 'chn_warehouse_display_qty', 'chn_warehouse_spares_qty',
            'chn_spares_opening_qty', 'chn_spares_opening_value', 'chn_spares_closing_qty', 'chn_spares_closing_value', 'chn_spares_display_qty', 'chn_spares_spares_qty',
            'cbe_showroom_opening_qty', 'cbe_showroom_opening_value', 'cbe_showroom_closing_qty', 'cbe_showroom_closing_value', 'cbe_showroom_display_qty', 'cbe_showroom_spares_qty',
            'cbe_warehouse_opening_qty', 'cbe_warehouse_opening_value', 'cbe_warehouse_closing_qty', 'cbe_warehouse_closing_value', 'cbe_warehouse_display_qty', 'cbe_warehouse_spares_qty',
            'cbe_spares_opening_qty', 'cbe_spares_opening_value', 'cbe_spares_closing_qty', 'cbe_spares_closing_value', 'cbe_spares_display_qty', 'cbe_spares_spares_qty',
        ];

        $sample = [
            'Professional Cookpot Full Size 26x26cm', 'goods', 'single', 'ITEM-001', 'PR-COOK-001', '72295/26', 'SR-0001', '', 'BAR-001',
            '8431.90', 'Taxable', '18', '3837', '4200', '3200', 'ABC Vendor', '1', '2', '1', '0',
            'Black', '26x26 cm', '30', '26', '26', 'cm', '2.5', 'kg', 'High quality item', 'Purchase note', 'Demo item', 'Import test',
            '2', '6400', '2', '6400', '2', '0',
            '10', '32000', '10', '32000', '0', '0',
            '4', '12800', '4', '12800', '0', '4',
            '1', '3200', '1', '3200', '1', '0',
            '8', '25600', '8', '25600', '0', '0',
            '3', '9600', '3', '9600', '0', '3',
        ];

        file_put_contents($path, implode(',', $headers) . PHP_EOL . implode(',', array_map(fn ($v) => '"' . $v . '"', $sample)) . PHP_EOL);

        return response()->download($path, 'inventory_import_template.csv');
    }
}
