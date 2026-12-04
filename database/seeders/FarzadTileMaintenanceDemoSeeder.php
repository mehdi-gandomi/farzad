<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EquipmentFamily;
use App\Models\Factory;
use App\Models\Location;
use App\Models\Section;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FarzadTileMaintenanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();

        DB::transaction(function () use ($factory): void {
            $section = Section::firstOrCreate(
                ['factory_id' => $factory->id, 'code' => 'DEMO-MNT'],
                ['name' => 'تعمیرات خط کاشی (دمو)'],
            );

            Employee::firstOrCreate(
                ['factory_id' => $factory->id, 'personnel_number' => 'DEMO-MNT-03'],
                ['name' => 'نیما کاویان (تستی)', 'job_title' => 'برنامه‌ریز نگهداری', 'section_id' => $section->id],
            );

            foreach ([
                1 => ['DEMO-MNT-01', 'آرمان نیک‌روش (تستی)', 'تکنسین مکانیک'],
                2 => ['DEMO-MNT-02', 'سارا روشن‌دل (تستی)', 'تکنسین برق'],
                3 => ['DEMO-MNT-04', 'کیان پویان‌فر (تستی)', 'تکنسین مکانیک'],
                4 => ['DEMO-MNT-05', 'مهسا کوشا (تستی)', 'تکنسین برق'],
                5 => ['DEMO-MNT-06', 'سامان نیک‌پی (تستی)', 'تکنسین مکانیک'],
                6 => ['DEMO-MNT-07', 'ندا مهرگان (تستی)', 'تکنسین برق'],
            ] as $lineNumber => [$personnelNumber, $name, $jobTitle]) {
                $productionLine = Section::firstOrCreate(
                    ['factory_id' => $factory->id, 'code' => "DEMO-LINE-{$lineNumber}"],
                    ['name' => "خط تولید {$lineNumber} (دمو)"],
                );

                Employee::updateOrCreate(
                    ['factory_id' => $factory->id, 'personnel_number' => $personnelNumber],
                    ['name' => $name, 'job_title' => $jobTitle, 'section_id' => $productionLine->id],
                );
            }

            foreach ([
                ['PRESS', 'پرس', 'سالن شکل‌دهی', 'بازرسی مدار هیدرولیک'],
                ['TUNNEL-KILN', 'کوره تونلی', 'سالن پخت', 'بازرسی فن گردش هوا'],
                ['GLAZING-LINE', 'خط لعاب', 'سالن لعاب‌کاری', 'بازرسی نوار انتقال'],
            ] as [$familyCode, $equipmentName, $locationName, $inspection]) {
                $family = EquipmentFamily::firstOrCreate(['code' => $familyCode], ['name' => $equipmentName]);
                $location = Location::firstOrCreate(['factory_id' => $factory->id, 'name' => "$locationName (دمو)"]);
                $equipment = $factory->equipment()->firstOrCreate(['name' => "$equipmentName (دمو)"], [
                    'equipment_family_id' => $family->id,
                    'location_id' => $location->id,
                ]);

                $equipment->pmSchedules()->firstOrCreate(['title' => "$inspection (دمو)"], [
                    'factory_id' => $factory->id,
                    'equipment_family_id' => $family->id,
                    'pm_level' => 'PM3',
                    'frequency_type' => 'weekly',
                    'frequency_value' => 1,
                    'next_due_at' => now()->addWeek()->startOfDay(),
                    'is_active' => true,
                ]);
            }
        });
    }
}
