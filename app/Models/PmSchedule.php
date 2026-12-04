<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'factory_id',
    'equipment_id',
    'equipment_family_id',
    'title',
    'pm_level',
    'frequency_type',
    'section_id',
    'frequency_value',
    'last_generated_at',
    'next_due_at',
    'is_active',
])]
class PmSchedule extends Model
{
    public function nextDueAfter(Carbon $base): Carbon
    {
        return match ($this->frequency_type) {
            'weekly' => $base->copy()->addWeeks($this->frequency_value),
            'monthly' => $base->copy()->addMonths($this->frequency_value),
            'hours_based' => $base->copy()->addHours($this->frequency_value),
            default => $base->copy()->addDays($this->frequency_value),
        };
    }

    public function skipOccurrence(string $expectedDueDate): bool
    {
        return $this->newQuery()
            ->whereKey($this->getKey())
            ->where('factory_id', $this->factory_id)
            ->where('is_active', true)
            ->where('next_due_at', $expectedDueDate)
            ->where('frequency_type', $this->frequency_type)
            ->where('frequency_value', $this->frequency_value)
            ->update(['next_due_at' => $this->nextDueAfter(Carbon::parse($expectedDueDate))]) === 1;
    }

    public function generateOccurrence(User $reporter, bool $onlyWhenDue = false): bool
    {
        return DB::transaction(function () use ($reporter, $onlyWhenDue): bool {
            $schedule = $this->newQuery()
                ->where('factory_id', $this->factory_id)
                ->where('is_active', true)
                ->whereNotNull('next_due_at')
                ->where('next_due_at', $this->next_due_at)
                ->where('frequency_type', $this->frequency_type)
                ->where('frequency_value', $this->frequency_value)
                ->when($onlyWhenDue, fn ($query) => $query->where('next_due_at', '<=', now()))
                ->lockForUpdate()
                ->find($this->getKey());

            if ($schedule === null) {
                return false;
            }

            $request = WorkRequest::create([
                'factory_id' => $schedule->factory_id,
                'equipment_id' => $schedule->equipment_id,
                'request_type' => 'service',
                'section_id' => $schedule->section()->where('factory_id', $schedule->factory_id)->value('id'),
                'action_type' => 'pm',
                'priority' => 'medium',
                'status' => 'open',
                'requested_by' => $reporter->id,
                'description' => $onlyWhenDue
                    ? "دستور کار PM خودکار — {$schedule->title}"
                    : "دستور کار PM — {$schedule->title}",
            ]);

            $request->workOrder()->create([
                'status' => 'pending',
                'pm_level' => $schedule->pm_level,
                'planned_start' => $schedule->next_due_at,
            ]);

            $generatedAt = now();
            $schedule->update([
                'last_generated_at' => $generatedAt,
                'next_due_at' => $schedule->nextDueAfter($schedule->next_due_at),
            ]);

            return true;
        }, attempts: 3);
    }

    protected function casts(): array
    {
        return [
            'last_generated_at' => 'datetime',
            'next_due_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }
}
