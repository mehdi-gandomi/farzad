<?php

namespace Database\Seeders;

use App\Services\Automation\AutomationAccess;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AutomationRolesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (AutomationAccess::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
