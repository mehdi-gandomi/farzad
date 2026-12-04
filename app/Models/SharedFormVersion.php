<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

#[Fillable(['published_by', 'number', 'target_panel', 'target_role_ids', 'definition'])]
class SharedFormVersion extends Model
{
    protected function casts(): array
    {
        return ['number' => 'integer', 'target_role_ids' => 'array', 'definition' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Published form versions are immutable.'));
        static::deleting(fn () => throw new LogicException('Published form versions are immutable.'));
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(SharedForm::class, 'shared_form_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(SharedFormSubmission::class);
    }
}
