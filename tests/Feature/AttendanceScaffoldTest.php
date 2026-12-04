<?php

use App\Filament\HumanResources\Resources\Attendance\AttendanceDeviceResource;
use App\Filament\HumanResources\Resources\Attendance\AttendanceEventResource;
use App\Filament\HumanResources\Resources\Attendance\Pages\ManageAttendanceDevices;
use App\Filament\HumanResources\Resources\Attendance\Pages\ManageAttendanceEmployeeMappings;
use App\Models\AttendanceDevice;
use App\Models\AttendanceEmployeeMapping;
use App\Models\AttendanceEvent;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use App\Services\HumanResources\RecordAttendanceEvent;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('workspace HR staff can configure local devices and employee mappings but cannot import or change punches in the UI', function () {
    $actor = User::factory()->create();
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $other = Factory::factory()->create();
    $role = Role::findOrCreate('hr_manager', 'web');
    $actor->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'hr', 'role_id' => $role->id]);
    $this->actingAs($actor);
    $this->get(AttendanceDeviceResource::getUrl('index', panel: 'hr', tenant: $factory))->assertForbidden();
    $role->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'));
    $this->get(AttendanceDeviceResource::getUrl('index', panel: 'hr', tenant: $factory))->assertOk();
    $this->get(AttendanceDeviceResource::getUrl('index', panel: 'hr', tenant: $other))->assertForbidden();

    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($factory);
    Livewire::test(ManageAttendanceDevices::class)->callAction('create', data: [
        'code' => 'clock-a', 'name' => 'دستگاه ورودی', 'timezone' => 'Asia/Tehran', 'is_active' => true,
    ])->assertHasNoActionErrors();
    $device = AttendanceDevice::sole();
    expect($device->factory_id)->toBe($factory->id);

    $employee = Employee::create(['factory_id' => $factory->id, 'name' => 'پرسنل آزمایشی', 'personnel_number' => 'E-1']);
    $outsiderId = DB::table('employees')->insertGetId(['factory_id' => $other->id, 'name' => 'پرسنل کارخانه دیگر', 'personnel_number' => 'E-2']);
    Livewire::test(ManageAttendanceEmployeeMappings::class)->callAction('create', data: [
        'attendance_device_id' => $device->id, 'employee_id' => $outsiderId, 'external_employee_id' => '101',
    ])->assertHasActionErrors(['employee_id']);
    Livewire::test(ManageAttendanceEmployeeMappings::class)->callAction('create', data: [
        'attendance_device_id' => $device->id, 'employee_id' => $employee->id, 'external_employee_id' => '101',
    ])->assertHasNoActionErrors();
    Livewire::test(ManageAttendanceEmployeeMappings::class)->callAction('create', data: [
        'attendance_device_id' => $device->id, 'employee_id' => $employee->id, 'external_employee_id' => '101',
    ])->assertHasActionErrors(['external_employee_id']);

    $record = app(RecordAttendanceEvent::class)->handle($factory, $device->id, 'sample-1', '101', CarbonImmutable::parse('2026-12-01T08:30:00+03:30'), 'in');
    $this->get(AttendanceEventResource::getUrl('index', panel: 'hr', tenant: $factory))->assertOk()->assertSee('پرسنل آزمایشی')->assertSee('2026/12/01 08:30:00 +03:30');
    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($factory);
    expect(Gate::forUser($actor)->allows('create', AttendanceEvent::class))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('update', $record))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('delete', $record))->toBeFalse();
});

test('import boundary normalizes UTC, deduplicates replay, preserves history and rejects cross-factory data', function () {
    $factory = Factory::factory()->create();
    $other = Factory::factory()->create();
    $device = AttendanceDevice::create(['factory_id' => $factory->id, 'code' => 'gate-a', 'name' => 'Gate A', 'timezone' => 'Asia/Tehran']);
    $person = Employee::create(['factory_id' => $factory->id, 'name' => 'Employee', 'personnel_number' => 'E-101']);
    $mapping = AttendanceEmployeeMapping::create([
        'factory_id' => $factory->id, 'attendance_device_id' => $device->id, 'employee_id' => $person->id, 'external_employee_id' => '0092',
    ]);
    $service = app(RecordAttendanceEvent::class);
    $when = CarbonImmutable::parse('2026-12-01T08:30:00+03:30');
    $event = $service->handle($factory, $device->id, 'P-1', '0092', $when, 'in');
    $repeat = $service->handle($factory, $device->id, 'P-1', '0092', $when->utc(), 'in');
    expect($repeat->getKey())->toBe($event->getKey())
        ->and($event->getRawOriginal('occurred_at'))->toBe('2026-12-01 05:00:00')
        ->and(AttendanceEvent::count())->toBe(1);
    expect(fn () => $service->handle($factory, $device->id, 'P-1', '0092', $when, 'out'))->toThrow(ValidationException::class);
    expect(fn () => $service->handle($other, $device->id, 'P-2', '0092', $when))->toThrow(ModelNotFoundException::class);
    expect(fn () => $service->handle($factory, $device->id, 'P-2', 'unmapped', $when))->toThrow(ModelNotFoundException::class);
    expect(fn () => $event->update(['direction' => 'out']))->toThrow(LogicException::class);
    expect(fn () => $event->delete())->toThrow(LogicException::class);
    expect(fn () => $mapping->delete())->toThrow(LogicException::class);
    expect(fn () => $mapping->update(['external_employee_id' => 'wrong']))->toThrow(LogicException::class);
    $mapping->refresh()->update(['is_active' => false]);
    expect(fn () => $service->handle($factory, $device->id, 'P-3', '0092', $when))->toThrow(ValidationException::class);
    expect($service->handle($factory, $device->id, 'P-1', '0092', $when, 'in')->getKey())->toBe($event->getKey());
});
