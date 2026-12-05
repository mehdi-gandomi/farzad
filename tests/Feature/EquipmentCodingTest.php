<?php

use App\Filament\Maintenance\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Maintenance\Resources\Equipment\Pages\EditEquipment;
use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\FarzadTileErpDemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('equipment creation suggests an available code and accepts a valid override from a coded demo unit', function () {
    config(['farzad_demo.password' => bin2hex(random_bytes(24)), 'app.locale' => 'fa']);
    $this->seed(FarzadTileErpDemoSeeder::class);
    $demo = Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->sole();
    $manager = User::where('username', 'farzad-demo-manager')->sole();
    $unit = Section::where('factory_id', $demo->id)->where('code', '11')->sole();
    $demo->equipment()->create(['name' => 'بالمیل قبلی', 'code' => '99BM1101']);

    $this->actingAs($manager);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($demo);

    $form = Livewire::test(CreateEquipment::class)
        ->assertSee('نوع دستگاه')
        ->assertDontSee('برای کدگذاری')
        ->set('data.name', 'بالمیل جدید')
        ->set('data.coding_type', 'BM')
        ->set('data.coding_section', $unit->id);

    $suggestion = $form->get('data.code');
    expect($suggestion)->toMatch('/^99BM11[0-9]{2}$/')->not->toBe('99BM1101');
    $override = $suggestion === '99BM1122' ? '99BM1123' : '99BM1122';

    $form
        ->set('data.code', '99BM1199')->call('create')->assertHasFormErrors(['code' => 'regex'])
        ->set('data.code', '99BM1101')->call('create')->assertHasFormErrors(['code' => 'unique'])
        ->set('data.code', '01BM1102')->call('create')->assertHasFormErrors(['code'])
        ->assertSee(__('equipment-coding.prefix'))
        ->set('data.code', $override)->call('create')->assertHasNoFormErrors();

    expect($demo->equipment()->where('name', 'بالمیل جدید')->sole()->code)->toBe($override);
});

test('legacy equipment codes can be kept when saving an existing record, but new edits are validated', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $equipment = $factory->equipment()->create(['name' => 'بالمیل آزمایشی', 'code' => 'DEMO-MILL-01']);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
        ->set('data.installation_date', '2025-03-21 00:00:00')
        ->call('save')->assertHasNoFormErrors()
        ->set('data.code', 'wrong')->call('save')->assertHasFormErrors(['code' => 'regex'])
        ->set('data.code', '01BM1102')->call('save')->assertHasNoFormErrors();

    expect($equipment->refresh()->code)->toBe('01BM1102')
        ->and($equipment->installation_date)->toBe('2025-03-21');
});
