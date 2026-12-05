<?php

use App\Filament\HumanResources\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use App\Services\HumanResources\CreateEmployee;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\ImpersonateManager;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    $this->factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $this->manager = User::factory()->create();
    $this->manager->factoryPanelAccesses()->create([
        'factory_id' => $this->factory->id, 'panel_id' => 'hr',
        'role_id' => Role::findOrCreate('hr_manager', 'web')->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'))->id,
    ]);
    $this->actingAs($this->manager);
    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($this->factory);
    $this->account = [
        'personnel_number' => 'TEST-PROVISION', 'name' => 'کارمند جدید', 'is_active' => true, 'create_account' => true,
        'account_username' => 'staff.provisioned', 'account_email' => 'staff-provisioned@example.test',
        'account_password' => 'LongTemporary!68293', 'account_password_confirmation' => 'LongTemporary!68293',
    ];
});

test('employee account checkbox defaults off and an existing profile may be created without credentials', function () {
    Livewire::test(ManageEmployees::class)->mountAction('create')->assertSet('mountedActions.0.data.create_account', false);
    Livewire::test(ManageEmployees::class)->callAction('create', data: [
        'personnel_number' => 'TEST-NO-ACCOUNT', 'name' => 'کارمند بدون حساب',
    ])->assertHasNoActionErrors();
    $employee = Employee::where('personnel_number', 'TEST-NO-ACCOUNT')->sole();
    expect($employee->user_id)->toBeNull()->and($employee->factory_id)->toBe($this->factory->id);
    expect(User::count())->toBe(1);
});

test('the real employee form provisions an enabled hashed account with only a local self service role', function () {
    $component = Livewire::test(ManageEmployees::class)->callAction('create', data: $this->account)->assertHasNoActionErrors();
    $component->assertSet('mountedActions', []);
    $employee = Employee::where('personnel_number', $this->account['personnel_number'])->sole();
    $user = $employee->user;
    expect($user->username)->toBe('staff.provisioned')
        ->and($user->login_enabled)->toBeTrue()
        ->and($user->uses_temporary_password)->toBeTrue()
        ->and(Hash::check($this->account['account_password'], $user->getRawOriginal('password')))->toBeTrue()
        ->and($user->getRawOriginal('password'))->not->toBe($this->account['account_password'])
        ->and($user->roles()->count())->toBe(0);
    $access = $user->factoryPanelAccesses()->sole();
    expect($access->factory_id)->toBe($this->factory->id)
        ->and($access->panel_id)->toBe('hr')
        ->and($access->role->name)->toBe('hr_employee')
        ->and($user->canAccessPanel(Filament::getPanel('maintenance')))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanel('automation')))->toBeFalse()
        ->and($user->hasWorkspacePermission('manage_hr'))->toBeFalse();
});

test('provisioning rejects personal-number usernames, long multibyte passwords and duplicate accounts', function () {
    $service = app(CreateEmployee::class);
    expect(fn () => $service->handle([...$this->account, 'account_username' => '09123456789']))->toThrow(ValidationException::class);
    $long = str_repeat('آ', 36).'a1';
    expect(fn () => $service->handle([...$this->account, 'account_password' => $long, 'account_password_confirmation' => $long]))
        ->toThrow(ValidationException::class, __('employee-account.password_length'));
    expect(fn () => $service->handle([...$this->account, 'is_active' => false]))->toThrow(ValidationException::class);
    User::factory()->create(['email' => $this->account['account_email']]);
    Livewire::test(ManageEmployees::class)->callAction('create', data: $this->account)->assertHasActionErrors(['account_email']);
    expect(Employee::where('personnel_number', $this->account['personnel_number'])->exists())->toBeFalse();
});

test('server denies cross factory links, impersonation and privileged employee roles', function () {
    $service = app(CreateEmployee::class);
    $outside = Factory::factory()->create();
    $section = Section::create(['name' => 'Outside', 'factory_id' => $outside->id]);
    expect(fn () => $service->handle([...$this->account, 'section_id' => $section->id]))->toThrow(ValidationException::class);

    $ordinary = User::factory()->create();
    $ordinary->factoryPanelAccesses()->create([
        'factory_id' => $this->factory->id, 'panel_id' => 'hr', 'role_id' => Role::findOrCreate('hr_employee', 'web')->id,
    ]);
    $this->actingAs($ordinary);
    expect(fn () => $service->handle($this->account))->toThrow(HttpException::class);
    $this->actingAs($this->manager);
    session()->put(ImpersonateManager::SESSION_KEY, $ordinary->id);
    expect(fn () => $service->handle($this->account))->toThrow(HttpException::class);
    session()->forget(ImpersonateManager::SESSION_KEY);
    Role::findByName('hr_employee', 'web')->givePermissionTo(Permission::findByName('manage_hr', 'web'));
    expect(fn () => $service->handle($this->account))->toThrow(ValidationException::class, __('employee-account.role_misconfigured'));
    expect(User::where('email', $this->account['account_email'])->exists())->toBeFalse()
        ->and(Employee::where('personnel_number', $this->account['personnel_number'])->exists())->toBeFalse();
});
