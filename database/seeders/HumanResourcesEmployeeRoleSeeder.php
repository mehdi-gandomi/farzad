<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class HumanResourcesEmployeeRoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('hr_employee', 'web');
    }
}
