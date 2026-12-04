<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable([
    'user_id',
    'shift_id',
    'section_id',
    'shift_type',
    'effective_from',
    'effective_until',
    'created_by',
])]
class UserShift extends Model
{
    public function owningFactory(): HasOneThrough
    {
        return $this->hasOneThrough(Factory::class, Section::class, 'id', 'id', 'section_id', 'factory_id');
    }

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
