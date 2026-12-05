<?php

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Filament\Maintenance\Resources\Equipment\Pages\EditEquipment;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TimePicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('equipment installation and warranty use the Persian calendar and keep canonical dates on save', function () {
    config(['app.locale' => 'fa']);
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $equipment = $factory->equipment()->create(['name' => 'کورهٔ خط یک']);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($user);
    $this->get(EquipmentResource::getUrl('edit', ['record' => $equipment], panel: 'maintenance', tenant: $factory))
        ->assertOk()
        ->assertSee('تاریخ نصب')
        ->assertSee('تاریخ پایان گارانتی')
        ->assertSee('پاک کردن تاریخ')
        ->assertSee('filamentJalaliFormComponent')
        ->assertSee('firstDayOfWeek: 6');

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
        ->fillForm(['installation_date' => '2025-03-21 00:00:00', 'warranty_expires_on' => '2026-03-21 00:00:00'])
        ->call('save')->assertHasNoFormErrors();
    $equipment->refresh();
    expect($equipment->installation_date)->toBe('2025-03-21')
        ->and($equipment->warranty_expires_on->toDateString())->toBe('2026-03-21');

    Livewire::test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
        ->fillForm(['warranty_expires_on' => null])->call('save')->assertHasNoFormErrors();
    expect($equipment->refresh()->warranty_expires_on)->toBeNull();
});

test('picker defaults distinguish dates, dates with time, time-only fields and English', function () {
    app()->setLocale('fa');

    $date = DatePicker::make('date');
    expect($date->isNative())->toBeFalse()
        ->and($date->getDisplayFormat())->toBe('Y/m/d')
        ->and($date->shouldCloseOnDateSelection())->toBeTrue();

    $dateTime = DateTimePicker::make('date_time')->seconds(false);
    expect($dateTime->isNative())->toBeFalse()
        ->and($dateTime->getDisplayFormat())->toBe('Y/m/d H:i')
        ->and($dateTime->shouldCloseOnDateSelection())->toBeFalse()
        ->and(TimePicker::make('time')->isNative())->toBeTrue();

    app()->setLocale('en');
    expect(DatePicker::make('date')->isNative())->toBeTrue();
});
