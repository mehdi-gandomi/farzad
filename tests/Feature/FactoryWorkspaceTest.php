<?php

use App\Filament\Maintenance\Pages\MaintenanceCalendar;
use App\Filament\Maintenance\Pages\MaintenanceCosts;
use App\Filament\Maintenance\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Maintenance\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Maintenance\Resources\Location\Pages\EditLocation;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\CreatePmSchedule;
use App\Filament\Maintenance\Resources\PmSchedule\Pages\EditPmSchedule;
use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use App\Filament\Maintenance\Resources\SpareParts\Pages\ManageSpareParts;
use App\Filament\Maintenance\Resources\UserShift\Pages\CreateUserShift;
use App\Filament\Maintenance\Resources\UserShift\UserShiftResource;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\CreateWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\EditWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\ListWorkOrders;
use App\Filament\Maintenance\Resources\WorkOrder\RelationManagers\PartRequestsRelationManager;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\CreateTechnicalServiceRequest;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\CreateWorkRequest;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\ListWorkRequests;
use App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource;
use App\Filament\Maintenance\Widgets\MaintenanceBacklogWidget;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Factories\Pages\EditFactory;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentFamily;
use App\Models\Factory;
use App\Models\Location;
use App\Models\MaintenanceTask;
use App\Models\PartRequest;
use App\Models\PmSchedule;
use App\Models\Section;
use App\Models\Shift;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkRequest;
use App\Services\Cmms\ReliabilityCalculatorService;
use App\Services\Cmms\ShiftResolver;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\StandardShiftsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('an equipment form adds and selects a location without losing form data', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    $page = Livewire::test(CreateEquipment::class)->fillForm(['name' => 'پمپ خط اول']);
    $page->callAction(TestAction::make('createOption')->schemaComponent('location_id', 'form'), [
        'name' => 'سالن تعمیرات',
        'address' => 'ساختمان دوم',
    ])->assertHasNoActionErrors();

    $location = Location::where('name', 'سالن تعمیرات')->sole();
    expect($location->factory_id)->toBe($factory->id)
        ->and($location->address)->toBe('ساختمان دوم');
    $page->assertSchemaStateSet(['name' => 'پمپ خط اول', 'location_id' => $location->id]);
});

test('equipment creation uses distinct WIPM01 codes for the active factory and unit', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'خط سوم', 'code' => '03']);
    $otherFactory = Factory::where('slug', 'glaze')->firstOrFail();
    $foreignSection = Section::create(['factory_id' => $otherFactory->id, 'name' => 'خط دیگر', 'code' => '03']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    foreach (['پرس اول', 'پرس دوم'] as $name) {
        Livewire::test(CreateEquipment::class)->fillForm([
            'name' => $name,
            'coding_type' => 'PR',
            'coding_section' => $section->id,
            'attachment_paths' => [UploadedFile::fake()->image('asset.jpg')],
        ])->call('create')->assertHasNoFormErrors();
    }

    $codes = $factory->equipment()->pluck('code');
    expect($codes->unique())->toHaveCount(2);
    foreach ($codes as $code) {
        expect($code)->toMatch('/^01PR03(0[1-9]|[1-8][0-9]|90)$/');
    }
    foreach ($factory->equipment()->get() as $equipment) {
        expect($equipment->attachment_paths)->toHaveCount(1);
        Storage::disk('local')->assertExists($equipment->attachment_paths);
    }

    Livewire::test(CreateEquipment::class)->fillForm([
        'name' => 'پرس نامعتبر',
        'coding_type' => 'PR',
        'coding_section' => $foreignSection->id,
    ])->call('create')->assertHasFormErrors(['coding_section']);
});

test('a planner can reopen a personal work order view and export the filtered table', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(ListWorkOrders::class)
        ->set('tableSearch', 'پرس')
        ->callAction('saveWorkView', ['name' => 'خط پرس'])
        ->assertHasNoActionErrors();
    $view = DB::table('maintenance_work_views')->first();

    Livewire::test(ListWorkOrders::class)
        ->callAction('openWorkView', ['view' => $view->id])
        ->assertHasNoActionErrors()
        ->assertSet('tableSearch', 'پرس')
        ->callAction('exportWorkOrders')
        ->assertFileDownloaded('دستورکارها.csv');
});

test('editing a location prevents parent cycles and allows a valid parent', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $location = Location::create(['factory_id' => $factory->id, 'name' => 'خط تولید']);
    $child = $location->children()->create(['factory_id' => $factory->id, 'name' => 'واحد بسته‌بندی']);
    $grandchild = $child->children()->create(['factory_id' => $factory->id, 'name' => 'ایستگاه اول']);
    $parent = Location::create(['factory_id' => $factory->id, 'name' => 'سالن اصلی']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    $page = Livewire::test(EditLocation::class, ['record' => $location->id]);
    $page->fillForm(['parent_id' => $location->id])->call('save')->assertHasFormErrors(['parent_id']);
    $page->fillForm(['parent_id' => $grandchild->id])->call('save')->assertHasFormErrors(['parent_id']);
    $page->fillForm([
        'parent_id' => $parent->id,
        'floor_plan_path' => UploadedFile::fake()->image('floor.jpg'),
    ])->call('save')->assertHasNoFormErrors();

    expect($location->refresh()->parent_id)->toBe($parent->id);
    Storage::disk('local')->assertExists($location->floor_plan_path);

    $expired = $factory->equipment()->create(['name' => 'پرس خط', 'location_id' => $location->id, 'warranty_expires_on' => today()->subDay()]);
    $valid = $factory->equipment()->create(['name' => 'کوره خط', 'warranty_expires_on' => today()]);
    Livewire::test(ListEquipment::class)
        ->filterTable('expired_warranty')->assertCanSeeTableRecords([$expired])
        ->assertCanNotSeeTableRecords([$valid])->assertSee('مشاهده نقشه');
});

