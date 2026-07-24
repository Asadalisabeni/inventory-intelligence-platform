<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /** @var array<string, array<string, string>> */
    private const PERMISSIONS = [
        'Dashboard' => [
            'dashboard.view' => 'View dashboard',
        ],
        'Inventory' => [
            'inventory.view' => 'View inventory',
            'inventory.stock-in' => 'Record stock in',
            'inventory.stock-out' => 'Record stock out',
            'inventory.transfer' => 'Transfer stock',
            'inventory.adjustment' => 'Adjust stock',
            'inventory.opname' => 'Perform stock opname',
            'inventory.reverse' => 'Reverse transactions',
            'inventory.override-negative' => 'Override negative stock',
        ],
        'Purchasing' => [
            'purchasing.request' => 'Manage purchase requests',
            'purchasing.order' => 'Manage purchase orders',
            'purchasing.receipt' => 'Record goods receipts',
            'purchasing.supplier' => 'Manage suppliers',
        ],
        'CRM' => [
            'crm.customer' => 'Manage customers',
            'crm.lead' => 'Manage leads',
            'crm.follow-up' => 'Manage follow ups',
        ],
        'Accounting' => [
            'accounting.journal' => 'Manage journal entries',
            'accounting.cash-flow' => 'View cash flow',
            'accounting.general-ledger' => 'View general ledger',
            'accounting.trial-balance' => 'View trial balance',
        ],
        'Human Resources' => [
            'hr.employee' => 'Manage employees',
            'hr.attendance' => 'Manage attendance',
            'hr.payroll' => 'Manage payroll',
            'hr.leave' => 'Manage leave requests',
        ],
        'User Management' => [
            'users.manage' => 'Manage users',
            'permissions.manage' => 'Manage role permissions',
            'products.manage' => 'Manage products',
        ],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $module => $permissions) {
            foreach ($permissions as $slug => $name) {
                Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['module' => $module, 'name' => $name],
                );
            }
        }

        $allPermissionIds = Permission::query()->pluck('id');
        $staffPermissions = Permission::query()
            ->whereIn('slug', [
                'dashboard.view',
                'inventory.view',
                'purchasing.supplier',
                'products.manage',
                'crm.customer',
                'crm.lead',
                'crm.follow-up',
                'hr.attendance',
                'hr.leave',
            ])
            ->pluck('id');
        $viewerPermissions = Permission::query()
            ->whereIn('slug', [
                'dashboard.view',
                'inventory.view',
                'accounting.cash-flow',
                'accounting.general-ledger',
                'accounting.trial-balance',
            ])
            ->pluck('id');

        foreach ([UserRole::ADMIN, UserRole::WAREHOUSE_MANAGER] as $role) {
            foreach ($allPermissionIds as $permissionId) {
                RolePermission::query()->updateOrCreate(
                    ['role' => $role->value, 'permission_id' => $permissionId],
                    ['allowed' => true],
                );
            }
        }

        foreach ($staffPermissions as $permissionId) {
            RolePermission::query()->updateOrCreate(
                ['role' => UserRole::WAREHOUSE_STAFF->value, 'permission_id' => $permissionId],
                ['allowed' => true],
            );
        }

        foreach ($viewerPermissions as $permissionId) {
            RolePermission::query()->updateOrCreate(
                ['role' => UserRole::VIEWER->value, 'permission_id' => $permissionId],
                ['allowed' => true],
            );
        }
    }
}
