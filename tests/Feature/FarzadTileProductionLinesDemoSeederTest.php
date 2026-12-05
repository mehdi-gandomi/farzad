<?php

use App\Models\Factory;
use App\Models\Location;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\FarzadTileErpDemoSeeder;
use Database\Seeders\FarzadTileMaintenanceDemoSeeder;
use Database\Seeders\FarzadTileProductionLinesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('a fresh demo includes six lines, their child areas and non duplicated common equipment', function () {
    config(['farzad_demo.password' => bin2hex(random_bytes(24))]);
    $this->artisan('db:seed', ['--class' => FarzadTileProductionLinesDemoSeeder::class])->assertSuccessful();

    $factory = Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->sole();
    $locations = Location::where('factory_id', $factory->id);
    $lines = (clone $locations)->whereIn('code', array_map(fn (int $number): string => 'DEMO-LINE-'.$number, range(31, 36)))->get()->keyBy('code');

    expect($lines)->toHaveCount(6)
        ->and($lines->pluck('parent_id')->unique()->count())->toBe(4)
        ->and($lines['DEMO-LINE-31']->parent_id)->toBe($lines['DEMO-LINE-32']->parent_id)
        ->and($lines['DEMO-LINE-33']->parent_id)->not->toBe($lines['DEMO-LINE-31']->parent_id)
        ->and($lines['DEMO-LINE-35']->parent_id)->toBe($lines['DEMO-LINE-34']->parent_id)
        ->and(Section::where('factory_id', $factory->id)->whereBetween('code', ['31', '37'])->count())->toBe(7);

    foreach ($lines as $line) {
        expect($line->parent?->parent?->code)->toBe('DEMO-SITE')
            ->and($line->children()->count())->toBe(4);
        foreach ($line->children as $area) {
            $equipment = $area->equipment()->sole();
            expect((int) $equipment->factory_id)->toBe($factory->id)
                ->and($equipment->isValidCode())->toBeTrue();
        }
    }

    $shared = (clone $locations)->where('code', 'DEMO-BLD-SHARED')->sole();

    expect($factory->equipment()->whereIn('location_id', $shared->children()->pluck('id'))->count())->toBe(2)
        ->and($factory->equipment()->where('serial_number', 'DEMO-TOPO-CP37')->sole()->location->parent_id)->toBe($shared->id)
        ->and($factory->equipment()->count())->toBe(34)
        ->and($factory->workRequests()->count())->toBe(5);
});

test('the line demo can run between existing demo seeders and never overwrites existing data', function () {
    $password = bin2hex(random_bytes(24));
    config(['farzad_demo.password' => $password]);
    $this->seed([FarzadTileMaintenanceDemoSeeder::class, FarzadTileErpDemoSeeder::class]);

    $real = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $factory = Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->sole();
    $existing = $factory->equipment()->where('code', 'DEMO-PRESS-01')->sole();
    $existing->update(['name' => 'پرس با نام سفارشی']);
    $baseLocation = $existing->location_id;
    $demoUser = User::where('username', 'farzad-demo-manager')->sole();

    $this->seed(FarzadTileProductionLinesDemoSeeder::class);
    $new = $factory->equipment()->where('serial_number', 'DEMO-TOPO-PR31')->sole();
    $new->update(['name' => 'پرس خط یک تغییرنام‌یافته', 'code' => '99PR3142']);
    $new->location->update(['name' => 'ناحیهٔ پرس با نام سفارشی']);

    config(['farzad_demo.password' => null]);
    $this->artisan('db:seed', ['--class' => FarzadTileProductionLinesDemoSeeder::class])->assertSuccessful();
    config(['farzad_demo.password' => bin2hex(random_bytes(24))]);
    $this->seed([FarzadTileErpDemoSeeder::class, FarzadTileMaintenanceDemoSeeder::class]);

    expect($existing->refresh()->name)->toBe('پرس با نام سفارشی')
        ->and($existing->location_id)->toBe($baseLocation)
        ->and($new->refresh()->code)->toBe('99PR3142')
        ->and($new->name)->toBe('پرس خط یک تغییرنام‌یافته')
        ->and($new->location->name)->toBe('ناحیهٔ پرس با نام سفارشی')
        ->and($factory->equipment()->count())->toBe(34)
        ->and($real->equipment()->where('serial_number', 'like', 'DEMO-TOPO-%')->exists())->toBeFalse()
        ->and(Location::where('factory_id', $real->id)->where('code', 'like', 'DEMO-BLD-%')->exists())->toBeFalse()
        ->and(Hash::check($password, $demoUser->refresh()->password))->toBeTrue();
});

test('the line demo refuses to seed production', function () {
    app()->instance('env', 'production');

    try {
        expect(fn () => app(FarzadTileProductionLinesDemoSeeder::class)->run())->toThrow(RuntimeException::class, 'محیط local یا testing');
        expect(Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->exists())->toBeFalse();
    } finally {
        app()->instance('env', 'testing');
    }
});