test('completing a work order stores the checklist and handover with the report', function () {
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('maintenance_planner', 'web');
    $role->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $family = EquipmentFamily::create(['name' => 'پمپ', 'code' => 'PUMP']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $task = MaintenanceTask::create(['equipment_family_id' => $family->id, 'title' => 'بازرسی محور', 'pm_level' => 'PM3', 'inspection_group' => 'mechanical']);
    $request = WorkRequest::create(['factory_id' => $factory->id, 'equipment_id' => $equipment->id, 'requested_by' => $user->id]);
    $order = $request->workOrder()->create(['status' => 'in_progress', 'pm_level' => 'PM3']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    $this->get(route('filament.maintenance.resources.maintenance-task.maintenance-tasks.index', ['tenant' => $factory->slug]))
        ->assertOk()->assertSee('بازرسی محور');

    Livewire::test(ListWorkOrders::class)->callTableAction('completeWorkOrder', $order, data: [
        'completed_tasks' => [(string) $task->id],
        'work_description' => 'بازرسی انجام شد',
        'labors' => [['user_id' => $user->id, 'duration_minutes' => 30]],
        'parts' => [],
        'handover_receiver' => 'مسئول خط',
    ])->assertHasNoActionErrors();

    expect($order->refresh()->completed_tasks)->toBe(['بازرسی محور'])
        ->and($order->handover_receiver)->toBe('مسئول خط')
        ->and($order->labors()->sole()->duration_minutes)->toBe(30)
        ->and($request->refresh()->status)->toBe('completed');

    Livewire::test(EditWorkOrder::class, ['record' => $order->id])
        ->assertSee('بازرسی محور')->assertSee('مسئول خط');
});

test('late PM generation preserves the planned recurrence and does not duplicate the order', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->startOfDay());
    $user = User::factory()->create(['username' => 'admin']);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $family = EquipmentFamily::create(['name' => 'پمپ', 'code' => 'PUMP']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(CreatePmSchedule::class)->fillForm([
        'equipment_id' => $equipment->id,
        'title' => 'بازرسی پمپ',
        'pm_level' => 'PM3',
        'frequency_type' => 'weekly',
        'frequency_value' => 1,
        'next_due_at' => '2026-12-02 00:00:00',
        'is_active' => true,
    ])->call('create')->assertHasNoFormErrors();

    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();
    $this->artisan('cmms:generate-pm-orders')->assertSuccessful();

    $order = WorkOrder::sole();
    expect($order->pm_level)->toBe('PM3')
        ->and($order->planned_start)->toBe('2026-12-02 00:00:00')
        ->and($order->workRequest->action_type)->toBe('pm')
        ->and(PmSchedule::sole()->next_due_at->toDateTimeString())->toBe('2026-12-09 00:00:00');
});

test('a planner can skip and generate individual PM occurrences', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $family = EquipmentFamily::create(['name' => 'پمپ', 'code' => 'PUMP']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $schedule = PmSchedule::create([
        'factory_id' => $factory->id,
        'equipment_id' => $equipment->id,
        'equipment_family_id' => $family->id,
        'title' => 'بازرسی پمپ',
        'pm_level' => 'PM3',
        'frequency_type' => 'weekly',
        'frequency_value' => 1,
        'next_due_at' => '2026-12-02 00:00:00',
        'is_active' => true,
    ]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(EditPmSchedule::class, ['record' => $schedule->id])
        ->callAction('skipOccurrence')
        ->assertHasNoActionErrors();

    expect($schedule->refresh()->next_due_at->toDateTimeString())->toBe('2026-12-09 00:00:00')
        ->and($schedule->last_generated_at)->toBeNull()
        ->and($schedule->skipOccurrence('2026-12-02 00:00:00'))->toBeFalse();
    $this->assertDatabaseCount('work_requests', 0);
    $this->assertDatabaseCount('work_orders', 0);

    $previousOccurrence = clone $schedule;
    Livewire::test(EditPmSchedule::class, ['record' => $schedule->id])
        ->callAction('generateOccurrence')
        ->assertHasNoActionErrors();
    $order = WorkOrder::sole();
    expect($order->planned_start)->toBe('2026-12-09 00:00:00')
        ->and($order->workRequest->requested_by)->toBe($user->id)
        ->and($schedule->refresh()->next_due_at->toDateTimeString())->toBe('2026-12-16 00:00:00')
        ->and($previousOccurrence->generateOccurrence($user))->toBeFalse();

    Livewire::test(EditPmSchedule::class, ['record' => $schedule->id])
        ->callAction('pauseSchedule')
        ->assertActionHidden('skipOccurrence')
        ->assertActionHidden('generateOccurrence');
    expect($schedule->refresh()->is_active)->toBeFalse();

    Livewire::test(EditPmSchedule::class, ['record' => $schedule->id])
        ->callAction('resumeSchedule')
        ->assertActionVisible('generateOccurrence');
    expect($schedule->refresh()->is_active)->toBeTrue();
});

test('HR opens employee records only for managers of the active factory', function () {
    $user = User::factory()->create();
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $role = Role::findOrCreate('hr_manager', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $tile->id, 'panel_id' => 'hr', 'role_id' => $role->id]);
    $route = fn (Factory $factory) => route('filament.hr.resources.employees.index', ['tenant' => $factory->slug]);
    Employee::create(['factory_id' => $tile->id, 'personnel_number' => '100', 'name' => 'Tile employee']);
    Employee::create(['factory_id' => $glaze->id, 'personnel_number' => '100', 'name' => 'Glaze employee']);
    $this->actingAs($user)->get($route($tile))->assertForbidden();

    $role->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'));
    $this->get($route($tile))->assertOk()->assertSee('Tile employee')->assertDontSee('Glaze employee');
    $this->get($route($glaze))->assertForbidden();
});

test('stock movements are tracked and an overdraft leaves stock intact', function () {
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $part = SparePart::create(['factory_id' => $factory->id, 'code' => 'BR-1', 'name' => 'Bearing']);
    $part->recordMovement(5, $user);
    $part->recordMovement(-2, $user);
    expect(fn () => $part->recordMovement(-4, $user))->toThrow(ValidationException::class);
    expect($part->refresh()->quantity)->toBe(3)
        ->and($part->movements()->pluck('quantity_change')->all())->toBe([5, -2]);
});

test('the spare parts screen saves stock details and filters below the minimum', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('maintenance_admin', 'web');
    $role->givePermissionTo(Permission::findOrCreate('manage_inventory', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $untracked = SparePart::create(['factory_id' => $factory->id, 'code' => 'FL-1', 'name' => 'فلنج']);
    $details = ['name' => 'بلبرینگ', 'code' => 'BR-2', 'unit' => 'عدد', 'unit_cost' => 50000, 'minimum_quantity' => 2, 'barcode' => '0123'];

    Livewire::test(ManageSpareParts::class)->callAction('create', [
        ...$details,
        'attachment_paths' => [UploadedFile::fake()->image('part.jpg')],
    ])->assertHasNoActionErrors();

    $part = SparePart::where('code', 'BR-2')->sole();
    expect($part->attachment_paths)->toHaveCount(1);
    Storage::disk('local')->assertExists($part->attachment_paths);
    $this->assertDatabaseHas('spare_parts', [...$details, 'id' => $part->id, 'factory_id' => $factory->id]);
    $page = Livewire::test(ManageSpareParts::class)->filterTable('low_stock')
        ->assertCanSeeTableRecords([$part])->assertCanNotSeeTableRecords([$untracked]);
    $part->recordMovement(2, $user);
    $page->call('$refresh')->assertCanNotSeeTableRecords([$part]);
});

test('maintenance costs show labor and part expenses only to authorized users', function () {
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('maintenance_admin', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $request = WorkRequest::create(['factory_id' => $factory->id, 'requested_by' => $user->id]);
    $order = $request->workOrder()->create(['status' => 'completed', 'end_time' => now()]);
    $order->labors()->create(['user_id' => $user->id, 'duration_minutes' => 60, 'cost_amount' => 123]);
    $order->parts()->create(['part_name' => 'Bearing', 'quantity' => 1, 'cost_amount' => 456]);
    $url = route('filament.maintenance.pages.maintenance-costs', ['tenant' => $factory->slug]);
    $this->actingAs($user)->get($url)->assertForbidden();
    $role->givePermissionTo(Permission::findOrCreate('view_maintenance_costs', 'web'));
    $this->get($url)->assertOk()->assertSee('هزینهٔ نگهداری');
    $page = Livewire::test(MaintenanceCosts::class)->assertCanSeeTableRecords([$order]);
    $cost = $page->instance()->getFilteredTableQuery()->firstOrFail();
    expect((int) $cost->labor_cost)->toBe(123)->and((int) $cost->parts_cost)->toBe(456);
});

test('maintenance users can reach the calendar and technical service form', function () {
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('technician', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    $this->travelTo(now()->setDate(2026, 12, 2)->startOfDay());

    $this->get(route('filament.maintenance.pages.maintenance-calendar', ['tenant' => $factory->slug]))
        ->assertOk()->assertSee('تقویم برنامه‌ریزی نگهداری')->assertSee('۱۴۰۵/۰۹/۱۱');

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(MaintenanceCalendar::class)
        ->call('moveWeek', 1)
        ->assertSee('۱۴۰۵/۰۹/۱۸')
        ->call('goToCurrentWeek')
        ->assertSee('۱۴۰۵/۰۹/۱۱')
        ->assertDontSee('۱۴۰۵/۰۹/۱۸');

    $this->get(WorkRequestResource::getUrl('technical-service', panel: 'maintenance', tenant: $factory))
        ->assertForbidden();
    $this->get(route('filament.maintenance.pages.maintenance-guide', ['tenant' => $factory->slug]))
        ->assertOk()->assertSee('چرخه نگهداری پیشگیرانه');
});

test('calendar dispatch schedules a local order that had no planned start', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id]);
    $request = $factory->workRequests()->create([
        'equipment_id' => $equipment->id,
        'request_type' => 'service',
        'priority' => 'medium',
        'status' => 'open',
        'requested_by' => $user->id,
        'description' => 'بازرسی بدون زمان',
    ]);
    $order = $request->workOrder()->create(['status' => 'pending']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(MaintenanceCalendar::class)
        ->assertSee('بازرسی بدون زمان')
        ->callAction('dispatchOrder', ['order' => $order->id, 'planned_start' => '2026-12-05 09:00:00'])
        ->assertHasNoActionErrors()
        ->assertDontSee('بازرسی بدون زمان');

    expect($order->refresh()->planned_start)->toBe('2026-12-05 05:30:00');
    expect(CarbonImmutable::parse($order->planned_start, 'UTC')
        ->setTimezone('Asia/Tehran')->format('H:i'))->toBe('09:00');
});

test('maintenance reports require the active factory reporting permission', function () {
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('technician', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $reportUrl = route('filament.maintenance.pages.maintenance-reports', ['tenant' => $factory->slug]);

    $this->actingAs($user)->get($reportUrl)->assertForbidden();

    $role->givePermissionTo(Permission::findOrCreate('view_kpi_dashboard', 'web'));
    $this->get($reportUrl)->assertOk()->assertSee('گزارش و شاخص');

    $other = Factory::where('slug', 'glaze')->firstOrFail();
    $withoutReports = Role::findOrCreate('reportless', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $other->id, 'panel_id' => 'maintenance', 'role_id' => $withoutReports->id]);
    $otherUrl = route('filament.maintenance.pages.maintenance-reports', ['tenant' => $other->slug]);
    $this->get($otherUrl)->assertForbidden();

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    WorkRequest::create(['factory_id' => $factory->id, 'requested_by' => $user->id, 'priority' => 'emergency'])
        ->workOrder()->create(['status' => 'pending']);
    Filament::setTenant($other);
    WorkRequest::create(['factory_id' => $other->id, 'requested_by' => $user->id, 'priority' => 'low'])
        ->workOrder()->create(['status' => 'pending']);
    Filament::setTenant($factory);
    Livewire::withoutLazyLoading()->test(MaintenanceBacklogWidget::class)
        ->assertSee('اضطراری')->assertSee('بدون مسئول')->assertDontSee('عادی')->assertDontSee($otherUrl);
});

test('a maintenance planner can create one order for an eligible request in their factory', function () {
    Storage::fake('local');
    $this->freezeSecond();
    $user = User::factory()->create();
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $otherFactory = Factory::where('slug', 'glaze')->firstOrFail();
    $role = Role::findOrCreate('maintenance_planner', 'web');
    $role->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $request = WorkRequest::create(['factory_id' => $factory->id, 'requested_by' => $user->id, 'request_type' => 'service']);
    $outsideRequest = WorkRequest::create(['factory_id' => $otherFactory->id, 'requested_by' => $user->id, 'request_type' => 'service']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(CreateWorkOrder::class)->fillForm(['work_request_id' => $outsideRequest->id])
        ->call('create')->assertHasFormErrors(['work_request_id']);
    Livewire::test(CreateWorkOrder::class)->fillForm([
        'work_request_id' => $request->id,
        'status' => 'in_progress',
        'new_attachments' => [UploadedFile::fake()->create('manual.pdf', 12, 'application/pdf')],
        'camera_photo' => 'data:image/jpeg;base64,'.base64_encode(UploadedFile::fake()->image('photo.jpg')->getContent()),
    ])
        ->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateWorkOrder::class)->fillForm(['work_request_id' => $request->id])
        ->call('create')->assertHasFormErrors(['work_request_id']);

    $order = WorkOrder::sole();
    expect($order->work_request_id)->toBe($request->id)
        ->and($order->start_time)->toBe(now()->toDateTimeString());
    $paths = $order->attachments()->pluck('path')->all();
    expect($paths)->toHaveCount(2);
    Storage::disk('local')->assertExists($paths);
});

test('a section reviewer can confirm a breakdown and create its work order', function () {
    $this->travelTo(now()->setDate(2026, 12, 2)->setTime(9, 30));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'Mechanical']);
    $user = User::factory()->create(['section_id' => $section->id]);
    $role = Role::findOrCreate('section_manager', 'web');
    $role->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));
    $user->factoryPanelAccesses()->create([
        'factory_id' => $factory->id,
        'panel_id' => 'maintenance',
        'role_id' => $role->id,
    ]);
    $section->update(['manager_id' => $user->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $request = WorkRequest::create([
        'factory_id' => $factory->id,
        'reported_section_id' => $section->id,
        'requested_by' => $user->id,
        'priority' => 'emergency',
        'description' => 'Press halted',
    ])->refresh();

    $notice = $user->notifications()->firstOrFail();
    expect($notice->data['body'])->toContain(e($user->name), e($section->name), 'Press halted', '۱۴۰۵/۰۹/۱۱ ۰۹:۳۰');

    Livewire::test(ListWorkRequests::class)
        ->callTableAction('reviewWorkRequest', $request, data: [
            'has_problem' => 1,
            'technical_notes' => 'Bearing damaged',
            'root_cause' => 'Wear',
            'work_priority' => 'normal',
        ])
        ->assertHasNoTableActionErrors();

    expect($request->refresh()->status)->toBe('reviewed')
        ->and($request->priority)->toBe('emergency')
        ->and($request->work_priority)->toBe('normal')
        ->and($request->workOrder?->notes)->toBe('Bearing damaged');
});

