<?php


pest()->extend(Tests\TestCase::class);
test('the interface defaults to Persian and supports a session-level English selection', function () {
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
});
