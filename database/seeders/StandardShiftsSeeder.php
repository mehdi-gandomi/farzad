<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class StandardShiftsSeeder extends Seeder
{
    public function run(): void
    {
        Factory::query()->eachById(function (Factory $factory): void {
            foreach ([
                ['شیفت صبح', '06:00:00', '14:00:00', false],
                ['شیفت عصر', '14:00:00', '22:00:00', false],
                ['شیفت شب', '22:00:00', '06:00:00', true],
            ] as [$name, $start, $end, $crossesMidnight]) {
                Shift::query()->firstOrCreate(
                    ['factory_id' => $factory->id, 'name' => $name],
                    ['start_time' => $start, 'end_time' => $end, 'crosses_midnight' => $crossesMidnight],
                );
            }
        });
    }
}