test('only maintenance admins can assign factory shifts', function () {
    $this->seed(StandardShiftsSeeder::class);
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'Mechanical']);
    $user = User::factory()->create();
    $role = Role::findOrCreate('technician', 'web');
    $access = $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    $shiftsUrl = ShiftResource::getUrl('index', panel: 'maintenance', tenant: $factory);
    $assignmentsUrl = UserShiftResource::getUrl('index', panel: 'maintenance', tenant: $factory);
    $this->get($shiftsUrl)->assertForbidden();
    $this->get($assignmentsUrl)->assertForbidden();

    $admin = Role::findOrCreate('maintenance_admin', 'web');
    $admin->givePermissionTo(Permission::findOrCreate('manage_shifts', 'web'));
    $access->update(['role_id' => $admin->id]);
    $this->get($shiftsUrl)->assertOk();
    $this->get($assignmentsUrl)->assertOk();
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $night = Shift::where('factory_id', $factory->id)->where('crosses_midnight', true)->firstOrFail();
    $this->travelTo(now()->setTime(2, 0));
    $resolver = app(ShiftResolver::class);
    expect($resolver->currentShiftFor($factory)?->id)->toBe($night->id);

    Livewire::test(CreateUserShift::class)->fillForm([
        'user_id' => $user->id,
        'section_id' => $section->id,
        'shift_id' => $night->id,
        'shift_type' => 'rotating',
        'effective_from' => now()->toDateString(),
    ])->call('create')->assertHasNoFormErrors();

    expect($resolver->activeShiftForUser($user)?->shift_id)->toBe($night->id)
        ->and($resolver->activeShiftForUser($user, now()->subDay()))->toBeNull();
});

