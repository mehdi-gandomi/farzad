<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject', 'body', 'direction', 'priority', 'confidentiality', 'external_party', 'external_reference', 'due_on', 'attachment_paths'])]
class AutomationLetter extends Model
{
    public const DRAFT = 'draft';

    public const REGISTERED = 'registered';

    public const ARCHIVED = 'archived';

    protected function casts(): array
    {
        return [
            'attachment_paths' => 'array',
            'due_on' => 'date',
            'registered_at' => 'datetime',
            'read_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function registryNumber(): ?string
    {
        return $this->registry_serial === null ? null : sprintf('AUT-%06d', $this->registry_serial);
    }

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AutomationLetterEvent::class);
    }
}
