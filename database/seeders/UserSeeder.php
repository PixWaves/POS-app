<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Business;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $business = Business::where('code', 'KNOW001')->first();

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@pixwaves.com'],
            [
                'name' => 'Super Admin',
                'phone' => '9000000001',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->assignRole('Super Admin');

        $admin = User::firstOrCreate(
            ['email' => 'admin@pixwaves.com'],
            [
                'business_id' => $business?->id,
                'name' => 'Business Admin',
                'phone' => '9000000002',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
                'created_by' => $superAdmin->id,
            ]
        );
        $admin->assignRole('Admin');

        $billing = User::firstOrCreate(
            ['email' => 'billing@pixwaves.com'],
            [
                'business_id' => $business?->id,
                'name' => 'Billing User',
                'phone' => '9000000003',
                'password' => Hash::make('password'),
                'status' => true,
                'email_verified_at' => now(),
                'created_by' => $superAdmin->id,
            ]
        );
        $billing->assignRole('Billing');
    }
}