test('part requests require workspace permission, section ownership and a confirmed breakdown', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'Mechanical']);
    $user = User::factory()->create(['section_id' => $section->id]);
    $role = Role::findOrCreate('technician', 'web');
    $user->factoryPanelAccesses()->create([
        'factory_id' => $factory->id,
        'panel_id' => 'maintenance',
        'role_id' => $role->id,
    ]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $request = WorkRequest::create([
        'factory_id' => $factory->id,
        'section_id' => $section->id,
        'requested_by' => $user->id,
        'has_problem' => true,
    ]);
    $order = $request->workOrder()->create();
    $gate = Gate::forUser($user);

    expect($gate->allows('create', [PartRequest::class, $order]))->toBeFalse();

    $role->givePermissionTo(Permission::findOrCreate('create_part_request', 'web'));
    expect($gate->allows('create', [PartRequest::class, $order]))->toBeFalse();

    $managerRole = Role::findOrCreate('section_manager', 'web');
    $managerRole->givePermissionTo(Permission::findOrCreate('create_part_request', 'web'));
    $user->factoryPanelAccesses()->update(['role_id' => $managerRole->id]);
    $section->update(['manager_id' => $user->id]);
    expect($gate->allows('create', [PartRequest::class, $order]))->toBeTrue();

    Livewire::test(PartRequestsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditWorkOrder::class])
        ->callTableAction('requestPart', data: ['part_name' => 'Bearing', 'part_code' => 'BR-2', 'specifications' => '6205', 'quantity' => 2])
        ->assertHasNoTableActionErrors();
    expect($order->partRequests()->firstOrFail()->section_id)->toBe($section->id);
    $this->assertDatabaseHas('part_requests', ['work_order_id' => $order->id, 'part_code' => 'BR-2', 'specifications' => '6205']);

    $user->section_id = null;
    expect($gate->allows('create', [PartRequest::class, $order]))->toBeFalse();

    $user->section_id = $section->id;
    $request->update(['has_problem' => false]);
    $order->unsetRelation('workRequest');
    expect($gate->allows('create', [PartRequest::class, $order]))->toBeFalse();
});

