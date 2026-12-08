<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guard = 'admin';

        $modules = [
            'dashboard',
            'products',
            'categories',
            'inventory',
            'suppliers',
            'purchases',
            'orders',
            'customers',
            'countries',
            'currencies',
            'shipping',
            'coupons',
            'cms',
            'blogs',
            'festivals',
            'payments',
            'reports',
            'roles',
            'admins',
            'activity',
            'settings',
            'emails',
            'reviews',
            'enquiries',
            'redirects',
        ];

        $actions = ['view', 'create', 'update', 'delete'];
        $permissionNames = [];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $name = $module.'.'.$action;
                Permission::findOrCreate($name, $guard);
                $permissionNames[] = $name;
            }
        }

        foreach (['orders.dispatch', 'orders.refund', 'reports.export', 'inventory.adjust'] as $extra) {
            Permission::findOrCreate($extra, $guard);
            $permissionNames[] = $extra;
        }

        $superAdmin = Role::findOrCreate('Super Admin', $guard);
        $superAdmin->syncPermissions($permissionNames);

        $manager = Role::findOrCreate('Manager', $guard);
        $manager->syncPermissions($permissionNames);

        $orderManager = Role::findOrCreate('Order Manager', $guard);
        $orderManager->syncPermissions([
            'dashboard.view',
            'orders.view',
            'orders.update',
            'orders.dispatch',
            'orders.refund',
            'customers.view',
            'shipping.view',
        ]);

        $inventoryManager = Role::findOrCreate('Inventory Manager', $guard);
        $inventoryManager->syncPermissions([
            'dashboard.view',
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.adjust',
            'products.view',
            'suppliers.view',
            'purchases.view',
            'purchases.create',
            'purchases.update',
        ]);

        $productManager = Role::findOrCreate('Product Manager', $guard);
        $productManager->syncPermissions([
            'dashboard.view',
            'products.view',
            'products.create',
            'products.update',
            'categories.view',
            'categories.create',
            'categories.update',
        ]);

        $contentManager = Role::findOrCreate('Content Manager', $guard);
        $contentManager->syncPermissions([
            'dashboard.view',
            'cms.view',
            'cms.create',
            'cms.update',
            'blogs.view',
            'blogs.create',
            'blogs.update',
            'festivals.view',
            'festivals.create',
            'festivals.update',
            'reviews.view',
            'reviews.update',
            'enquiries.view',
            'enquiries.update',
        ]);
    }
}
