<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['submitted_by', 'response_token', 'answers'])]
class SharedFormSubmission extends Model
{
    protected function casts(): array
    {
        return ['answers' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Submitted forms are immutable.'));
        static::deleting(fn () => throw new LogicException('Submitted forms are immutable.'));
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(SharedFormVersion::class, 'shared_form_version_id');
    }
}
