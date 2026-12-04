<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('one user can have distinct roles and factories, through the real admin assignment form', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['username' => 'matrix-staff']);
    $tile = Factory::where('slug', 'tile')->firstOrFail();
    $glaze = Factory::where('slug', 'glaze')->firstOrFail();
    $automation = Role::findOrCreate('automation_clerk', 'web');
    $tech = Role::findOrCreate('technician', 'web');
    $hr = Role::findOrCreate('hr_employee', 'web');

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(EditUser::class, ['record' => $user->id])->fillForm(['factoryPanelAccesses' => [[
        'factory_id' => $tile->id, 'panel_id' => 'automation', 'role_id' => $tech->id,
    ]]])->call('save')->assertHasFormErrors(['factoryPanelAccesses.0.role_id']);
    expect($user->factoryPanelAccesses()->count())->toBe(0);

    Livewire::test(EditUser::class, ['record' => $user->id])->fillForm(['factoryPanelAccesses' => [
        ['factory_id' => $tile->id, 'panel_id' => 'automation', 'role_id' => $automation->id],
        ['factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => $tech->id],
        ['factory_id' => $glaze->id, 'panel_id' => 'hr', 'role_id' => $hr->id],
    ]])->call('save')->assertHasNoFormErrors();
    expect($user->factoryPanelAccesses()->count())->toBe(3);
    Employee::create(['factory_id' => $glaze->id, 'user_id' => $user->id, 'name' => 'کارمند آزمایشی', 'personnel_number' => 'EMP-01', 'is_active' => true]);

    $this->actingAs($user)->get('/panel-switch')
        ->assertOk()->assertSee('/automation/factories/tile')->assertSee('/maintenance/factories/tile')
        ->assertSee('/hr/factories/glaze')->assertDontSee('/automation/factories/glaze');
    $this->get('/automation/factories/tile/letters')->assertOk();
    $this->get('/automation/factories/glaze/letters')->assertForbidden();
    $this->get('/maintenance/factories/tile')->assertOk();
    $this->get('/maintenance/factories/glaze')->assertForbidden();
    $this->get('/hr/factories/glaze/leave-requests')->assertOk();
    $this->get('/hr/factories/glaze/employees')->assertForbidden();
    $this->get('/hr/factories/tile/leave-requests')->assertForbidden();

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $assignmentKeys = $user->factoryPanelAccesses()->get()->reject(fn ($row) => $row->panel_id === 'automation')
        ->mapWithKeys(fn ($row) => ['record-'.$row->id => $row->only(['factory_id', 'panel_id', 'role_id'])])->all();
    Livewire::test(EditUser::class, ['record' => $user->id])->set('data.factoryPanelAccesses', $assignmentKeys)
        ->call('save')->assertHasNoFormErrors();
    expect($user->factoryPanelAccesses()->count())->toBe(2);
    $this->actingAs($user)->get('/automation/factories/tile/letters')->assertForbidden();
    $this->get('/maintenance/factories/tile')->assertOk();
    $this->get('/hr/factories/glaze/leave-requests')->assertOk();
});
