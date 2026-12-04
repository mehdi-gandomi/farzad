<?php

use App\Filament\Maintenance\Pages\MaintenanceCalendar;
use App\Models\Equipment;
use App\Models\Factory;
use App\Models\User;
use App\Models\WorkRequest;
use App\Services\Cmms\JalaliCalendarRange;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the Jalali calendar grid starts on Saturday and observes actual Esfand leap days', function () {
    $esfand = JalaliCalendarRange::month(CarbonImmutable::parse('2025-03-01 12:00', 'UTC'));
    expect(JalaliCalendarRange::format($esfand->start, 'Y/m/d'))->toBe('۱۴۰۳/۱۲/۰۱')
        ->and(JalaliCalendarRange::format($esfand->end, 'Y/m/d'))->toBe('۱۴۰۴/۰۱/۰۱')
        ->and($esfand->days())->toHaveCount(30)
        ->and(collect($esfand->weekRows())->every(fn (array $row) => count($row) === 7))->toBeTrue();
    foreach ($esfand->weekRows() as $row) {
        if ($row[0] !== null) {
            expect($row[0]->isSaturday())->toBeTrue();
        }
    }

    $ordinaryEsfand = JalaliCalendarRange::month(CarbonImmutable::parse('2026-03-01 12:00', 'UTC'));
    expect($ordinaryEsfand->days())->toHaveCount(29)
        ->and(JalaliCalendarRange::format($ordinaryEsfand->end, 'Y/m/d'))->toBe('۱۴۰۵/۰۱/۰۱');

    $nowruz = JalaliCalendarRange::month(CarbonImmutable::parse('2025-03-01 12:00', 'UTC'), 1);
    expect($nowruz->days())->toHaveCount(31)
        ->and($nowruz->start->eq($esfand->end))->toBeTrue()
        ->and(JalaliCalendarRange::month($nowruz->start, -1)->start->eq($esfand->start))->toBeTrue();
});

test('the maintenance month follows Tehran midnight and does not leak adjacent month or factory events', function () {
    $this->travelTo(CarbonImmutable::parse('2025-03-20 19:50:00', 'UTC'));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $outside = Factory::whereKeyNot($factory->id)->firstOrFail();
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    foreach ([
        [$factory, 'بازدید آخر اسفند', '2025-03-20 20:29:00'],
        [$factory, 'بازدید آغاز فروردین', '2025-03-20 20:30:00'],
        [$outside, 'خارج از کارخانه', '2025-03-20 20:29:00'],
    ] as [$site, $name, $start]) {
        $equipment = Equipment::factory()->create(['factory_id' => $site->id, 'name' => $name]);
        $request = WorkRequest::create(['factory_id' => $site->id, 'equipment_id' => $equipment->id, 'requested_by' => $user->id]);
        $request->workOrder()->create(['status' => 'pending', 'planned_start' => $start]);
    }

    $page = Livewire::test(MaintenanceCalendar::class)
        ->call('setViewMode', 'month')->assertSee('اسفند ۱۴۰۳')
        ->assertSee('بازدید آخر اسفند')->assertSee('۲۳:۵۹')
        ->assertDontSee('بازدید آغاز فروردین')->assertDontSee('خارج از کارخانه');
    $dom = new DOMDocument;
    $dom->loadHTML('<?xml encoding="UTF-8">'.$page->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $headers = new DOMXPath($dom)->query('//table[@data-calendar-mode="month"]/thead/tr/th');
    expect(iterator_to_array($headers))->toHaveCount(7)
        ->and(array_map(fn (DOMNode $node) => trim($node->textContent), iterator_to_array($headers)))
        ->toBe(['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']);

    $page->call('moveMonth', 1)->assertSee('فروردین ۱۴۰۴')->assertSee('بازدید آغاز فروردین')
        ->assertSee('۰۰:۰۰')->assertDontSee('بازدید آخر اسفند')
        ->call('goToCurrentMonth')->assertSee('بازدید آخر اسفند');

    $this->travelTo(CarbonImmutable::parse('2025-03-20 20:31:00', 'UTC'));
    Livewire::test(MaintenanceCalendar::class)->call('setViewMode', 'month')
        ->assertSee('فروردین ۱۴۰۴')->assertSee('بازدید آغاز فروردین');
});
