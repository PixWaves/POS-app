<?php

namespace Database\Seeders;

use App\Models\Business;
use Illuminate\Database\Seeder;

class BusinessSeeder extends Seeder
{
    public function run(): void
    {
        Business::firstOrCreate(
            ['code' => 'NGPK001'],
            [
                'name' => 'NextGen POS',
                'email' => 'admin@pixwaves.com',
                'phone' => '9999999999',
                'gstin' => null,
                'address' => 'Main Office',
                'status' => true,
            ]
        );
    }
}
