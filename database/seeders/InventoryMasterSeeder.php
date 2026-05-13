<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Business;
use App\Models\Unit;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class InventoryMasterSeeder extends Seeder
{
    public function run(): void
    {
        $businesses = Business::all();

        foreach ($businesses as $business) {
            foreach ([
                ['name' => 'Electronics', 'code' => 'ELEC'],
                ['name' => 'Accessories', 'code' => 'ACCS'],
                ['name' => 'Kitchen Items', 'code' => 'KITCH'],
            ] as $category) {
                ProductCategory::firstOrCreate(
                    ['business_id' => $business->id, 'name' => $category['name']],
                    ['code' => $category['code'], 'status' => true]
                );
            }

            foreach ([
                ['name' => 'iBrew', 'code' => 'iBRW'],
                ['name' => 'Kitchen Home', 'code' => 'KHOM'],
                ['name' => 'Aeonic', 'code' => 'AEON'],
            ] as $brand) {
                Brand::firstOrCreate(
                    ['business_id' => $business->id, 'name' => $brand['name']],
                    ['code' => $brand['code'], 'status' => true]
                );
            }

            foreach ([
                ['name' => 'Piece', 'short_name' => 'Pc'],
                ['name' => 'Kilogram', 'short_name' => 'Kg'],
                ['name' => 'Gram', 'short_name' => 'Gm'],
                ['name' => 'Liter', 'short_name' => 'Ltr'],
                ['name' => 'Meter', 'short_name' => 'Mtr'],
                ['name' => 'Box', 'short_name' => 'Box'],
            ] as $unit) {
                Unit::firstOrCreate(
                    ['business_id' => $business->id, 'name' => $unit['name']],
                    ['short_name' => $unit['short_name'], 'status' => true]
                );
            }
        }
    }
}
