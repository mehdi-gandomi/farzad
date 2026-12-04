<?php

namespace App\Console\Commands;

use App\Models\AttendanceDevice;
use App\Models\Factory;
use App\Services\HumanResources\AttendanceImportException;
use App\Services\HumanResources\ImportAttendanceCsv;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ImportAttendanceEvents extends Command
{
    protected $signature = 'attendance:import {factory : Factory slug} {device : Device code inside the factory} {file : Local CSV path} {--apply : Persist the validated batch} {--dry-run : Validate without writing (default)}';

    protected $description = 'Validate or import a device-neutral batch of attendance events';

    public function handle(ImportAttendanceCsv $importer): int
    {
        if ($this->option('apply') && $this->option('dry-run')) {
            $this->error(__('attendance.import.choose_mode'));

            return self::FAILURE;
        }

        $factory = Factory::query()->where('slug', $this->argument('factory'))->first();
        if (! $factory) {
            $this->error(__('attendance.import.factory_missing'));

            return self::FAILURE;
        }

        $device = AttendanceDevice::query()->where('factory_id', $factory->id)
            ->where('code', $this->argument('device'))->first();
        if (! $device) {
            $this->error(__('attendance.import.device_missing'));

            return self::FAILURE;
        }

        $dryRun = ! $this->option('apply');

        try {
            $stats = $importer->handle($factory, $device, $this->argument('file'), $dryRun);
        } catch (AttendanceImportException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (ModelNotFoundException) {
            $this->error(__('attendance.import.device_missing'));

            return self::FAILURE;
        }

        $this->info(__($dryRun ? 'attendance.import.dry_result' : 'attendance.import.apply_result', $stats));

        return self::SUCCESS;
    }
}
