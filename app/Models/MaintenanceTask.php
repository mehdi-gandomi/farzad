<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['equipment_family_id', 'title', 'estimated_minutes', 'pm_level', 'inspection_group'])]
class MaintenanceTask extends Model
{
    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }
}
