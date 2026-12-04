<?php

namespace Database\Seeders;

use App\Models\EquipmentFamily;
use App\Models\FailureMode;
use Illuminate\Database\Seeder;

class FarzadTileEquipmentFamiliesSeeder extends Seeder
{
    public function run(): void
    {
        $families = [
            [
                'name' => 'بالمیل',
                'code' => 'BALL-MILL',
                'description' => 'Ball Mill - آسیاب گلوله‌ای',
                'failure_modes' => [
                    ['title' => 'شکستگی آستر', 'severity' => 'high'],
                    ['title' => 'نشتی دوغاب', 'severity' => 'medium'],
                    ['title' => 'خرابی موتور', 'severity' => 'critical'],
                    ['title' => 'خرابی گیربکس', 'severity' => 'high'],
                ],
            ],
            [
                'name' => 'کوره تونلی',
                'code' => 'TUNNEL-KILN',
                'description' => 'Tunnel Kiln - کوره تونلی پخت کاشی',
                'failure_modes' => [
                    ['title' => 'خرابی مشعل', 'severity' => 'critical'],
                    ['title' => 'انسداد رولیک', 'severity' => 'high'],
                    ['title' => 'خرابی فن', 'severity' => 'medium'],
                    ['title' => 'خرابی ترموکوپل', 'severity' => 'medium'],
                ],
            ],
            [
                'name' => 'پرس',
                'code' => 'PRESS',
                'description' => 'Press - پرس هیدرولیک تولید کاشی',
                'failure_modes' => [
                    ['title' => 'خرابی پمپ هیدرولیک', 'severity' => 'critical'],
                    ['title' => 'خرابی قالب', 'severity' => 'high'],
                    ['title' => 'خرابی سیلندر', 'severity' => 'high'],
                ],
            ],
            [
                'name' => 'اسپری درایر',
                'code' => 'SPRAY-DRYER',
                'description' => 'Spray Dryer - خشک‌کن اسپری',
                'failure_modes' => [
                    ['title' => 'انسداد نازل', 'severity' => 'high'],
                    ['title' => 'خرابی پمپ', 'severity' => 'medium'],
                    ['title' => 'خرابی فیلتر', 'severity' => 'low'],
                ],
            ],
            [
                'name' => 'خط لعاب',
                'code' => 'GLAZING-LINE',
                'description' => 'Glazing Line - خط لعاب‌کاری',
                'failure_modes' => [
                    ['title' => 'انسداد لوله', 'severity' => 'medium'],
                    ['title' => 'خرابی موتور نوار', 'severity' => 'high'],
                    ['title' => 'خرابی پمپ لعاب', 'severity' => 'medium'],
                ],
            ],
        ];

        foreach ($families as $familyData) {
            $modes = $familyData['failure_modes'];
            unset($familyData['failure_modes']);

            $family = EquipmentFamily::firstOrCreate(
                ['code' => $familyData['code']],
                $familyData
            );

            foreach ($modes as $mode) {
                FailureMode::firstOrCreate(
                    [
                        'equipment_family_id' => $family->id,
                        'title' => $mode['title'],
                    ],
                    $mode
                );
            }
        }
    }
}
