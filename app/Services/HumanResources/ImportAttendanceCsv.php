<?php

namespace App\Services\HumanResources;

use App\Models\AttendanceDevice;
use App\Models\Factory;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportAttendanceCsv
{
    public const COLUMNS = ['source_event_id', 'external_employee_id', 'occurred_at', 'direction'];

    public const MAX_ROWS = 5000;

    public const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_RECORD_BYTES = 4096;

    public function __construct(private RecordAttendanceEvent $recorder) {}

    /** @return array{rows: int, new: int, duplicates: int} */
    public function handle(Factory $factory, AttendanceDevice $device, string $path, bool $dryRun = true): array
    {
        if ($device->factory_id !== $factory->id) {
            throw new AttendanceImportException(__('attendance.import.device_missing'));
        }

        $records = $this->parse($path);

        return DB::transaction(function () use ($factory, $device, $records, $dryRun): array {
            // Acquire the source lock once per batch, including during validation-only checks.
            AttendanceDevice::query()->where('factory_id', $factory->id)->lockForUpdate()->findOrFail($device->id);

            $stats = ['rows' => count($records), 'new' => 0, 'duplicates' => 0];

            foreach ($records as $row => [$sourceId, $externalId, $instant, $direction]) {
                try {
                    // In dry-run the recorder does not persist, so same-file replays need no second lookup.
                    if ($instant === null) {
                        $stats['duplicates']++;

                        continue;
                    }

                    $event = $this->recorder->handle($factory, $device->id, $sourceId, $externalId, $instant, $direction, $dryRun);
                } catch (ModelNotFoundException) {
                    throw AttendanceImportException::atRow($row, __('attendance.import.employee_unmapped'));
                } catch (ValidationException $exception) {
                    throw AttendanceImportException::atRow($row, isset($exception->errors()['source_event_id'])
                        ? __('attendance.source_conflict')
                        : __('attendance.inactive_source'));
                }

                $stats[$event->wasRecentlyCreated || ! $event->exists ? 'new' : 'duplicates']++;
            }

            return $stats;
        }, attempts: 3);
    }

    /** @return array<int, array{string, string, ?DateTimeImmutable, string}> */
    private function parse(string $path): array
    {
        if (! stream_is_local($path) || ! is_file($path) || is_link($path)) {
            throw new AttendanceImportException(__('attendance.import.invalid_file'));
        }

        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new AttendanceImportException(__('attendance.import.invalid_file'));
        }

        try {
            $stat = fstat($stream);
            if ($stat === false || $stat['size'] > self::MAX_BYTES) {
                throw new AttendanceImportException(__('attendance.import.file_limit'));
            }

            if (fread($stream, 3) !== "\xEF\xBB\xBF") {
                rewind($stream);
            }

            if (fgetcsv($stream, self::MAX_RECORD_BYTES, escape: '') !== self::COLUMNS) {
                throw new AttendanceImportException(__('attendance.import.header'));
            }

            $records = [];
            $seen = [];
            $row = 1;

            while (($fields = fgetcsv($stream, self::MAX_RECORD_BYTES, escape: '')) !== false) {
                $row++;
                if (count($records) >= self::MAX_ROWS || ftell($stream) > self::MAX_BYTES) {
                    throw new AttendanceImportException(__('attendance.import.file_limit'));
                }
                if (count($fields) !== 4) {
                    throw AttendanceImportException::atRow($row, __('attendance.import.invalid_row'));
                }

                [$sourceId, $externalId, $timestamp, $direction] = $fields;
                if ($sourceId === null || ! preg_match('/\A[A-Za-z0-9._:-]{1,150}\z/', $sourceId) || ! $this->validIdentifier($externalId, 100)) {
                    throw AttendanceImportException::atRow($row, __('attendance.import.invalid_id'));
                }
                if (! in_array($direction, ['in', 'out', 'unknown'], true)) {
                    throw AttendanceImportException::atRow($row, __('attendance.import.invalid_direction'));
                }

                $instant = $this->instant($timestamp);
                if ($instant === null) {
                    throw AttendanceImportException::atRow($row, __('attendance.import.invalid_timestamp'));
                }

                $normalized = [$sourceId, $externalId, $instant->getTimestamp(), $direction];
                // Surface case collisions consistently even on case-insensitive storage.
                $sourceKey = ':'.strtolower($sourceId);
                if (isset($seen[$sourceKey])) {
                    if ($seen[$sourceKey] !== $normalized) {
                        throw AttendanceImportException::atRow($row, __('attendance.source_conflict'));
                    }

                    $records[$row] = [$sourceId, $externalId, null, $direction];
                } else {
                    $seen[$sourceKey] = $normalized;
                    $records[$row] = [$sourceId, $externalId, $instant, $direction];
                }
            }

            if ($records === []) {
                throw new AttendanceImportException(__('attendance.import.empty'));
            }

            return $records;
        } finally {
            fclose($stream);
        }
    }

    private function instant(?string $value): ?DateTimeImmutable
    {
        if ($value === null || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}(?:Z|[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00))\z/', $value)
            || str_ends_with($value, '-00:00') || (int) substr($value, 0, 4) > 9998) {
            return null;
        }

        $normalized = str_ends_with($value, 'Z') ? substr($value, 0, -1).'+00:00' : $value;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $normalized);

        return $date !== false && $date->getTimestamp() >= 0 && $date->format('Y-m-d\TH:i:sP') === $normalized ? $date : null;
    }

    private function validIdentifier(?string $value, int $maximum): bool
    {
        return $value !== null && $value !== '' && trim($value) === $value && mb_check_encoding($value, 'UTF-8')
            && mb_strlen($value) <= $maximum && preg_match('/[\p{C}\p{Zl}\p{Zp}]/u', $value) === 0;
    }
}
