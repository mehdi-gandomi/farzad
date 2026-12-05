<?php

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('user management defaults to allowing login and saves the checkbox without removing employment or workspace roles', function () {
    $admin = User::factory()->create(['username' => 'qa-login-admin']);
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user = User::factory()->create(['username' => 'qa-login-staff']);
    $tile = Factory::where('slug', 'tile')->sole();
    $user->factoryPanelAccesses()->create(['factory_id' => $tile->id, 'panel_id' => 'maintenance', 'role_id' => Role::findOrCreate('reporter', 'web')->id]);
    $employee = $user->employeeProfiles()->create([
        'factory_id' => $tile->id, 'name' => 'تکنسین آزمایشی', 'personnel_number' => 'QA-LOGIN',
    ]);

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(CreateUser::class)->assertSet('data.login_enabled', true)->fillForm([
        'name' => 'کاربر آزمایشی', 'username' => 'qa-login-new', 'email' => 'qa-login-new@example.test',
        'password' => Str::random(20),
    ])->call('create')->assertHasNoFormErrors();
    expect(User::where('username', 'qa-login-new')->sole()->login_enabled)->toBeTrue();

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm(['login_enabled' => false])->call('save')->assertHasNoFormErrors();
    expect($user->refresh()->login_enabled)->toBeFalse()
        ->and(Employee::findOrFail($employee->id)->user_id)->toBe($user->id)
        ->and($user->factoryPanelAccesses()->count())->toBe(1)
        ->and($user->canBeImpersonated())->toBeFalse();

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm(['login_enabled' => true])->call('save')->assertHasNoFormErrors();
    expect($user->refresh()->login_enabled)->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanel('maintenance')))->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanel('hr')))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanel('automation')))->toBeFalse();

    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->set('data.login_enabled', false)->call('save')->assertHasNoFormErrors();
    expect($admin->refresh()->login_enabled)->toBeTrue();
});

test('disabled credentials fail at the common login even with a correct password', function () {
    $password = Str::random(20);
    $user = User::factory()->create(['username' => 'qa-login-disabled', 'password' => $password, 'login_enabled' => false]);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(Login::class)->fillForm(['username' => $user->username, 'password' => $password])
        ->call('authenticate')->assertHasErrors(['data.username']);
    $this->assertGuest();

    Livewire::test(Login::class)->fillForm(['username' => $user->email, 'password' => $password])
        ->call('authenticate')->assertHasErrors(['data.username']);
    $this->assertGuest();
});

test('an existing session and remembered identity lose access when sign-in is switched off', function () {
    $user = User::factory()->create(['username' => 'qa-login-staff']);
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $token = Str::random(60);
    $user->setRememberToken($token);
    $user->save();
    $sessionKey = Auth::guard('web')->getName();

    $this->withSession([$sessionKey => $user->id])->get('/admin')->assertOk();
    $this->assertAuthenticatedAs($user);
    $user->update(['login_enabled' => false]);

    Auth::forgetGuards(); // Equivalent to a new browser request reaching the server.
    $this->get('/panel-switch')->assertRedirect(route('filament.admin.auth.login'));
    $this->assertGuest();
    $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
    expect(Auth::guard('web')->getProvider()->retrieveByToken($user->id, $token))->toBeNull();

    $user->update(['login_enabled' => true]);
    expect(Auth::guard('web')->getProvider()->retrieveByToken($user->id, $token))->toBeNull();
});