test('inventory approval and delivery deduct stock once and recover from insufficient stock', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'تعمیرات']);
    $user = User::factory()->create(['section_id' => $section->id]);
    $role = Role::findOrCreate('maintenance_admin', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $order = WorkRequest::create(['factory_id' => $factory->id, 'section_id' => $section->id, 'requested_by' => $user->id])->workOrder()->create();
    $request = $order->partRequests()->create(['section_id' => $section->id, 'requested_by' => $user->id, 'part_name' => 'بلبرینگ', 'quantity' => 2])->refresh();
    $part = SparePart::create(['factory_id' => $factory->id, 'code' => 'BR-2', 'name' => 'بلبرینگ']);
    $page = fn () => Livewire::test(PartRequestsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditWorkOrder::class]);

    $page()->assertTableActionHidden('processPartRequest', $request);
    $role->givePermissionTo(Permission::findOrCreate('manage_inventory', 'web'));

    $approve = ['decision' => 'approved', 'spare_part_id' => $part->id];
    $page()->callTableAction('processPartRequest', $request, data: $approve)
        ->assertNotified('موجودی آزاد برای رزرو کافی نیست.');
    expect($request->refresh()->status)->toBe('pending');

    $part->recordMovement(3, $user);
    $page()->callTableAction('processPartRequest', $request, data: $approve)->assertHasNoTableActionErrors();
    expect($request->refresh()->status)->toBe('approved')
        ->and($part->refresh()->quantity)->toBe(3)
        ->and($part->availableQuantity())->toBe(1);

    $competing = $order->partRequests()->create([
        'section_id' => $section->id, 'requested_by' => $user->id, 'part_name' => 'بلبرینگ', 'quantity' => 2,
    ]);
    $page()->callTableAction('processPartRequest', $competing, data: $approve)
        ->assertNotified('موجودی آزاد برای رزرو کافی نیست.');
    expect(fn () => $part->recordMovement(-2, $user))->toThrow(ValidationException::class);

    $page()->callTableAction('processPartRequest', $request, data: [
        'decision' => 'fulfilled', 'issued_quantity' => 1,
    ])->assertHasNoTableActionErrors();
    $page()->assertTableActionHidden('processPartRequest', $request->refresh());
    expect($request->status)->toBe('fulfilled')
        ->and($request->received_at)->not->toBeNull()
        ->and($part->refresh()->quantity)->toBe(2)
        ->and($part->availableQuantity())->toBe(2)
        ->and($part->movements()->where('quantity_change', -1)->count())->toBe(1);

    $page()->callTableAction('processPartRequest', $competing->refresh(), data: $approve)->assertHasNoTableActionErrors();
    $page()->callTableAction('processPartRequest', $competing->refresh(), data: ['decision' => 'rejected'])
        ->assertHasNoTableActionErrors();
    expect($competing->refresh()->status)->toBe('rejected')
        ->and($part->availableQuantity())->toBe(2);
});

