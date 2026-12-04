<?php

use App\Filament\Maintenance\Resources\EquipmentMeters\EquipmentMeterResource;
use App\Filament\Maintenance\Resources\EquipmentMeters\Pages\ManageEquipmentMeters;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\CreatePmSchedule;
use App\Models\Equipment;
use App\Models\EquipmentFamily;
use App\Models\EquipmentMeter;
use App\Models\Factory;
use App\Models\PmSchedule;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Cmms\RecordEquipmentMeterReading;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('a planner can define and read a meter and create a scoped meter PM from the maintenance panel', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $foreignFactory = Factory::query()->whereKeyNot($factory->id)->firstOrFail();
    $planner = User::factory()->create();
    $setupRole = Role::findOrCreate('maintenance_planner', 'web');
    $setupRole->givePermissionTo(Permission::findOrCreate('manage_pm_schedules', 'web'));
    $planner->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $setupRole->id]);
    $reporter = User::factory()->create();
    $reporter->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => Role::findOrCreate('reporter', 'web')->id]);

    $family = EquipmentFamily::create(['name' => 'پرس کاشی', 'code' => 'METER-TEST']);
    $machine = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $foreignMachine = Equipment::factory()->create(['factory_id' => $foreignFactory->id, 'equipment_family_id' => $family->id]);
    $otherMeter = EquipmentMeter::create(['factory_id' => $foreignFactory->id, 'equipment_id' => $foreignMachine->id, 'name' => 'شمارنده خارجی', 'unit' => 'سیکل']);

    $this->actingAs($planner);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $page = Livewire::test(ManageEquipmentMeters::class)->assertCanNotSeeTableRecords([$otherMeter]);
    $page->callAction('create', ['equipment_id' => $foreignMachine->id, 'name' => 'سیکل', 'unit' => 'سیکل'])
        ->assertHasActionErrors(['equipment_id']);
    Livewire::test(ManageEquipmentMeters::class)->callAction('create', ['equipment_id' => $machine->id, 'name' => 'سیکل', 'unit' => 'سیکل'])
        ->assertHasNoActionErrors();
    $meter = EquipmentMeter::query()->where('factory_id', $factory->id)->sole();
    $page = Livewire::test(ManageEquipmentMeters::class)->assertCanSeeTableRecords([$meter]);
    $when = now()->subMinutes(3)->format('Y-m-d H:i:s');
    $page->callTableAction('recordReading', $meter, data: ['value' => 999, 'observed_at' => $when])
        ->assertHasNoTableActionErrors();
    expect($meter->refresh()->current_value)->toBe(999)
        ->and($meter->readings()->firstOrFail()->recorded_by)->toBe($planner->id);
    $this->get(EquipmentMeterResource::getUrl('view', ['record' => $meter], panel: 'maintenance', tenant: $factory))->assertOk();

    $plan = ['title' => 'سرویس بعد از سیکل پرس', 'pm_level' => 'PM3', 'frequency_type' => 'meter_based',
        'frequency_value' => 250, 'meter_due_value' => 1000, 'is_active' => true, 'equipment_id' => $machine->id];
    Livewire::test(CreatePmSchedule::class)->fillForm([...$plan, 'equipment_meter_id' => $otherMeter->id])
        ->call('create')->assertHasFormErrors(['equipment_meter_id']);
    Livewire::test(CreatePmSchedule::class)->fillForm([...$plan, 'equipment_meter_id' => $meter->id])
        ->call('create')->assertHasNoFormErrors();
    expect(PmSchedule::sole()->next_due_at)->toBeNull();
    expect(Gate::forUser($reporter)->allows('create', PmSchedule::class))->toBeFalse()
        ->and(Gate::forUser($reporter)->allows('view', $meter))->toBeFalse();
});

