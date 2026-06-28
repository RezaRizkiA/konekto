<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $clientOwnerRole = Role::firstOrCreate(['name' => 'client_owner', 'guard_name' => 'web']);
        $employeeRole = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'web']);
        $expertRole = Role::firstOrCreate(['name' => 'expert', 'guard_name' => 'web']);
        $operationsAdminRole = Role::firstOrCreate(['name' => 'operations_admin', 'guard_name' => 'web']);

        // Create permissions
        $permissions = [
            // User management
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Client management
            'clients.view',
            'clients.create',
            'clients.update',
            'clients.delete',
            'clients.approve',

            // Expert management
            'experts.view',
            'experts.create',
            'experts.update',
            'experts.delete',
            'experts.verify',

            // Appointment management
            'appointments.view',
            'appointments.create',
            'appointments.update',
            'appointments.delete',
            'appointments.approve',

            // Transaction management
            'transactions.view',
            'transactions.create',
            'transactions.refund',

            // Payout management
            'payouts.view',
            'payouts.process',

            // Category management
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',

            // Reports
            'reports.view',
            'reports.print',

            // Role access management
            'roles.view',
            'roles.update',

            // Platform settings
            'settings.view',
            'settings.update',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Admin gets all permissions
        $adminRole->syncPermissions(Permission::all());

        // Client owner permissions
        $clientOwnerRole->syncPermissions([
            'clients.view',
            'clients.update',
            'appointments.view',
            'appointments.create',
            'appointments.update',
            'appointments.approve',
            'transactions.view',
        ]);

        // Employee permissions
        $employeeRole->syncPermissions([
            'appointments.view',
            'appointments.create',
        ]);

        // Expert permissions
        $expertRole->syncPermissions([
            'experts.view',
            'experts.update',
            'appointments.view',
            'appointments.update',
            'payouts.view',
        ]);

        // Regular user permissions
        $userRole->syncPermissions([
            'appointments.view',
            'appointments.create',
        ]);

        // Operations admin permissions
        $operationsAdminRole->syncPermissions([
            'experts.view',
            'experts.verify',
            'appointments.view',
            'transactions.view',
            'reports.view',
            'reports.print',
        ]);
    }
}