test('a section manager defers an order to a factory shift', function () {
    $this->seed(StandardShiftsSeeder::class);
    $this->travelTo(now()->setTime(14, 0));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'Mechanical']);
    $user = User::factory()->create(['section_id' => $section->id]);
    $role = Role::findOrCreate('section_manager', 'web');
    $role->givePermissionTo(Permission::findOrCreate('defer_work_order', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $request = WorkRequest::create(['factory_id' => $factory->id, 'section_id' => $section->id, 'requested_by' => $user->id]);
    $order = $request->workOrder()->create()->refresh();
    $night = Shift::where('factory_id', $factory->id)->where('crosses_midnight', true)->firstOrFail();
    expect($order->shift->start_time)->toBe('14:00:00');

    Livewire::test(ListWorkOrders::class)
        ->callTableAction('deferWorkOrder', $order, data: ['shift_id' => $night->id, 'defer_note' => 'Awaiting parts'])
        ->assertHasNoTableActionErrors()
        ->set('activeTab', 'waiting')
        ->assertCanSeeTableRecords([$order]);

    expect($order->refresh()->status)->toBe('deferred')
        ->and($order->deferred_to_shift_id)->toBe($night->id)
        ->and($order->defer_note)->toBe('Awaiting parts');
});

test('maintenance panel users can open the breakdown report form without a reporting permission', function () {
    $user = User::factory()->create();
    $role = Role::findOrCreate('technician', 'web');
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $user->factoryPanelAccesses()->create([
        'factory_id' => $factory->id,
        'panel_id' => 'maintenance',
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)->get(WorkRequestResource::getUrl('create', panel: 'maintenance', tenant: $factory))
        ->assertOk()
        ->assertSee('بخش مربوطه به خرابی')
        ->assertSee('شرح درخواست / مشکل مشاهده‌شده');

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'تعمیرگاه']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id]);
    $details = [
        'equipment_location' => 'خط ۲',
        'action_type' => 'pm',
        'work_type' => 'mechanical',
        'work_location' => 'external',
        'contractor_name' => 'کارگاه تعمیر',
        'fault_description' => 'لرزش محور',
    ];

    Livewire::test(CreateWorkRequest::class)
        ->fillForm([
            ...$details,
            'reported_section_id' => $section->id,
            'equipment_id' => $equipment->id,
            'priority' => 'medium',
            'description' => 'بازرسی محور',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('work_requests', [...$details, 'equipment_id' => $equipment->id, 'requested_by' => $user->id]);
});

