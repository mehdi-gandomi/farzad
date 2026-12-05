<?php

use Tests\TestCase;

pest()->extend(TestCase::class);

test('the public workspace entry is Persian by default and offers the localized sign-in link', function () {
    $this->get('/')->assertOk()
        ->assertSee('lang="fa" dir="rtl"', false)
        ->assertSee('سامانهٔ کارخانهٔ کاشی فرزاد')
        ->assertSee('ورود به سامانه')
        ->assertSee(route('filament.admin.auth.login'))
        ->assertDontSee('Deploy now');

    $this->withSession(['interface_locale' => 'en'])->get('/')->assertOk()
        ->assertSee('lang="en" dir="ltr"', false)
        ->assertSee('Farzad Tile Factory workspace');
});
