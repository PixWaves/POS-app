<?php

namespace Database\Seeders;

use App\Models\AccountLedger;
use App\Models\Brand;
use App\Models\Business;
use App\Models\Manufacturer;
use App\Models\ProductCategory;
use App\Models\TaxRate;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class InventoryFormMasterSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Business::all() as $business) {
            foreach (['Electronics', 'Accessories', 'Kitchen', 'Spare Parts'] as $name) {
                ProductCategory::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $name,
                ], ['status' => true]);
            }

            foreach (['Samsung', 'LG', 'Sony', 'Generic'] as $name) {
                Brand::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $name,
                ], ['status' => true]);
            }

            foreach (['ABC Manufacturing', 'XYZ Industries', 'Generic Maker'] as $name) {
                Manufacturer::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $name,
                ], ['status' => true]);
            }

            foreach ([
                ['name' => 'Piece', 'short_name' => 'Pc'],
                ['name' => 'Box', 'short_name' => 'Box'],
                ['name' => 'Kilogram', 'short_name' => 'Kg'],
                ['name' => 'Centimeter', 'short_name' => 'cm'],
            ] as $unit) {
                Unit::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $unit['name'],
                ], [
                    'short_name' => $unit['short_name'],
                    'status' => true,
                ]);
            }

            foreach ([
                ['name' => 'GST12', 'rate' => 12, 'type' => 'GST'],
                ['name' => 'IGST5', 'rate' => 5, 'type' => 'IGST'],
                ['name' => 'GST18', 'rate' => 18, 'type' => 'GST'],
            ] as $tax) {
                TaxRate::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $tax['name'],
                ], [
                    'rate' => $tax['rate'],
                    'type' => $tax['type'],
                    'status' => true,
                ]);
            }

            foreach ([
                ['name' => 'Sales', 'ledger_type' => 'sales'],
                ['name' => 'Cost of Goods Sold', 'ledger_type' => 'cogs'],
                ['name' => 'Inventory Asset', 'ledger_type' => 'inventory'],
            ] as $ledger) {
                AccountLedger::firstOrCreate([
                    'business_id' => $business->id,
                    'name' => $ledger['name'],
                ], [
                    'ledger_type' => $ledger['ledger_type'],
                    'status' => true,
                ]);
            }
        }
    }
}
