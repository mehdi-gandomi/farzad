<?php

namespace Database\Seeders;

use App\Models\EquipmentFamily;
use App\Models\Factory;
use App\Models\Location;
use App\Models\Section;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FarzadTileProductionLinesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('سید خطوط آزمایشی فقط در محیط local یا testing مجاز است.');
        }

        DB::transaction(function (): void {
            if (! Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->exists()) {
                $this->call(FarzadTileErpDemoSeeder::class);
            }

            $factory = Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->lockForUpdate()->sole();
            $site = $this->location($factory, null, 'DEMO-SITE', 'مجتمع تولید کاشی فرزاد (آزمایشی)');

            foreach ([
                'A' => ['ساختمان تولید الف', ['۰۱' => '31', '۰۲' => '32']],
                'B' => ['ساختمان تولید ب', ['۰۳' => '33']],
                'C' => ['ساختمان تولید ج', ['۰۴' => '34', '۰۵' => '35']],
                'D' => ['ساختمان تولید د', ['۰۶' => '36']],
            ] as $buildingCode => [$buildingName, $lines]) {
                $building = $this->location($factory, $site, 'DEMO-BLD-'.$buildingCode, $buildingName);

                foreach ($lines as $number => $unitCode) {
                    $this->line($factory, $building, $number, $unitCode);
                }
            }

            $shared = $this->location($factory, $site, 'DEMO-BLD-SHARED', 'ساختمان خدمات مشترک تولید');
            Section::firstOrCreate(['factory_id' => $factory->id, 'code' => '37'], ['name' => 'خدمات مشترک تولید']);
            $air = $this->location($factory, $shared, 'DEMO-Z-CENTRAL-AIR', 'اتاق هوای فشردهٔ مرکزی');
            $body = $this->location($factory, $shared, 'DEMO-Z-CENTRAL-BODY', 'سالن تهیه بدنهٔ مشترک');
            $this->asset($factory, $air, 'DEMO-TOPO-CP37', 'CP', '37', 'DEMO-AIR', 'کمپرسور رزرو مرکزی خطوط ۰۱ تا ۰۶');
            $this->asset($factory, $body, 'DEMO-TOPO-BM37', 'BM', '37', 'DEMO-MILL', 'بالمیل پشتیبان مشترک خطوط ۰۱ تا ۰۶');
        });

        $this->command?->info('ساختمان‌ها، شش خط و تجهیزات مشترک در کارخانهٔ آزمایشی آماده‌اند؛ رکوردهای قبلی بازنویسی نشدند.');
    }

    private function line(Factory $factory, Location $building, string $number, string $unitCode): void
    {
        $label = 'خط تولید '.$number;
        $line = $this->location($factory, $building, 'DEMO-LINE-'.$unitCode, $label);
        Section::firstOrCreate(['factory_id' => $factory->id, 'code' => $unitCode], ['name' => $label]);

        foreach ([
            ['PR', 'ناحیهٔ پرس', 'پرس هیدرولیک', 'DEMO-PRESS'],
            ['GL', 'ناحیهٔ لعاب و چاپ', 'ایستگاه اعمال لعاب', 'DEMO-GLAZE'],
            ['TK', 'ناحیهٔ پخت', 'کورهٔ تونلی رولری', 'DEMO-KILN'],
            ['CN', 'ناحیهٔ سورت و بسته‌بندی', 'نوار نقالهٔ سورت', 'DEMO-PACK'],
        ] as [$type, $zoneLabel, $assetLabel, $familyCode]) {
            $zone = $this->location($factory, $line, 'DEMO-Z-'.$unitCode.'-'.$type, $zoneLabel.' '.$label);
            $this->asset($factory, $zone, 'DEMO-TOPO-'.$type.$unitCode, $type, $unitCode, $familyCode, $assetLabel.' '.$label);
        }
    }

    private function location(Factory $factory, ?Location $parent, string $code, string $name): Location
    {
        return Location::firstOrCreate(
            ['factory_id' => $factory->id, 'code' => $code],
            ['name' => $name, 'parent_id' => $parent?->id],
        );
    }

    private function asset(Factory $factory, Location $location, string $serial, string $type, string $unit, string $familyCode, string $name): void
    {
        $equipment = $factory->equipment();
        $code = '99'.$type.$unit.'81';

        if ($equipment->where('serial_number', $serial)->exists()) {
            return;
        }

        $factory->equipment()->create([
            'code' => $code,
            'serial_number' => $serial,
            'name' => $name,
            'location_id' => $location->id,
            'equipment_family_id' => EquipmentFamily::where('code', $familyCode)->value('id'),
        ]);
    }
}
