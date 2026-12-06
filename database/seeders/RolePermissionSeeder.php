<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'notifications.expiry.view',
            'categories.view',
            'categories.manage',
            'brands.view',
            'brands.manage',
            'products.view',
            'products.manage',
            'suppliers.view',
            'suppliers.manage',
            'customers.view',
            'customers.manage',
            'purchases.view',
            'purchases.create',
            'purchases.void',
            'sales.view',
            'sales.create',
            'sales.void',
            'adjustments.view',
            'adjustments.create',
            'reports.operational.view',
            'reports.profit_loss.view',
            'audit_logs.view',
        ];

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $adminRole = Role::findOrCreate(UserRole::Admin->value, 'web');
        $adminRole->syncPermissions([
            'dashboard.view',
            'notifications.expiry.view',
            'categories.view',
            'categories.manage',
            'brands.view',
            'brands.manage',
            'products.view',
            'products.manage',
            'suppliers.view',
            'suppliers.manage',
            'customers.view',
            'customers.manage',
            'purchases.view',
            'purchases.create',
            'purchases.void',
            'sales.view',
            'sales.create',
            'sales.void',
            'adjustments.view',
            'adjustments.create',
            'reports.operational.view',
        ]);

        $managerRole = Role::findOrCreate(UserRole::Manager->value, 'web');
        $managerRole->syncPermissions([
            'dashboard.view',
            'notifications.expiry.view',
            'categories.view',
            'brands.view',
            'products.view',
            'suppliers.view',
            'customers.view',
            'purchases.view',
            'sales.view',
            'adjustments.view',
            'reports.operational.view',
            'reports.profit_loss.view',
            'audit_logs.view',
        ]);

        $customerRole = Role::findOrCreate(UserRole::Customer->value, 'web');
        $customerRole->syncPermissions([]);
    }
}
