<?php

use App\Filament\Maintenance\Resources\PmSchedule\Pages\CreatePmSchedule;
use App\Models\Equipment;
use App\Models\EquipmentFamily;
use App\Models\Factory;
use App\Models\PartRequest;
use App\Models\PmSchedule;
use App\Models\Section;
use App\Models\User;
use App\Models\WorkOrder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('a PM can route parts requests to its responsible section without granting access to another section', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'کوره']);
    $otherSection = Section::create(['factory_id' => $factory->id, 'name' => 'آسیاب']);
    $otherFactory = Factory::whereKeyNot($factory->id)->firstOrFail();
    $outside = Section::create(['factory_id' => $otherFactory->id, 'name' => 'کارخانهٔ دیگر']);
    $manager = User::factory()->create(['section_id' => $section->id]);
    $otherManager = User::factory()->create(['section_id' => $otherSection->id]);
    $section->update(['manager_id' => $manager->id]);
    $otherSection->update(['manager_id' => $otherManager->id]);
    $role = Role::findOrCreate('section_manager', 'web');
    $role->givePermissionTo(Permission::findOrCreate('create_part_request', 'web'));
    foreach ([$manager, $otherManager] as $user) {
        $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    }

    $planner = User::factory()->create();
    $planner->assignRole(Role::findOrCreate('super_admin', 'web'));
    $family = EquipmentFamily::create(['name' => 'Kiln', 'code' => 'KILN']);
    $equipment = Equipment::factory()->create(['factory_id' => $factory->id, 'equipment_family_id' => $family->id]);
    $this->actingAs($planner);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    $data = [
        'equipment_id' => $equipment->id, 'title' => 'Kiln service', 'pm_level' => 'PM3',
        'frequency_type' => 'weekly', 'frequency_value' => 1,
        'next_due_at' => '2026-12-01 09:00:00', 'is_active' => true,
    ];
    Livewire::test(CreatePmSchedule::class)->fillForm([...$data, 'section_id' => $outside->id])
        ->call('create')->assertHasFormErrors(['section_id']);
    Livewire::test(CreatePmSchedule::class)->fillForm([...$data, 'section_id' => $section->id])
        ->call('create')->assertHasNoFormErrors();

    expect(PmSchedule::sole()->generateOccurrence($planner))->toBeTrue();
    $order = WorkOrder::sole();
    expect($order->workRequest->section_id)->toBe($section->id);
    expect(Gate::forUser($manager)->allows('create', [PartRequest::class, $order]))->toBeTrue()
        ->and(Gate::forUser($otherManager)->allows('create', [PartRequest::class, $order]))->toBeFalse();
    $order->update(['status' => 'completed']);
    expect(Gate::forUser($manager)->allows('create', [PartRequest::class, $order]))->toBeFalse();
});
