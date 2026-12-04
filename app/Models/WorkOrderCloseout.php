<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['section_id', 'submitted_by', 'submitter_name', 'manager_required', 'state', 'report'])]
class WorkOrderCloseout extends Model
{
    public const SUPERVISOR = 'awaiting_supervisor';

    public const MANAGER = 'awaiting_manager';

    public const RETURNED = 'returned';

    public const APPROVED = 'approved';

    protected function casts(): array
    {
        return ['manager_required' => 'boolean', 'report' => 'array'];
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(WorkOrderCloseoutDecision::class);
    }

    public function awaitingReview(): bool
    {
        return in_array($this->state, [self::SUPERVISOR, self::MANAGER], true);
    }
}
