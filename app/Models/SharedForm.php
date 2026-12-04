<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['factory_id', 'created_by', 'draft', 'draft_revision', 'archived_at'])]
class SharedForm extends Model
{
    protected function casts(): array
    {
        return ['draft' => 'array', 'draft_revision' => 'integer', 'archived_at' => 'datetime'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SharedFormVersion::class);
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(SharedFormVersion::class)->latestOfMany('number');
    }
}
