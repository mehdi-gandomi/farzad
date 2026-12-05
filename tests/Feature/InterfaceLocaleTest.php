<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the language picker defaults to hidden at sign-in and in the panel without changing Persian as the default', function () {
    expect(config('interface.show_language_picker'))->toBeFalse();

    $this->get(route('filament.maintenance.auth.login'))
        ->assertOk()->assertSee('lang="fa"', false)->assertDontSee('id="farzad-interface-locale"', false);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('id="farzad-interface-locale"', false);

    config(['interface.show_language_picker' => true]);
    $this->get('/admin')->assertOk()->assertSee('id="farzad-interface-locale"', false);
});

test('enabling the picker shows it and preserves session-level English selection', function () {
    config(['interface.show_language_picker' => true]);

    $this->get(route('filament.maintenance.auth.login'))
        ->assertOk()->assertSee('lang="fa"', false)->assertSee('زبان رابط');

    $this->from(route('filament.maintenance.auth.login'))
        ->post(route('interface.locale'), ['locale' => 'en'])
        ->assertRedirect(route('filament.maintenance.auth.login'))
        ->assertSessionHas('interface_locale', 'en');

    $this->get(route('filament.maintenance.auth.login'))
        ->assertOk()->assertSee('lang="en"', false)->assertSee('Interface language');

    $this->postJson(route('interface.locale'), ['locale' => 'xx'])
        ->assertUnprocessable()->assertJsonValidationErrors('locale')
        ->assertSessionHas('interface_locale', 'en');

    config(['interface.show_language_picker' => false]);
    $this->get(route('filament.maintenance.auth.login'))
        ->assertOk()->assertSee('lang="en"', false)->assertDontSee('id="farzad-interface-locale"', false);
});
