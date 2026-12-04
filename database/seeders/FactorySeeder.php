<?php

namespace Database\Seeders;

use App\Models\Factory;
use Illuminate\Database\Seeder;

class FactorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'tile' => 'کارخانه کاشی فرزاد',
            'glaze' => 'کارخانه لعاب‌سازی',
            'nylon' => 'کارخانه نایلون‌سازی',
            'paper-carton' => 'کارخانه کارتن و کاغذسازی',
        ] as $slug => $name) {
            Factory::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
