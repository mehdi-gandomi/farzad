<?php

use App\Filament\HumanResources\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use App\Services\HumanResources\EmployeePrivateProfile;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('fa');
    $this->factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $manager = User::factory()->create();
    $manager->factoryPanelAccesses()->create([
        'factory_id' => $this->factory->id, 'panel_id' => 'hr',
        'role_id' => Role::findOrCreate('hr_manager', 'web')->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'))->id,
    ]);
    $this->actingAs($manager);
    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($this->factory);
    $this->basic = ['personnel_number' => 'TEST-PRIVATE', 'name' => 'کارمند آزمایشی'];
    $this->private = [
        'birth_date' => '1985-06-05', 'national_id' => '۰۰۱۲۳۴۵۶۷۹', 'gender' => 'male', 'marital_status' => 'married',
        'children_count' => 0, 'military_status' => 'completed', 'residence' => 'شیراز', 'insured' => true,
        'insurance_number' => '٠٠٧٧١١٢٢', 'phone' => '۰۹۱۲۱۲۳۴۵۶۷',
    ];
});

test('the employee form encrypts private information, normalizes identifiers and never preloads them', function () {
    Livewire::test(ManageEmployees::class)->callAction('create', data: [...$this->basic, ...$this->private])->assertHasNoActionErrors();
    $record = Employee::where('personnel_number', 'TEST-PRIVATE')->sole();
    expect($record->private_profile)->toMatchArray([
        'birth_date' => '1985-06-05', 'national_id' => '0012345679', 'insurance_number' => '00771122', 'phone' => '09121234567', 'children_count' => 0,
    ]);
    expect($record->getRawOriginal('private_profile'))->not->toContain('0012345679', '00771122', '09121234567')
        ->and($record->toArray())->not->toHaveKey('private_profile')
        ->and($record->getAttributes())->not->toHaveKey('national_id')
        ->and($record->user_id)->toBeNull();

    Livewire::test(ManageEmployees::class)
        ->assertDontSee('0012345679')
        ->mountAction(TestAction::make('edit')->table($record))
        ->assertSet('mountedActions.0.data.national_id', null)
        ->assertSet('mountedActions.0.data.insurance_number', null)
        ->assertSet('mountedActions.0.data.phone', null)
        ->assertSet('mountedActions.0.data.military_status', 'completed');
});

test('edit clears conditional values, retains blank identifiers and can explicitly remove an identifier', function () {
    Livewire::test(ManageEmployees::class)->callAction('create', data: [...$this->basic, ...$this->private])->assertHasNoActionErrors();
    $record = Employee::where('personnel_number', 'TEST-PRIVATE')->sole();
    Livewire::test(ManageEmployees::class)->callAction(TestAction::make('edit')->table($record), data: [
        'gender' => 'female', 'military_status' => 'completed', 'insured' => false, 'insurance_number' => '123444', 'remove_phone' => true,
    ])->assertHasNoActionErrors();
    $profile = $record->refresh()->private_profile;
    expect($profile)->toMatchArray(['gender' => 'female', 'national_id' => '0012345679'])
        ->and($profile)->not->toHaveKey('military_status')
        ->and($profile)->not->toHaveKey('insurance_number')
        ->and($profile)->not->toHaveKey('phone');
});

test('future dates, malformed national IDs and missing insurance number are rejected', function () {
    Livewire::test(ManageEmployees::class)->callAction('create', data: [
        ...$this->basic, 'birth_date' => today('Asia/Tehran')->addDay()->toDateString(), 'national_id' => '۰۰۱۲۳۴۵۶۷۰', 'insured' => true,
    ])->assertHasActionErrors(['birth_date']);
    Livewire::test(ManageEmployees::class)->callAction('create', data: [
        ...$this->basic, 'national_id' => '۰۰۱۲۳۴۵۶۷۰',
    ])->assertHasActionErrors(['national_id']);
    Livewire::test(ManageEmployees::class)->callAction('create', data: [
        ...$this->basic, 'insured' => true,
    ])->assertHasActionErrors(['insurance_number']);
    expect(Employee::where('personnel_number', 'TEST-PRIVATE')->exists())->toBeFalse();
});

test('private form projection rejects a foreign factory record and a self service user', function () {
    $outside = Factory::factory()->create();
    Filament::setTenant(null);
    $record = Employee::create([...$this->basic, 'factory_id' => $outside->id]);
    Filament::setTenant($this->factory);
    expect(fn () => EmployeePrivateProfile::formData($record))->toThrow(HttpException::class);
    $own = Employee::create([...$this->basic, 'factory_id' => $this->factory->id]);
    $user = User::factory()->create();
    $user->factoryPanelAccesses()->create([
        'factory_id' => $this->factory->id, 'panel_id' => 'hr', 'role_id' => Role::findOrCreate('hr_employee', 'web')->id,
    ]);
    $this->actingAs($user);
    expect(fn () => EmployeePrivateProfile::formData($own))->toThrow(HttpException::class);
});
