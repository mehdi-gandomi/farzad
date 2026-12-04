<?php

use App\Filament\Maintenance\Resources\SpareParts\Pages\ManageSpareParts;
use App\Filament\Maintenance\Resources\Warehouses\Pages\ManageWarehouses;
use App\Filament\Maintenance\Resources\Warehouses\WarehouseResource;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\EditWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\RelationManagers\PartRequestsRelationManager;
use App\Models\Factory;
use App\Models\Section;
use App\Models\SparePart;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkRequest;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('warehouse management uses factory permissions and transfer keeps aggregate inventory unchanged', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $elsewhere = Factory::factory()->create();
    $other = Warehouse::create(['factory_id' => $elsewhere->id, 'name' => 'انبار خارج از کارخانه', 'code' => 'WH.ELSE']);
    $user = User::factory()->create();
    $role = Role::findOrCreate('warehouse_tester', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $this->get(WarehouseResource::getUrl('index', panel: 'maintenance', tenant: $factory))->assertForbidden();
    $role->givePermissionTo(Permission::findOrCreate('manage_inventory', 'web'));

    Livewire::test(ManageWarehouses::class)
        ->assertCanNotSeeTableRecords([$other])
        ->callAction('create', ['name' => 'انبار سالن کوره', 'code' => 'KILN-SUB'])
        ->assertHasNoActionErrors();
    $warehouse = Warehouse::query()->where('factory_id', $factory->id)->where('code', 'KILN-SUB')->sole();
    $part = SparePart::create(['factory_id' => $factory->id, 'code' => 'RLR-1', 'name' => 'رولر سرامیکی']);
    $part->recordMovement(9, $user, 'موجودی افتتاحیه');
    Livewire::test(ManageSpareParts::class)->callTableAction('transfer', $part, data: [
        'source_warehouse_id' => 0, 'target_warehouse_id' => $warehouse->id, 'quantity' => 3,
    ])->assertHasNoTableActionErrors();
    $part->refresh();
    expect((int) $part->quantity)->toBe(9)
        ->and($part->quantityAt(null))->toBe(6)->and($part->quantityAt($warehouse->id))->toBe(3)
        ->and((int) $part->movements()->sum('quantity_change'))->toBe(9);
    $legs = $part->movements()->whereNotNull('transfer_reference')->orderBy('id')->get();
    expect($legs)->toHaveCount(2)->and($legs[0]->transfer_reference)->toBe($legs[1]->transfer_reference)
        ->and($legs[0]->warehouse_id)->toBeNull()->and((int) $legs[1]->warehouse_id)->toBe($warehouse->id)
        ->and((int) $legs->sum('quantity_change'))->toBe(0);
    expect(fn () => $part->transfer(1, null, $other->id, $user))->toThrow(ValidationException::class);
    expect(fn () => $part->recordMovement(1, $user, warehouseId: $other->id))->toThrow(ValidationException::class);
    expect(fn () => $part->transfer(1, $warehouse->id, $warehouse->id, $user))->toThrow(ValidationException::class);
    expect($part->movements()->count())->toBe(3);
});

