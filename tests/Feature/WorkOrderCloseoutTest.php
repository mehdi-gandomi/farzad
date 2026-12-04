<?php

use App\Filament\Maintenance\Resources\WorkOrder\Pages\ListWorkOrders;
use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use App\Models\WorkOrderCloseout;
use App\Models\WorkRequest;
use App\Services\Cmms\WorkOrderCloseoutService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\ImpersonateManager;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function closeoutScenario(bool $critical = false): array
{
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'پرس '.Section::count()]);
    $other = Section::create(['factory_id' => $factory->id, 'name' => 'آسیاب '.Section::count()]);
    $tech = User::factory()->create(['section_id' => $section->id]);
    $supervisor = User::factory()->create(['section_id' => $section->id]);
    $outsider = User::factory()->create(['section_id' => $other->id]);
    $manager = User::factory()->create();
    $section->update(['manager_id' => $supervisor->id]);
    $other->update(['manager_id' => $outsider->id]);

    foreach ([[$tech, 'technician'], [$supervisor, 'section_manager'], [$outsider, 'section_manager'], [$manager, 'maintenance_admin']] as [$user, $roleName]) {
        $role = Role::findOrCreate($roleName, 'web');
        $role->givePermissionTo(Permission::findOrCreate('close_work_request', 'web'));
        $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    }
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::auth()->setUser($tech);
    Filament::setTenant($factory);

    $request = WorkRequest::create([
        'factory_id' => $factory->id, 'section_id' => $section->id, 'requested_by' => $tech->id,
        'action_type' => 'pm', 'work_priority' => $critical ? 'critical' : 'normal', 'status' => 'reviewed',
    ]);
    $order = $request->workOrder()->create(['status' => 'in_progress', 'assigned_to' => $tech->id]);

    return [$order, $tech, $supervisor, $outsider, $manager];
}

test('section work is not completed until its supervisor approves and audit shows both people', function () {
    [$order, $tech, $supervisor, $outsider, $manager] = closeoutScenario();
    $this->actingAs($tech);
    Livewire::test(ListWorkOrders::class)->callTableAction('completeWorkOrder', $order, data: [
        'work_description' => 'تعویض فیلتر',
        'labors' => [['user_id' => $tech->id, 'duration_minutes' => 30]],
        'parts' => [['part_name' => 'فیلتر', 'quantity' => 1]],
    ])->assertHasNoTableActionErrors();

    $review = $order->refresh()->latestCloseout;
    expect($review->state)->toBe(WorkOrderCloseout::SUPERVISOR)
        ->and($review->submitted_by)->toBe($tech->id)
        ->and($order->status)->toBe('in_progress')
        ->and($order->labors()->count())->toBe(0);
    expect(fn () => $order->update(['status' => 'completed']))->toThrow(HttpException::class);
    $order->refresh();

    foreach ([$tech, $outsider, $manager] as $actor) {
        $this->actingAs($actor);
        Livewire::test(ListWorkOrders::class)->assertTableActionHidden('reviewWorkOrderCloseout', $order);
        expect(fn () => app(WorkOrderCloseoutService::class)->decide($order, $actor, $review->id, $review->state, 'approved', null))
            ->toThrow(HttpException::class);
    }

    $this->actingAs($supervisor);
    Livewire::test(ListWorkOrders::class)
        ->callTableAction('reviewWorkOrderCloseout', $order, data: ['decision' => 'approved'])
        ->assertHasNoTableActionErrors();
    expect($order->refresh()->status)->toBe('completed')
        ->and($order->workRequest->status)->toBe('completed')
        ->and($order->labors()->count())->toBe(1)
        ->and($order->parts()->count())->toBe(1)
        ->and($review->decisions()->sole()->reviewer_id)->toBe($supervisor->id);
    Livewire::test(ListWorkOrders::class)->assertTableActionHidden('reviewWorkOrderCloseout', $order);
});