test('only the designated section manager can submit a technical service request for their own section', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'خط اول']);
    $otherSection = Section::create(['factory_id' => $factory->id, 'name' => 'خط دوم']);
    $user = User::factory()->create(['section_id' => $section->id]);
    $role = Role::findOrCreate('section_manager', 'web');
    $role->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $url = WorkRequestResource::getUrl('technical-service', panel: 'maintenance', tenant: $factory);

    $this->actingAs($user)->get($url)->assertForbidden();
    $section->update(['manager_id' => $user->id]);
    $this->get($url)->assertOk();
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id]);
    $form = Livewire::test(CreateTechnicalServiceRequest::class)
        ->assertFormSet(['reported_section_id' => $section->id])
        ->fillForm(['equipment_id' => $equipment->id, 'description' => 'تنظیم تجهیز']);
    $form->fillForm(['reported_section_id' => $otherSection->id])->call('create')->assertHasFormErrors(['reported_section_id']);
    $form->fillForm(['reported_section_id' => $section->id])->call('create')->assertHasNoFormErrors();
    $this->assertDatabaseHas('work_requests', ['request_type' => 'service', 'reported_section_id' => $section->id]);
});

test('workspace selection shows only assigned factories and denies unassigned workspace URLs', function () {
    $user = User::factory()->create();
    $role = Role::findOrCreate('technician', 'web');
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $user->factoryPanelAccesses()->create(['factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);

    $this->get('/panel-switch')->assertRedirect(route('filament.admin.auth.login'));
    $this->actingAs($user)->get('/panel-switch')
        ->assertOk()->assertSee($tile->name)->assertDontSee('کارخانه لعاب‌سازی');
    $this->get('/maintenance')->assertRedirect('/maintenance/factories/tile');
    $this->get('/maintenance/factories/glaze')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    $this->post('/admin/active-factory/glaze')->assertForbidden();
});

test('group administrator can manage factory access and enter any factory without an assignment', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create();

    $this->actingAs($admin)->get("/admin/users/{$user->id}/edit")
        ->assertOk()->assertSee(__('Factory access'));
    $this->get('/panel-switch')->assertOk()->assertSee('/maintenance/factories/nylon');
    $this->get('/maintenance/factories/glaze/equipment')->assertOk();
});

test('group administrator can save a factory and role assignment from user management', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['username' => 'technician']);
    $role = Role::findOrCreate('technician', 'web');
    $factory = Factory::where('slug', 'glaze')->firstOrFail();

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['factoryPanelAccesses' => [[
            'factory_id' => $factory->id,
            'panel_id' => 'maintenance',
            'role_id' => $role->id,
        ]]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->factoryPanelAccesses()->firstOrFail()->role_id)->toBe($role->id);
});

