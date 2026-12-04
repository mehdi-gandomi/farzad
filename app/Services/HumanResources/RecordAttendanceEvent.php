<?php

namespace App\Services\HumanResources;

use App\Models\AttendanceDevice;
use App\Models\AttendanceEmployeeMapping;
use App\Models\AttendanceEvent;
use App\Models\Factory;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordAttendanceEvent
{
    /**
     * Integration boundary for a future authenticated importer. The caller must parse any
     * device-local clock value into an instant before calling, and supply a stable event ID.
     */
    public function handle(Factory $factory, int $deviceId, string $sourceEventId, string $externalEmployeeId, DateTimeInterface $occurredAt, string $direction = 'unknown', bool $dryRun = false): AttendanceEvent
    {
        validator([
            'source_event_id' => $sourceEventId,
            'external_employee_id' => $externalEmployeeId,
            'direction' => $direction,
        ], [
            'source_event_id' => ['required', 'string', 'max:150'],
            'external_employee_id' => ['required', 'string', 'max:100'],
            'direction' => ['required', 'in:in,out,unknown'],
        ])->validate();

        $instant = CarbonImmutable::instance($occurredAt)->utc()->format('Y-m-d H:i:s');

        return DB::transaction(function () use ($factory, $deviceId, $sourceEventId, $externalEmployeeId, $instant, $direction, $dryRun): AttendanceEvent {
            $device = AttendanceDevice::query()->where('factory_id', $factory->id)->lockForUpdate()->findOrFail($deviceId);
            $mapping = AttendanceEmployeeMapping::query()->where('factory_id', $factory->id)
                ->where('attendance_device_id', $device->id)
                ->where('external_employee_id', $externalEmployeeId)
                ->whereHas('employee', fn ($query) => $query->where('factory_id', $factory->id))
                ->lockForUpdate()->firstOrFail();

            // Some production collations compare identifiers case- or accent-insensitively.
            if ($mapping->external_employee_id !== $externalEmployeeId) {
                throw (new ModelNotFoundException)->setModel(AttendanceEmployeeMapping::class);
            }

            $existing = AttendanceEvent::query()->where('attendance_device_id', $deviceId)
                ->where('source_event_id', $sourceEventId)->first();

            if ($existing) {
                if ($existing->source_event_id !== $sourceEventId || $existing->attendance_employee_mapping_id !== $mapping->id
                    || $existing->getRawOriginal('occurred_at') !== $instant || $existing->direction !== $direction) {
                    throw ValidationException::withMessages(['source_event_id' => __('attendance.source_conflict')]);
                }

                return $existing;
            }

            if (! $device->is_active || ! $mapping->is_active) {
                throw ValidationException::withMessages(['external_employee_id' => __('attendance.inactive_source')]);
            }

            $event = new AttendanceEvent([
                'factory_id' => $factory->id,
                'attendance_device_id' => $device->id,
                'attendance_employee_mapping_id' => $mapping->id,
                'employee_id' => $mapping->employee_id,
                'source_event_id' => $sourceEventId,
                'occurred_at' => $instant,
                'direction' => $direction,
                'created_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s'),
            ]);

            if (! $dryRun) {
                $event->saveOrFail();
            }

            return $event;
        }, attempts: 3);
    }
}
