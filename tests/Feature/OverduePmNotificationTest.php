<?php

use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('planned overdue PM notifies eligible recipients once with escalation, not other work or factories', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(8, 0));
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $foreign = Factory::factory()->create();
    $supervisor = User::factory()->create();
    $technician = User::factory()->create();
    $manager = User::factory()->create();
    $outsider = User::factory()->create();
    $wrongPanel = User::factory()->create();

    foreach ([
        [$supervisor, $factory, 'maintenance', 'section_manager'],
        [$technician, $factory, 'maintenance', 'reporter'],
        [$manager, $factory, 'maintenance', 'maintenance_admin'],
        [$outsider, $foreign, 'maintenance', 'maintenance_admin'],
        [$wrongPanel, $factory, 'hr', 'maintenance_admin'],
    ] as [$user, $site, $panel, $role]) {
        $user->factoryPanelAccesses()->create(['factory_id' => $site->id, 'panel_id' => $panel, 'role_id' => Role::findOrCreate($role, 'web')->id]);
    }

    $section = Section::create(['factory_id' => $factory->id, 'name' => 'نگهداری کوره', 'manager_id' => $supervisor->id]);
    $make = function (string $action = 'pm', string $status = 'pending', bool $planned = true) use ($factory, $technician, $section): WorkOrder {
        return $factory->workRequests()->create(['section_id' => $section->id, 'requested_by' => $technician->id, 'action_type' => $action])
            ->workOrder()->create(['assigned_to' => $technician->id, 'status' => $status, 'planned_start' => $planned ? now()->subHour() : null]);
    };
    $order = $make();
    $make('em');
    $make(status: 'completed');
    $make(planned: false);
    $supervisor->notifications()->delete(); // New-request notifications are not overdue alerts.

    $this->artisan('cmms:notify-overdue-pm')->expectsOutput('2')->assertSuccessful();
    expect($supervisor->notifications()->count())->toBe(1)
        ->and($technician->notifications()->count())->toBe(1)
        ->and($manager->notifications()->count())->toBe(0);
    $this->artisan('cmms:notify-overdue-pm')->expectsOutput('0')->assertSuccessful();

    $this->travel(24)->hours();
    $this->artisan('cmms:notify-overdue-pm')->expectsOutput('1')->assertSuccessful();
    expect($manager->notifications()->count())->toBe(1)
        ->and($outsider->notifications()->count())->toBe(0)
        ->and($wrongPanel->notifications()->count())->toBe(0)
        ->and(DB::table('pm_overdue_notices')->where('work_order_id', $order->id)->count())->toBe(3);
    $this->artisan('cmms:notify-overdue-pm')->expectsOutput('0')->assertSuccessful();
});
