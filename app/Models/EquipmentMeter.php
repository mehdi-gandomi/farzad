<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable(['factory_id', 'equipment_id', 'name', 'unit'])]
class EquipmentMeter extends Model
{
    // Bounded by PHP's exact integer range (and JavaScript's safe integer range).
    public const MAX_VALUE = 999_999_999_999;

    protected static function booted(): void
    {
        static::saving(function (self $meter): void {
            if (($meter->exists && $meter->isDirty(['factory_id', 'equipment_id', 'unit']))
                || ! Equipment::query()->where('factory_id', $meter->factory_id)->whereKey($meter->equipment_id)->exists()) {
                throw ValidationException::withMessages([
                    'equipment_id' => __('meter.invalid_equipment'),
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return ['current_value' => 'integer', 'last_read_at' => 'immutable_datetime'];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(EquipmentMeterReading::class);
    }
}
