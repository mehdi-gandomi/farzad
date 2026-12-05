<?php

use App\Models\Factory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the factory and panel switchers each render one named icon trigger and retain their menu links', function () {
    config(['factories.enabled' => true]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $tile = Factory::where('slug', 'tile')->sole();
    $glaze = Factory::where('slug', 'glaze')->sole();

    $response = $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee(route('admin.active-factory', ['factory' => $glaze->slug]))
        ->assertSee('href="/maintenance"', false);
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $dom = new DOMXPath($document);

    foreach ([
        'farzad-factory-switch' => [__('Active factory').': '.$tile->name, $tile->name],
        'farzad-panel-switch' => [__('Panel selection'), __('Panel selection')],
    ] as $selector => [$name, $visibleText]) {
        $buttons = $dom->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' {$selector} ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' farzad-switch-trigger ')]");
        expect($buttons->length)->toBe(1);
        $trigger = $buttons->item(0);
        expect($trigger->getAttribute('aria-label'))->toBe($name)
            ->and(trim($dom->query(".//span[contains(@class,'farzad-switch-label')]", $trigger)->item(0)->textContent))->toBe($visibleText)
            ->and($dom->query(".//*[local-name()='svg']", $trigger)->length)->toBe(1);
    }
});
