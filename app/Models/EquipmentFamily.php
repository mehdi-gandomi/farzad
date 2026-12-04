<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'description', 'group_name', 'technical_data'])]
class EquipmentFamily extends Model
{
    protected function casts(): array
    {
        return ['technical_data' => 'array'];
    }

    public function failureModes(): HasMany
    {
        return $this->hasMany(FailureMode::class);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class);
    }
}