test('warehouse-specific reservation blocks only its warehouse and partial delivery keeps ledger balanced', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'تعمیرات']);
    $warehouse = Warehouse::create(['factory_id' => $factory->id, 'name' => 'انبار پرس', 'code' => 'PRESS-SUB']);
    $otherWarehouse = Warehouse::create(['factory_id' => Factory::factory()->create()->id, 'name' => 'انبار دیگر', 'code' => 'OTHER']);
    $user = User::factory()->create();
    $role = Role::findOrCreate('maintenance_admin', 'web')->givePermissionTo(Permission::findOrCreate('manage_inventory', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $order = WorkRequest::create(['factory_id' => $factory->id, 'section_id' => $section->id, 'requested_by' => $user->id])->workOrder()->create();
    $request = fn (array $additional = []) => $order->partRequests()->create([
        'section_id' => $section->id, 'requested_by' => $user->id, 'part_name' => 'کیت آب‌بندی', 'quantity' => 4, ...$additional,
    ])->refresh();
    $part = SparePart::create(['factory_id' => $factory->id, 'code' => 'SEAL-4', 'name' => 'کیت آب‌بندی']);
    $part->recordMovement(10, $user);
    $legacy = $request(['status' => 'approved', 'spare_part_id' => $part->id, 'quantity' => 2]);
    $part->recordMovement(6, $user, warehouseId: $warehouse->id);
    $target = $request();
    $page = fn () => Livewire::test(PartRequestsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditWorkOrder::class]);
    $approve = ['decision' => 'approved', 'spare_part_id' => $part->id, 'warehouse_id' => $warehouse->id];

    $page()->callTableAction('processPartRequest', $target, data: [...$approve, 'warehouse_id' => $otherWarehouse->id])->assertHasTableActionErrors(['warehouse_id']);
    expect($target->refresh()->status)->toBe('pending');
    $page()->callTableAction('processPartRequest', $target, data: $approve)->assertHasNoTableActionErrors();
    expect($target->refresh()->warehouse_id)->toBe($warehouse->id)
        ->and($legacy->warehouse_id)->toBeNull()
        ->and($part->refresh()->availableQuantity())->toBe(10)
        ->and($part->availableQuantityAt(null))->toBe(8)
        ->and($part->availableQuantityAt($warehouse->id))->toBe(2);

    $contender = $request();
    $page()->callTableAction('processPartRequest', $contender, data: $approve)->assertNotified('موجودی آزاد برای رزرو کافی نیست.');
    expect(fn () => $part->transfer(3, $warehouse->id, null, $user))->toThrow(ValidationException::class);
    $page()->callTableAction('processPartRequest', $target, data: ['decision' => 'fulfilled', 'issued_quantity' => 3])
        ->assertHasNoTableActionErrors();

    expect($target->refresh()->status)->toBe('fulfilled')
        ->and((int) $part->refresh()->quantity)->toBe(13)
        ->and($part->quantityAt(null))->toBe(10)
        ->and($part->availableQuantityAt($warehouse->id))->toBe(3)
        ->and($part->movements()->where('warehouse_id', $warehouse->id)->where('quantity_change', -3)->count())->toBe(1);

    $page()->callTableAction('processPartRequest', $legacy, data: ['decision' => 'rejected'])->assertHasNoTableActionErrors();
    expect($part->availableQuantityAt(null))->toBe(10)->and($part->availableQuantity())->toBe(13);
});

test('warehouse migration retains older balances, history, and reservations in main warehouse', function () {
    $migration = require database_path('migrations/2026_12_05_080000_add_maintenance_warehouses.php');
    $migration->down();
    try {
        $factory = Factory::where('slug', 'tile')->firstOrFail();
        $section = Section::create(['factory_id' => $factory->id, 'name' => 'نت']);
        $user = User::factory()->create();
        $part = SparePart::create(['factory_id' => $factory->id, 'code' => 'OLD-1', 'name' => 'قطعه موجود']);
        $part->forceFill(['quantity' => 12])->save();
        $part->movements()->create(['recorded_by' => $user->id, 'quantity_change' => 12, 'notes' => 'رسید قبل از مایگریشن']);
        $order = WorkRequest::create(['factory_id' => $factory->id, 'section_id' => $section->id, 'requested_by' => $user->id])->workOrder()->create();
        $reservation = $order->partRequests()->create([
            'section_id' => $section->id, 'requested_by' => $user->id, 'part_name' => $part->name,
            'quantity' => 4, 'status' => 'approved', 'spare_part_id' => $part->id,
        ]);
    } finally {
        $migration->up();
    }

    expect((int) $part->refresh()->quantity)->toBe(12)
        ->and($part->quantityAt(null))->toBe(12)
        ->and($part->availableQuantityAt(null))->toBe(8)
        ->and($part->movements()->sole()->warehouse_id)->toBeNull()
        ->and($reservation->refresh()->warehouse_id)->toBeNull();
});
