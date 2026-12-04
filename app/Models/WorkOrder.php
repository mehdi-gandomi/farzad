<?php

namespace App\Models;

use App\Services\Cmms\ShiftResolver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable([
    'work_request_id',
    'assigned_to',
    'shift_id',
    'deferred_to_shift_id',
    'defer_note',
    'status',
    'pm_level',
    'planned_start',
    'start_time',
    'end_time',
    'delay_reason',
    'delay_duration_hours',
    'work_description',
    'completed_tasks',
    'supervisor_name',
    'handover_receiver',
    'handover_unit',
    'notes',
    'repair_requires_manpower',
    'estimated_repair_hours',
])]
class WorkOrder extends Model
{
    protected function casts(): array
    {
        return ['completed_tasks' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $order): void {
            if ($order->exists && $order->isDirty('status')) {
                $closeout = $order->latestCloseout()->first();
                abort_if($closeout?->awaitingReview(), 409);
                abort_if($closeout?->state === WorkOrderCloseout::APPROVED
                    && $order->getOriginal('status') === 'completed', 409);
                if ($order->status === 'completed'
                    && ($order->workRequest?->section_id !== null || $order->workRequest?->work_priority === 'critical')) {
                    abort_unless($closeout?->state === WorkOrderCloseout::APPROVED, 409);
                }
            }

            if ($order->isDirty('status') && $order->status === 'in_progress' && $order->start_time === null) {
                $order->start_time = now();
            }
        });

        static::creating(function (self $order): void {
            $factory = $order->workRequest?->factory;

            if ($order->shift_id === null && $factory !== null) {
                $order->shift_id = app(ShiftResolver::class)->currentShiftFor($factory)?->id;
            }
        });
    }

    public function closeouts(): HasMany
    {
        return $this->hasMany(WorkOrderCloseout::class);
    }

    public function latestCloseout(): HasOne
    {
        return $this->hasOne(WorkOrderCloseout::class)->latestOfMany();
    }

    public function workRequest(): BelongsTo
    {
        return $this->belongsTo(WorkRequest::class);
    }

    public function owningFactory(): HasOneThrough
    {
        return $this->hasOneThrough(Factory::class, WorkRequest::class, 'id', 'id', 'work_request_id', 'factory_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function deferredToShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'deferred_to_shift_id');
    }

    public function labors(): HasMany
    {
        return $this->hasMany(WorkOrderLabor::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(WorkOrderAttachment::class);
    }

    /** @param list<string> $paths */
    public function addAttachmentPaths(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            $this->attachments()->firstOrCreate(['path' => $path]);
        }
    }

    public function partRequests(): HasMany
    {
        return $this->hasMany(PartRequest::class);
    }

    public function permits(): HasMany
    {
        return $this->hasMany(PermitToWork::class);
    }

    public function pmResults(): HasMany
    {
        return $this->hasMany(PmExecutionResult::class);
    }
}
