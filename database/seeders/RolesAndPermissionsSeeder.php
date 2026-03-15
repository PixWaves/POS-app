<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',

            'business.view',
            'business.update',

            'user.view',
            'user.create',
            'user.update',

            'customer.view',
            'customer.create',
            'customer.update',

            'product.view',
            'product.create',
            'product.update',
            'product.import',

            'inventory.view',
            'inventory.create',
            'inventory.update',

            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',

            'billing.view',
            'billing.create',
            'billing.update',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $billing = Role::firstOrCreate(['name' => 'Billing']);
        $storeManager = Role::firstOrCreate(['name' => 'Store Manager']);

        $superAdmin->givePermissionTo(Permission::all());

        $admin->givePermissionTo([
            'dashboard.view',
            'business.view',
            'business.update',
            'user.view',
            'user.create',
            'user.update',
            'customer.view',
            'customer.create',
            'customer.update',
            'product.view',
            'product.create',
            'product.update',
            'product.import',
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',
            'billing.view',
            'billing.create',
            'billing.update',
        ]);

        $billing->givePermissionTo([
            'dashboard.view',
            'customer.view',
            'customer.create',
            'customer.update',
            'product.view',
            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',
            'billing.view',
        ]);

        $storeManager->givePermissionTo([
            'dashboard.view',
            'product.view',
            'product.create',
            'product.update',
            'product.import',
            'inventory.view',
            'inventory.create',
            'inventory.update',
        ]);
    }
}
