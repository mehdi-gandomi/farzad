<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('every available sidebar destination has an icon and the panel choices are localized', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($admin);
    $this->withSession(['interface_locale' => 'fa']);

    $paths = [
        '/admin',
        '/maintenance/factories/tile',
        '/automation/factories/tile/letters',
        '/hr/factories/tile/employees',
    ];
    foreach ($paths as $path) {
        $response = $this->get($path)->assertOk()
            ->assertSee('اتوماسیون اداری')->assertSee('منابع انسانی');
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $dom = new DOMXPath($document);
        $links = $dom->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-item-btn ')]");
        expect($links->length)->toBeGreaterThan(0);

        foreach ($links as $link) {
            $icons = $dom->query("./*[local-name()='svg' and contains(concat(' ', normalize-space(@class), ' '), ' fi-icon ')]", $link);
            expect($icons->length)->toBeGreaterThan(0, $path.': '.trim($link->textContent));
        }
    }

    $this->get('/panel-switch')->assertOk()->assertSee('اتوماسیون اداری')->assertSee('منابع انسانی');
    $this->withSession(['interface_locale' => 'en'])->get('/panel-switch')
        ->assertOk()->assertSee('Office Automation')->assertSee('Human Resources');
});
