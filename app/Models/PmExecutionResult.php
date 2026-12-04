<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'work_order_id',
    'pm_checklist_item_id',
    'result',
    'measured_value',
    'notes',
    'fault_priority',
])]
class PmExecutionResult extends Model
{
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(PmChecklistItem::class, 'pm_checklist_item_id');
    }
}
