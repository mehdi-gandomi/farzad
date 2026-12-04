<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class MaintenanceExpansionPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Role::findOrCreate('maintenance_admin', 'web');
        $admin->givePermissionTo([
            Permission::findOrCreate('manage_inventory', 'web'),
            Permission::findOrCreate('view_maintenance_costs', 'web'),
        ]);

        Role::findOrCreate('hr_manager', 'web')->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'));
    }
}
