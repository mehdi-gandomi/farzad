<?php

namespace App\Services\Cmms;

use App\Models\EquipmentMeter;
use App\Models\EquipmentMeterReading;
use App\Models\Factory;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordEquipmentMeterReading
{
    public function handle(Factory $factory, int $meterId, User $actor, int $value, DateTimeInterface $observedAt): EquipmentMeterReading
    {
        $at = CarbonImmutable::instance($observedAt)->utc()->startOfSecond();

        if ($value < 0 || $value > EquipmentMeter::MAX_VALUE || $at->isFuture()) {
            throw ValidationException::withMessages(['value' => __('meter.invalid_reading')]);
        }

        return DB::transaction(function () use ($factory, $meterId, $actor, $value, $at): EquipmentMeterReading {
            $meter = EquipmentMeter::query()->where('factory_id', $factory->id)
                ->lockForUpdate()->findOrFail($meterId);
            if ($meter->last_read_at !== null && $at->lessThanOrEqualTo($meter->last_read_at)) {
                throw ValidationException::withMessages(['observed_at' => __('meter.stale_reading')]);
            }
            if ($meter->current_value !== null && $value < $meter->current_value) {
                throw ValidationException::withMessages(['value' => __('meter.decreased_reading')]);
            }

            $reading = $meter->readings()->create([
                'value' => $value,
                'observed_at' => $at,
                'recorded_by' => $actor->id,
            ]);
            $meter->forceFill(['current_value' => $value, 'last_read_at' => $at])->save();

            return $reading;
        }, attempts: 3);
    }
}
