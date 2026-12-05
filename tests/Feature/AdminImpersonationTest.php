<?php

use App\Filament\Resources\Users\Actions\AdminImpersonate;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\Facades\Impersonation;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the admin action signs into an eligible user with their permissions and restores the administrator', function () {
    $admin = User::factory()->create(['username' => 'admin-fixture']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['username' => 'reporter-fixture']);
    $tile = Factory::where('slug', 'tile')->sole();
    $user->factoryPanelAccesses()->create([
        'factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => Role::findOrCreate('reporter', 'web')->id,
    ]);
    $disabled = User::factory()->create(['login_enabled' => false]);
    $disabled->factoryPanelAccesses()->create([
        'factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => Role::findOrCreate('reporter', 'web')->id,
    ]);
    $anotherAdmin = User::factory()->create();
    $anotherAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $noPanel = User::factory()->create();
    Log::spy();

    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee(__('admin-impersonation.action'));
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(EditUser::class, ['record' => $user->id])->assertActionVisible('impersonate');

    $oldSession = session()->getId();
    Livewire::test(ListUsers::class)
        ->assertTableActionVisible('impersonate', $user)
        ->assertTableActionHidden('impersonate', $admin)
        ->assertTableActionHidden('impersonate', $anotherAdmin)
        ->assertTableActionHidden('impersonate', $disabled)
        ->assertTableActionHidden('impersonate', $noPanel)
        ->callTableAction('impersonate', $user)
        ->assertRedirect(route('panel-switch'));
    expect(Impersonation::isImpersonating())->toBeTrue()
        ->and(session()->getId())->not->toBe($oldSession);
    $this->assertAuthenticatedAs($user);
    $this->get('/panel-switch')->assertOk()->assertSee('بازگشت به حساب مدیر')
        ->assertSee('/maintenance/factories/tile')->assertDontSee('/maintenance/factories/glaze');
    $this->get('/maintenance/factories/tile')->assertOk();
    $this->get('/maintenance/factories/glaze')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    Log::shouldHaveReceived('notice')->with('User impersonation started', [
        'administrator_id' => $admin->id, 'user_id' => $user->id,
    ])->once();

    $impersonatedSession = session()->getId();
    $this->get(route('filament-impersonate.leave'))->assertRedirect(route('filament.admin.resources.users.index'));
    $this->assertAuthenticatedAs($admin);
    expect(Impersonation::isImpersonating())->toBeFalse()
        ->and(session()->getId())->not->toBe($impersonatedSession);
    $this->get('/admin/users')->assertOk();
    Log::shouldHaveReceived('notice')->with('User impersonation ended', [
        'administrator_id' => $admin->id, 'user_id' => $user->id,
    ])->once();
});

test('the action cannot start in an operational panel or for a factory manager', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $manager = User::factory()->create();
    $target = User::factory()->create();
    $tile = Factory::where('slug', 'tile')->sole();
    foreach ([[$manager, 'maintenance_admin'], [$target, 'reporter']] as [$user, $role]) {
        $user->factoryPanelAccesses()->create([
            'factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => Role::findOrCreate($role, 'web')->id,
        ]);
    }

    $this->actingAs($manager)->get('/admin/users')->assertForbidden();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    expect(AdminImpersonate::make()->impersonate($target))->toBeFalse();

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    expect(AdminImpersonate::make()->impersonate($target))->toBeFalse()
        ->and(Impersonation::isImpersonating())->toBeFalse();
    $this->assertAuthenticatedAs($admin);
});
