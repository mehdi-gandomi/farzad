<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['factory_id', 'attendance_device_id', 'employee_id', 'external_employee_id', 'is_active'])]
class AttendanceEmployeeMapping extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $mapping): void {
            if (! $mapping->device()->where('factory_id', $mapping->factory_id)->exists()
                || ! $mapping->employee()->where('factory_id', $mapping->factory_id)->exists()) {
                throw new LogicException('Attendance mappings must belong to one factory.');
            }
        });

        static::deleting(static function (): never {
            throw new LogicException('Attendance mappings must be deactivated, not deleted.');
        });

        static::updating(function (self $mapping): void {
            // Reserve a source identity permanently; reassigning it would reinterpret delayed events.
            if ($mapping->isDirty(['factory_id', 'attendance_device_id', 'employee_id', 'external_employee_id'])) {
                throw new LogicException('Attendance mapping identities cannot be changed.');
            }
        });
    }

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
