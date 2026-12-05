<?php

use App\Filament\Pages\Auth\Login;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the first-password reminder returns on every sign-in until changed without limiting authorized panels', function () {
    $password = Str::random(25);
    $user = User::factory()->create(['username' => 'qa-reminder', 'password' => $password]);
    $user->forceFill(['uses_temporary_password' => true])->save();
    $factory = Factory::where('slug', 'tile')->sole();
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'hr', 'role_id' => Role::findOrCreate('hr_employee', 'web')->id]);
    Employee::create(['factory_id' => $factory->id, 'user_id' => $user->id, 'name' => 'تست یادآوری رمز', 'personnel_number' => 'REMINDER-01']);

    $login = function (string $credential, string $redirect) use ($user): void {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Login::class)->fillForm(['username' => $user->username, 'password' => $credential])
            ->call('authenticate')->assertRedirect($redirect);
    };
    $reminder = route('initial-password.edit');
    $home = 'http://localhost/hr/factories/tile';
    $login($password, $reminder);

    $this->get($reminder)->assertOk()
        ->assertSee(__('initial-password.later'))
        ->assertSee('href="'.$home.'"', false)
        ->assertDontSee($password);
    $this->get($home.'/leave-requests')->assertOk();
    $this->get('/admin')->assertForbidden();
    expect($user->refresh()->uses_temporary_password)->toBeTrue();

    Auth::guard('web')->logout();
    $login($password, $reminder);
    $this->from($reminder)->post(route('initial-password.update'), [
        'current_password' => $password, 'password' => $password, 'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');
    expect($user->refresh()->uses_temporary_password)->toBeTrue();

    $new = Str::random(25);
    $this->from($reminder)->post(route('initial-password.update'), [
        'current_password' => 'not-the-right-temporary-password', 'password' => $new, 'password_confirmation' => $new,
    ])->assertSessionHasErrors('current_password');
    expect($user->refresh()->uses_temporary_password)->toBeTrue();

    $this->post(route('initial-password.update'), [
        'current_password' => $password, 'password' => $new, 'password_confirmation' => $new,
    ])->assertRedirect(route('filament.admin.auth.login'));
    $this->assertGuest();
    expect($user->refresh()->uses_temporary_password)->toBeFalse()
        ->and(Hash::check($new, $user->password))->toBeTrue()
        ->and(Hash::check($password, $user->password))->toBeFalse();

    $login($new, $home);
    $this->get($home.'/leave-requests')->assertOk();
});

test('guests cannot visit or submit the optional password-change page', function () {
    $login = route('filament.admin.auth.login');
    $this->get(route('initial-password.edit'))->assertRedirect($login);
    $this->post(route('initial-password.update'), [])->assertRedirect($login);
});