test('panel access can be granted and revoked in single factory mode without changing other assignments', function () {
    config(['factories.enabled' => false]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['username' => 'technician']);
    $role = Role::findOrCreate('technician', 'web');
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $tile = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $otherAssignment = $user->factoryPanelAccesses()->create([
        'factory_id' => $glaze->id, 'panel_id' => 'maintenance', 'role_id' => $role->id,
    ]);

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $assignment = ['panel_id' => 'maintenance', 'role_id' => $role->id];

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->assertSee(__('Panel access'))
        ->fillForm(['factoryPanelAccesses' => [$assignment, $assignment]])
        ->call('save')
        ->assertHasFormErrors(['factoryPanelAccesses'])
        ->fillForm(['factoryPanelAccesses' => [$assignment]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('factory_panel_accesses', [
        ...$assignment, 'user_id' => $user->id, 'factory_id' => $tile->id,
    ]);

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm(['factoryPanelAccesses' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->factoryPanelAccesses()->sole()->id)->toBe($otherAssignment->id);
});

test('maintenance defaults to tile only when the user has access to it', function () {
    $user = User::factory()->create();
    $role = Role::findOrCreate('technician', 'web');
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $user->factoryPanelAccesses()->create(['factory_id' => $glaze->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);

    $this->actingAs($user)->get('/maintenance')->assertRedirect('/maintenance/factories/glaze');

    $user->factoryPanelAccesses()->create(['factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->get('/maintenance')->assertRedirect('/maintenance/factories/tile');
    $this->get('/maintenance/factories/glaze')->assertOk()
        ->assertSee(__('Active factory').': '.$glaze->name)
        ->assertSee('/maintenance/factories/tile');
});

test('maintenance users can sign in through the admin login without obtaining admin access', function () {
    $user = User::factory()->create(['username' => 'technician', 'password' => 'test-password']);
    $role = Role::findOrCreate('technician', 'web');
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(Login::class)
        ->fillForm(['username' => 'technician', 'password' => 'test-password'])
        ->call('authenticate')
        ->assertRedirect('/maintenance/factories/tile');

    $this->get('/admin')->assertForbidden();
});

test('admin header changes the factory used to open maintenance', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee(__('Active factory').': '.$tile->name)
        ->assertSee(route('admin.active-factory', ['factory' => 'glaze']));
    $this->post('/admin/active-factory/glaze')->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee(__('Active factory').': '.$glaze->name);
    $this->get('/maintenance')->assertRedirect('/maintenance/factories/glaze');
});

test('turning off factory selection keeps maintenance isolated to the default factory', function () {
    config(['factories.enabled' => false]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $admin->rememberFactory(Factory::where('slug', 'glaze')->firstOrFail());

    $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee(__('Active factory').':');
    $this->get('/admin/factories')->assertForbidden();
    $this->post('/admin/active-factory/glaze')->assertNotFound();
    $this->get('/maintenance')->assertRedirect('/maintenance/factories/tile');
    $this->get('/maintenance/factories/tile')->assertOk()->assertDontSee(__('Active factory').':');
    $this->get('/maintenance/factories/glaze')->assertForbidden();
});

test('a panel disabled for one factory is hidden and denied even for the group administrator', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(EditFactory::class, ['record' => $glaze->getKey()])
        ->fillForm(['disabled_panels' => ['maintenance']])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/panel-switch')->assertOk()
        ->assertSee('/maintenance/factories/tile')
        ->assertDontSee('/maintenance/factories/glaze');
    $this->get('/maintenance/factories/glaze')->assertForbidden();
    $this->get('/maintenance/factories/tile')->assertOk();
});

test('equipment and write permissions are scoped to the active factory', function () {
    $user = User::factory()->create();
    $viewer = Role::findOrCreate('viewer', 'web');
    $viewer->givePermissionTo(Permission::findOrCreate('ViewAny:Equipment', 'web'));
    $operator = Role::findOrCreate('operator', 'web');
    $operator->givePermissionTo([
        Permission::findOrCreate('ViewAny:Equipment', 'web'),
        Permission::findOrCreate('Create:Equipment', 'web'),
        Permission::findOrCreate('Update:Equipment', 'web'),
    ]);
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $user->factoryPanelAccesses()->create(['factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => $viewer->id]);
    $user->factoryPanelAccesses()->create(['factory_id' => $glaze->id, 'panel_id' => 'maintenance', 'role_id' => $operator->id]);
    $press = Equipment::factory()->for($tile, 'owningFactory')->create(['name' => 'Tile Press']);
    Equipment::factory()->for($glaze, 'owningFactory')->create(['name' => 'Glaze Mixer']);

    $this->actingAs($user)->get('/maintenance/factories/tile/equipment')
        ->assertOk()->assertSee('Tile Press')->assertDontSee('Glaze Mixer');
    $this->get('/maintenance/factories/tile/equipment/create')->assertForbidden();
    $this->get('/maintenance/factories/glaze/equipment/create')->assertOk();
    $this->get("/maintenance/factories/glaze/equipment/{$press->id}/edit")->assertNotFound();
});

test('availability counts late-entered downtime and clips overlapping outages to the report window', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id]);
    $user = User::factory()->create();
    $start = Carbon::parse('2026-12-01 00:00:00');
    $end = $start->copy()->addHours(100);

    foreach ([[-1, 2], [1, 3], [98, 102]] as [$from, $to]) {
        $request = WorkRequest::create([
            'factory_id' => $factory->id, 'equipment_id' => $equipment->id,
            'requested_by' => $user->id, 'action_type' => 'em',
        ]);
        $request->workOrder()->create([
            'status' => 'completed',
            'start_time' => $start->copy()->addHours($from),
            'end_time' => $start->copy()->addHours($to),
        ])->forceFill(['created_at' => $end->copy()->addDay()])->save();
    }

    $service = app(ReliabilityCalculatorService::class);
    expect($service->calculateAvailability($equipment->id, $start, $end))->toBe(95.0)
        ->and($service->getFactoryAverages($factory->id, $start, $end)['avg_availability'])->toBe(95.0);
});

test('closing a breakdown in Maintenance records the actual downtime rather than the entry time', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(8, 0));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $user = User::factory()->create();
    $role = Role::findOrCreate('super_admin', 'web');
    $user->assignRole($role);
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id]);
    $request = WorkRequest::create([
        'factory_id' => $factory->id, 'equipment_id' => $equipment->id,
        'requested_by' => $user->id, 'action_type' => 'em',
    ]);
    $order = $request->workOrder()->create(['status' => 'in_progress']);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(ListWorkOrders::class)->callTableAction('completeWorkOrder', $order, data: [
        'actual_start' => '2026-12-01 05:00:00',
        'actual_end' => '2026-12-01 10:00:00',
        'work_description' => 'گزارش با تأخیر وارد شد',
        'labors' => [['user_id' => $user->id, 'duration_minutes' => 300]],
        'parts' => [],
    ])->assertHasNoActionErrors();

    expect($order->refresh()->start_time)->toBe('2026-12-01 05:00:00')
        ->and($order->end_time)->toBe('2026-12-01 10:00:00')
        ->and($order->status)->toBe('completed');
});
