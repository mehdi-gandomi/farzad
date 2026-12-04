<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['value', 'observed_at', 'recorded_by'])]
class EquipmentMeterReading extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['value' => 'integer', 'observed_at' => 'immutable_datetime'];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
