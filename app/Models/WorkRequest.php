<?php

namespace App\Models;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

#[Fillable([
    'factory_id',
    'equipment_id',
    'failure_mode_id',
    'section_id',
    'reported_section_id',
    'equipment_location',
    'request_type',
    'action_type',
    'work_type',
    'work_location',
    'contractor_name',
    'priority',
    'description',
    'fault_description',
    'status',
    'requested_by',
    'has_problem',
    'close_note',
    'technical_notes',
    'root_cause',
    'work_priority',
])]
class WorkRequest extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            $section = $request->reportedSection()->where('factory_id', $request->factory_id)->first();

            if ($section?->manager_id !== null) {
                $request->section_id = $section->id;
                $request->status = 'assigned';
            }
        });

        static::saving(function (self $request): void {
            if ($request->isDirty('work_location') && $request->work_location === 'internal') {
                $request->contractor_name = null;
            }
        });

        static::created(function (self $request): void {
            $section = $request->section()->where('factory_id', $request->factory_id)->first();
            $manager = $section?->manager;

            if ($manager !== null) {
                Notification::make()
                    ->title(__('گزارش خرابی جدید'))
                    ->body(e(implode(' · ', [
                        $request->requester?->name,
                        $section->name,
                        $request->description,
                        $request->created_at
                            ? CalendarUtils::convertNumbers(Jalalian::fromDateTime($request->created_at)->format('Y/m/d H:i'))
                            : null,
                    ])))
                    ->sendToDatabase($manager);
            }
        });
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function failureMode(): BelongsTo
    {
        return $this->belongsTo(FailureMode::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function reportedSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'reported_section_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function technicalReview(): HasOne
    {
        return $this->hasOne(WorkRequestReview::class);
    }

    public function workOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class);
    }
}
