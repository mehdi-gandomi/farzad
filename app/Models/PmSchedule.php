<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'factory_id',
    'equipment_id',
    'equipment_family_id',
    'title',
    'pm_level',
    'frequency_type',
    'section_id',
    'frequency_value',
    'equipment_meter_id',
    'meter_due_value',
    'last_generated_at',
    'next_due_at',
    'is_active',
])]
class PmSchedule extends Model
{
    public static function booted(): void
    {
        static::saving(function (self $schedule): void {
            if ($schedule->frequency_type !== 'meter_based') {
                return;
            }

            $matches = $schedule->meter()->where('factory_id', $schedule->factory_id)
                ->where('equipment_id', $schedule->equipment_id)->exists();
            if (! $matches || ($schedule->meter_due_value === null ? $schedule->is_active : $schedule->meter_due_value < 1)
                || $schedule->meter_due_value > EquipmentMeter::MAX_VALUE || $schedule->frequency_value < 1
                || $schedule->next_due_at !== null) {
                throw ValidationException::withMessages([
                    'equipment_meter_id' => __('meter.invalid_plan'),
                ]);
            }
        });
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $due): void {
            $due->where(fn (Builder $calendar) => $calendar->where('frequency_type', '!=', 'meter_based')
                ->where('next_due_at', '<=', now()))
                ->orWhere(fn (Builder $meterPlan) => $meterPlan->where('frequency_type', 'meter_based')
                    ->whereHas('meter', fn (Builder $meter) => $meter->whereColumn('equipment_meters.factory_id', 'pm_schedules.factory_id')
                        ->whereColumn('equipment_meters.equipment_id', 'pm_schedules.equipment_id')
                        ->whereColumn('equipment_meters.current_value', '>=', 'pm_schedules.meter_due_value')));
        });
    }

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
            ->where('frequency_type', '!=', 'meter_based')
            ->where('factory_id', $this->factory_id)
            ->where('is_active', true)
            ->where('next_due_at', $expectedDueDate)
            ->where('frequency_type', $this->frequency_type)
            ->where('frequency_value', $this->frequency_value)
            ->update(['next_due_at' => $this->nextDueAfter(Carbon::parse($expectedDueDate))]) === 1;
    }

    public function generateOccurrence(User $reporter, bool $onlyWhenDue = false): bool
    {
        if ($this->frequency_type === 'meter_based') {
            return $this->generateMeterOccurrence($reporter);
        }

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

            $schedule->createOrder($reporter, $schedule->next_due_at, $onlyWhenDue);

            $generatedAt = now();
            $schedule->update([
                'last_generated_at' => $generatedAt,
                'next_due_at' => $schedule->nextDueAfter($schedule->next_due_at),
            ]);

            return true;
        }, attempts: 3);
    }

    private function generateMeterOccurrence(User $reporter): bool
    {
        return DB::transaction(function () use ($reporter): bool {
            $schedule = $this->newQuery()->where('factory_id', $this->factory_id)
                ->where('is_active', true)->where('frequency_type', 'meter_based')
                ->where('frequency_value', $this->frequency_value)->where('equipment_meter_id', $this->equipment_meter_id)
                ->where('meter_due_value', $this->meter_due_value)->lockForUpdate()->find($this->getKey());
            if ($schedule === null || $schedule->meter_due_value === null || $schedule->frequency_value < 1) {
                return false;
            }

            $meter = $schedule->meter()->where('factory_id', $schedule->factory_id)
                ->where('equipment_id', $schedule->equipment_id)->lockForUpdate()->first();
            if ($meter?->current_value === null || $meter->current_value < $schedule->meter_due_value) {
                return false;
            }

            $schedule->createOrder(
                $reporter,
                now(),
                onlyWhenDue: true,
                details: __('meter.trigger_details', [
                    'name' => $meter->name,
                    'actual' => $meter->current_value,
                    'threshold' => $schedule->meter_due_value,
                    'unit' => $meter->unit,
                ]),
            );

            // Keep the original threshold grid, but don't create duplicate backlog orders for one reading.
            $next = $schedule->meter_due_value + (intdiv($meter->current_value - $schedule->meter_due_value, $schedule->frequency_value) + 1)
                * $schedule->frequency_value;
            $exhausted = $next > EquipmentMeter::MAX_VALUE;
            $schedule->update([
                'last_generated_at' => now(),
                'meter_due_value' => $exhausted ? null : $next,
                'is_active' => ! $exhausted,
            ]);

            return true;
        }, attempts: 3);
    }

    private function createOrder(User $reporter, Carbon $plannedStart, bool $onlyWhenDue, ?string $details = null): void
    {
        $description = $onlyWhenDue
            ? "دستور کار PM خودکار — {$this->title}"
            : "دستور کار PM — {$this->title}";
        $request = WorkRequest::create([
            'factory_id' => $this->factory_id,
            'equipment_id' => $this->equipment_id,
            'request_type' => 'service',
            'section_id' => $this->section()->where('factory_id', $this->factory_id)->value('id'),
            'action_type' => 'pm',
            'priority' => 'medium',
            'status' => 'open',
            'requested_by' => $reporter->id,
            'description' => $details === null ? $description : $description."\n".$details,
        ]);

        $request->workOrder()->create([
            'status' => 'pending',
            'pm_level' => $this->pm_level,
            'planned_start' => $plannedStart,
        ]);
    }

    protected function casts(): array
    {
        return [
            'last_generated_at' => 'datetime',
            'next_due_at' => 'datetime',
            'is_active' => 'boolean',
            'meter_due_value' => 'integer',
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

    public function meter(): BelongsTo
    {
        return $this->belongsTo(EquipmentMeter::class, 'equipment_meter_id');
    }

    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }
}
