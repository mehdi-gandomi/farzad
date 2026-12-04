<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class MaintenanceUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'maintenance',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo(Permission::where('name', 'like', '%:Equipment')->get());

        $user = User::firstOrCreate(
            ['username' => 'maintenance'],
            [
                'name' => 'کاربر نگهداری و تعمیرات',
                'email' => 'maintenance@farzad.local',
                'password' => Hash::make('12345678'),
            ],
        );

        $user->factoryPanelAccesses()->firstOrCreate([
            'factory_id' => Factory::query()->where('slug', 'tile')->firstOrFail()->getKey(),
            'panel_id' => 'maintenance',
        ], ['role_id' => $role->getKey()]);
    }
}
