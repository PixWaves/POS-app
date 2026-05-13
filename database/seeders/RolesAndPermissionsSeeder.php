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

            'inventory.view',
            'inventory.create',
            'inventory.update',
            'product.import',

            'quotation.view',
            'quotation.create',
            'quotation.update',
            'quotation.print',
            'quotation.email',
            'quotation.pdf',

            'proforma.view',
            'proforma.create',
            'proforma.update',
            'proforma.print',
            'proforma.email',
            'proforma.pdf',

            'purchase_order.view',
            'purchase_order.create',
            'purchase_order.update',
            'purchase_order.print',
            'purchase_order.email',
            'purchase_order.pdf',

            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',
            'invoice.pdf',

            'accounts.view',
            'accounts.update',

            'delivery.view',
            'delivery.update',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $billing = Role::firstOrCreate(['name' => 'Billing']);
        $storeManager = Role::firstOrCreate(['name' => 'Store Manager']);
        $sales = Role::firstOrCreate(['name' => 'Sales']);
        $accounts = Role::firstOrCreate(['name' => 'Accounts']);
        $auditor = Role::firstOrCreate(['name' => 'Auditor']);
        $delivery = Role::firstOrCreate(['name' => 'Delivery']);

        $superAdmin->givePermissionTo(Permission::all());

        $admin->givePermissionTo(Permission::all());

        $billing->givePermissionTo([
            'dashboard.view',
            'quotation.view',
            'quotation.create',
            'quotation.update',
            'quotation.print',
            'quotation.email',
            'quotation.pdf',
            'proforma.view',
            'proforma.create',
            'proforma.update',
            'proforma.print',
            'proforma.email',
            'proforma.pdf',
            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',
            'invoice.pdf',
        ]);

        $sales->givePermissionTo([
            'dashboard.view',
            'quotation.view',
            'quotation.create',
            'quotation.update',
            'quotation.print',
            'quotation.email',
            'quotation.pdf',
            'proforma.view',
            'proforma.create',
            'proforma.update',
            'proforma.print',
            'proforma.email',
            'proforma.pdf',
            'invoice.view',
            'invoice.create',
            'invoice.update',
            'invoice.print',
            'invoice.email',
            'invoice.pdf',
        ]);

        $storeManager->givePermissionTo([
            'dashboard.view',
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'product.import',
            'purchase_order.view',
            'purchase_order.create',
            'purchase_order.update',
            'purchase_order.print',
            'purchase_order.email',
            'purchase_order.pdf',
            'quotation.view',
            'invoice.view',
        ]);

        $accounts->givePermissionTo([
            'dashboard.view',
            'accounts.view',
            'accounts.update',
            'invoice.view',
            'proforma.view',
            'quotation.view',
            'purchase_order.view',
        ]);

        $auditor->givePermissionTo([
            'dashboard.view',
            'accounts.view',
            'accounts.update',
            'invoice.view',
            'invoice.print',
            'invoice.pdf',
            'proforma.view',
            'proforma.print',
            'proforma.pdf',
            'quotation.view',
            'quotation.print',
            'quotation.pdf',
            'purchase_order.view',
        ]);

        $delivery->givePermissionTo([
            'dashboard.view',
            'delivery.view',
            'delivery.update',
            'invoice.view',
        ]);
    }
}