test('critical work requires distinct supervisor and manager decisions before closure', function () {
    [$order, $tech, $supervisor, $outsider, $manager] = closeoutScenario(critical: true);
    $flow = app(WorkOrderCloseoutService::class);
    $flow->submit($order, $tech, ['work_description' => 'سرویس بحرانی'], []);
    $review = $order->refresh()->latestCloseout;
    $this->actingAs($supervisor);
    $flow->decide($order, $supervisor, $review->id, WorkOrderCloseout::SUPERVISOR, 'approved', null);

    expect($order->refresh()->status)->toBe('in_progress')
        ->and($review->refresh()->state)->toBe(WorkOrderCloseout::MANAGER);
    expect(fn () => $flow->decide($order, $supervisor, $review->id, WorkOrderCloseout::MANAGER, 'approved', null))
        ->toThrow(HttpException::class);
    $this->actingAs($manager);
    expect(fn () => $flow->decide($order, $manager, $review->id, WorkOrderCloseout::SUPERVISOR, 'approved', null))
        ->toThrow(HttpException::class);

    $flow->decide($order, $manager, $review->id, WorkOrderCloseout::MANAGER, 'approved', null);
    expect($order->refresh()->status)->toBe('completed')
        ->and($review->decisions()->orderBy('id')->pluck('reviewer_id')->all())->toBe([$supervisor->id, $manager->id]);
});

test('returning a report is audited and a stale revision cannot close a resubmitted report', function () {
    [$order, $tech, $supervisor] = closeoutScenario();
    $flow = app(WorkOrderCloseoutService::class);
    $flow->submit($order, $tech, ['work_description' => 'نسخه اول'], []);
    $review = $order->refresh()->latestCloseout;
    $this->actingAs($supervisor);
    expect(fn () => $flow->decide($order, $supervisor, $review->id, WorkOrderCloseout::SUPERVISOR, 'returned', ' '))
        ->toThrow(ValidationException::class);

    $flow->decide($order, $supervisor, $review->id, WorkOrderCloseout::SUPERVISOR, 'returned', 'نتیجه تست اضافه شود');
    expect($review->refresh()->state)->toBe(WorkOrderCloseout::RETURNED)
        ->and($review->decisions()->sole()->reason)->toBe('نتیجه تست اضافه شود');
    $this->actingAs($tech);
    $flow->submit($order, $tech, ['work_description' => 'نسخه اصلاح‌شده'], []);
    $this->actingAs($supervisor);
    expect(fn () => $flow->decide($order, $supervisor, $review->id, WorkOrderCloseout::SUPERVISOR, 'approved', null))
        ->toThrow(HttpException::class);
    $current = $order->refresh()->latestCloseout;
    $flow->decide($order, $supervisor, $current->id, WorkOrderCloseout::SUPERVISOR, 'approved', null);
    expect($order->refresh()->work_description)->toBe('نسخه اصلاح‌شده')
        ->and($order->closeouts()->count())->toBe(2);
});

test('a valid supervisor cannot sign under impersonation and cannot approve their own submission', function () {
    [$order, $tech, $supervisor, $outsider, $manager] = closeoutScenario();
    $flow = app(WorkOrderCloseoutService::class);
    $this->actingAs($supervisor);
    Role::findByName('section_manager', 'web')->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));
    $flow->submit($order, $supervisor, ['work_description' => 'گزارش سرپرست'], []);
    $own = $order->refresh()->latestCloseout;
    expect(fn () => $flow->decide($order, $supervisor, $own->id, $own->state, 'approved', null))->toThrow(HttpException::class);

    [$otherOrder, $otherTech, $otherSupervisor, $otherOutsider, $otherManager] = closeoutScenario();
    $this->actingAs($otherTech);
    $flow->submit($otherOrder, $otherTech, ['work_description' => 'گزارش تکنسین'], []);
    $review = $otherOrder->refresh()->latestCloseout;
    expect(fn () => $flow->decide($otherOrder, $otherSupervisor, $review->id, $review->state, 'approved', null))->toThrow(HttpException::class);

    $this->actingAs($otherSupervisor);
    session()->put(ImpersonateManager::SESSION_KEY, $otherManager->id);
    expect(fn () => $flow->decide($otherOrder, $otherSupervisor, $review->id, $review->state, 'approved', null))->toThrow(HttpException::class);
    expect($review->decisions()->count())->toBe(0);
});
