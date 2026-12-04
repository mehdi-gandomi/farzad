<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['equipment_family_id', 'title', 'code', 'severity'])]
class FailureMode extends Model
{
    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }

    public function workRequests(): HasMany
    {
        return $this->hasMany(WorkRequest::class);
    }
}