test('the actual threshold, not elapsed time, causes one scheduled PM and advances to the next grid point', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $actor = User::factory()->create(['username' => 'admin']);
    $family = EquipmentFamily::create(['name' => 'پرس', 'code' => 'METER-PRESS']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $meter = $factory->equipmentMeters()->create(['equipment_id' => $equipment->id, 'name' => 'سیکل پرس', 'unit' => 'سیکل']);
    $schedule = $equipment->pmSchedules()->create([
        'factory_id' => $factory->id, 'equipment_family_id' => $family->id, 'title' => 'سرویس پرس',
        'pm_level' => 'PM3', 'frequency_type' => 'meter_based', 'frequency_value' => 250,
        'equipment_meter_id' => $meter->id, 'meter_due_value' => 1000,
    ])->refresh();
    $time = CarbonImmutable::now('UTC')->subHours(6);
    $read = app(RecordEquipmentMeterReading::class);
    $read->handle($factory, $meter->id, $actor, 999, $time);
    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect(WorkOrder::count())->toBe(0);

    expect(fn () => $read->handle($factory, $meter->id, $actor, 1299, $time))->toThrow(ValidationException::class)
        ->and(fn () => $read->handle($factory, $meter->id, $actor, 998, $time->addMinute()))->toThrow(ValidationException::class);
    $read->handle($factory, $meter->id, $actor, 1600, $time->addHour());
    $stale = $schedule->fresh();
    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect(WorkOrder::sole()->workRequest->description)->toContain('1600')->toContain('1000');
    expect($schedule->fresh()->meter_due_value)->toBe(1750)
        ->and($stale->generateOccurrence($actor))->toBeFalse();

    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect(WorkOrder::count())->toBe(1);
    $read->handle($factory, $meter->id, $actor, 1750, $time->addHours(2));
    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect(WorkOrder::count())->toBe(2)
        ->and($schedule->fresh()->meter_due_value)->toBe(2000)
        ->and($meter->readings()->count())->toBe(3);
});

test('meter ranges terminate instead of repeating their last threshold and elapsed-hour PM is unchanged', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $actor = User::factory()->create(['username' => 'admin']);
    $family = EquipmentFamily::create(['name' => 'کوره', 'code' => 'METER-RANGE']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $meter = $factory->equipmentMeters()->create(['equipment_id' => $equipment->id, 'name' => 'ساعت کارکرد کوره', 'unit' => 'ساعت']);
    $plan = ['factory_id' => $factory->id, 'equipment_family_id' => $family->id, 'pm_level' => 'PM3'];
    $pulsePm = $equipment->pmSchedules()->create([
        ...$plan, 'title' => 'کارکرد', 'frequency_type' => 'meter_based', 'frequency_value' => 5,
        'equipment_meter_id' => $meter->id, 'meter_due_value' => EquipmentMeter::MAX_VALUE - 1,
    ]);
    $firstHour = now()->subHour();
    $elapsedPm = $equipment->pmSchedules()->create([
        ...$plan, 'title' => 'زمان سپری شده', 'frequency_type' => 'hours_based', 'frequency_value' => 24,
        'next_due_at' => $firstHour,
    ]);
    $recorder = app(RecordEquipmentMeterReading::class);
    expect(fn () => $recorder->handle($factory, $meter->id, $actor, EquipmentMeter::MAX_VALUE + 1, now()))
        ->toThrow(ValidationException::class)
        ->and(fn () => $recorder->handle($factory, $meter->id, $actor, 1, now()->addMinute()))->toThrow(ValidationException::class);
    $recorder->handle($factory, $meter->id, $actor, EquipmentMeter::MAX_VALUE, now()->subMinute());

    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect($pulsePm->fresh()->is_active)->toBeFalse()
        ->and($pulsePm->fresh()->meter_due_value)->toBeNull()
        ->and($elapsedPm->fresh()->next_due_at->format('Y-m-d H:i:s'))->toBe($firstHour->copy()->addHours(24)->format('Y-m-d H:i:s'));
    expect(fn () => $pulsePm->fresh()->update(['is_active' => true]))->toThrow(ValidationException::class);
    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    expect(WorkOrder::count())->toBe(2);
});
