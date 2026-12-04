<?php

use App\Models\AttendanceDevice;
use App\Models\AttendanceEmployeeMapping;
use App\Models\AttendanceEvent;
use App\Models\Employee;
use App\Models\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    app()->setLocale('en');
    $this->factory = Factory::factory()->create(['slug' => 'import-test']);
    $this->device = AttendanceDevice::create([
        'factory_id' => $this->factory->id, 'code' => 'gate-a', 'name' => 'Gate A', 'timezone' => 'Asia/Tehran',
    ]);
    $employee = Employee::create(['factory_id' => $this->factory->id, 'name' => 'Test Employee', 'personnel_number' => '01']);
    AttendanceEmployeeMapping::create([
        'factory_id' => $this->factory->id, 'attendance_device_id' => $this->device->id,
        'employee_id' => $employee->id, 'external_employee_id' => '0092',
    ]);
    $directory = sys_get_temp_dir();
    $this->attendanceCsvPath = tempnam($directory, 'attendance-test-');
});

afterEach(function (): void {
    if (isset($this->attendanceCsvPath) && is_file($this->attendanceCsvPath)) {
        unlink($this->attendanceCsvPath);
    }
});

function attendanceImportArguments(string $path): array
{
    return ['factory' => 'import-test', 'device' => 'gate-a', 'file' => $path];
}

test('default dry run creates nothing and apply imports UTC data exactly once', function () {
    file_put_contents($this->attendanceCsvPath, implode("\r\n", [
        "\xEF\xBB\xBF".'source_event_id,external_employee_id,occurred_at,direction',
        'P-1,0092,2026-12-01T08:30:00+03:30,in',
        'P-1,0092,2026-12-01T05:00:00Z,in',
        'P-2,0092,2026-12-01T14:00:00Z,out',
    ]));
    $arguments = attendanceImportArguments($this->attendanceCsvPath);

    $this->artisan('attendance:import', $arguments)
        ->expectsOutput('Dry run: 3 rows validated, 2 new, 1 duplicates. Nothing saved.')
        ->assertSuccessful();
    expect(AttendanceEvent::count())->toBe(0);

    $this->artisan('attendance:import', [...$arguments, '--apply' => true])
        ->expectsOutput('Import complete: 3 rows validated, 2 saved, 1 duplicates.')
        ->assertSuccessful();
    expect(AttendanceEvent::orderBy('id')->pluck('source_event_id')->all())->toBe(['P-1', 'P-2'])
        ->and(AttendanceEvent::where('source_event_id', 'P-1')->sole()->getRawOriginal('occurred_at'))->toBe('2026-12-01 05:00:00');

    $this->artisan('attendance:import', [...$arguments, '--apply' => true])
        ->expectsOutput('Import complete: 3 rows validated, 0 saved, 3 duplicates.')
        ->assertSuccessful();
    expect(AttendanceEvent::count())->toBe(2);
});

test('apply rolls back the entire batch if a later mapped row conflicts or cannot be assigned', function () {
    file_put_contents($this->attendanceCsvPath, implode("\n", [
        'source_event_id,external_employee_id,occurred_at,direction',
        'old,0092,2026-12-01T05:00:00Z,in',
    ]));
    $arguments = [...attendanceImportArguments($this->attendanceCsvPath), '--apply' => true];
    $this->artisan('attendance:import', $arguments)->assertSuccessful();

    file_put_contents($this->attendanceCsvPath, implode("\n", [
        'source_event_id,external_employee_id,occurred_at,direction',
        'new,0092,2026-12-01T07:00:00Z,in',
        'old,0092,2026-12-01T05:00:00Z,out',
    ]));
    $this->artisan('attendance:import', $arguments)
        ->expectsOutput('CSV row 3: This source event ID has already been used with different data.')
        ->assertFailed();
    expect(AttendanceEvent::pluck('source_event_id')->all())->toBe(['old']);

    file_put_contents($this->attendanceCsvPath, implode("\n", [
        'source_event_id,external_employee_id,occurred_at,direction',
        'new,0092,2026-12-01T07:00:00Z,in',
        'later,unknown-secret,2026-12-01T09:00:00Z,out',
    ]));
    $this->artisan('attendance:import', $arguments)
        ->expectsOutput('CSV row 3: No matching employee mapping was found for this device.')
        ->doesntExpectOutputToContain('unknown-secret')->assertFailed();
    expect(AttendanceEvent::pluck('source_event_id')->all())->toBe(['old']);
});

test('the import rejects timestamps without valid explicit offsets', function (string $timestamp) {
    file_put_contents($this->attendanceCsvPath, "source_event_id,external_employee_id,occurred_at,direction\nP-1,0092,{$timestamp},in\n");
    $this->artisan('attendance:import', [...attendanceImportArguments($this->attendanceCsvPath), '--apply' => true])
        ->expectsOutput('CSV row 2: Enter a valid RFC 3339 timestamp with seconds and an explicit offset or Z.')
        ->assertFailed();
    expect(AttendanceEvent::count())->toBe(0);
})->with([
    '2026-12-01T08:30:00',
    '2026-02-29T08:30:00Z',
    '2026-12-01T08:30:00-00:00',
    '2026-12-01T08:30:00+14:30',
    '2026-12-01T24:30:00Z',
]);

test('operator receives a safe failure for mixed output modes, unexpected columns or the wrong factory', function () {
    $arguments = attendanceImportArguments($this->attendanceCsvPath);
    $this->artisan('attendance:import', [...$arguments, '--apply' => true, '--dry-run' => true])
        ->expectsOutput('Use either --apply or --dry-run, not both.')->assertFailed();
    file_put_contents($this->attendanceCsvPath, "source_event_id,external_employee_id,occurred_at,direction,ignored\n");
    $this->artisan('attendance:import', $arguments)
        ->expectsOutput('CSV header must be: source_event_id,external_employee_id,occurred_at,direction')->assertFailed();

    Factory::factory()->create(['slug' => 'other']);
    $this->artisan('attendance:import', [...$arguments, 'factory' => 'other', '--apply' => true])
        ->expectsOutput('The device code was not found within this factory.')->assertFailed();
    expect(AttendanceEvent::count())->toBe(0);
});

test('conflicting replays within one file are detected in dry run before touching the database', function () {
    file_put_contents($this->attendanceCsvPath, implode("\n", [
        'source_event_id,external_employee_id,occurred_at,direction',
        'punch-01,0092,2026-12-01T08:30:00+03:30,in',
        'PUNCH-01,0092,2026-12-01T05:00:00Z,in',
    ]));
    $this->artisan('attendance:import', attendanceImportArguments($this->attendanceCsvPath))
        ->expectsOutput('CSV row 3: This source event ID has already been used with different data.')
        ->assertFailed();
    expect(AttendanceEvent::count())->toBe(0);
});
