<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);

        $user = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'مدیر اصلی',
                'email' => 'admin@farzad.local',
                'password' => Hash::make('12345678'),
            ],
        );

        $user->assignRole('super_admin');
    }
}
