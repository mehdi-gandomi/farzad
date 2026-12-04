<?php

use App\Filament\Maintenance\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Maintenance\Resources\Equipment\RelationManagers\EquipmentWorkHistoryRelationManager;
use App\Models\Factory;
use App\Models\User;
use App\Policies\EquipmentPolicy;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('equipment history displays only requests in its own factory and protects the equipment from panel deletion', function () {
    $actor = User::factory()->create();
    $actor->assignRole(Role::findOrCreate('super_admin', 'web'));
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $other = Factory::factory()->create();
    $asset = $factory->equipment()->create(['name' => 'کوره آزمون تاریخچه']);
    $unused = $factory->equipment()->create(['name' => 'تجهیز بدون سابقه']);
    $make = fn (Factory $site) => $site->workRequests()->create([
        'equipment_id' => $asset->id, 'requested_by' => $actor->id, 'action_type' => 'pm',
    ]);
    $valid = $make($factory);
    $incorrectlyLinked = $make($other);
    $foreignAsset = $other->equipment()->create(['name' => 'پرس کارخانه دیگر']);

    $this->actingAs($actor);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    expect(EquipmentWorkHistoryRelationManager::canViewForRecord($asset, EditEquipment::class))->toBeTrue()
        ->and(EquipmentWorkHistoryRelationManager::canViewForRecord($foreignAsset, EditEquipment::class))->toBeFalse()
        ->and(app(EquipmentPolicy::class)->delete($actor, $asset))->toBeFalse()
        ->and(app(EquipmentPolicy::class)->delete($actor, $unused))->toBeTrue();
    Livewire::test(EquipmentWorkHistoryRelationManager::class, ['ownerRecord' => $asset, 'pageClass' => EditEquipment::class])
        ->assertCanSeeTableRecords([$valid])
        ->assertCanNotSeeTableRecords([$incorrectlyLinked]);
});
