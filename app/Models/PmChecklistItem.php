<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'equipment_family_id',
    'pm_level',
    'inspection_group',
    'item_title',
    'description',
    'standard_value',
    'unit',
    'requires_measurement',
    'sort_order',
    'is_active',
])]
class PmChecklistItem extends Model
{
    protected function casts(): array
    {
        return [
            'requires_measurement' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }

    public function executionResults(): HasMany
    {
        return $this->hasMany(PmExecutionResult::class);
    }
}
