<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['factory_id', 'name', 'start_time', 'end_time', 'crosses_midnight'])]
class Shift extends Model
{
    protected function casts(): array
    {
        return ['crosses_midnight' => 'boolean'];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function userShifts(): HasMany
    {
        return $this->hasMany(UserShift::class);
    }
}
