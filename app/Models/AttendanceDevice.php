<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['factory_id', 'code', 'name', 'timezone', 'is_active'])]
class AttendanceDevice extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(AttendanceEmployeeMapping::class);
    }
}
