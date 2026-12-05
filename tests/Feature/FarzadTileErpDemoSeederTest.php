<?php

use App\Filament\Automation\Resources\Letters\AutomationLetterResource;
use App\Filament\HumanResources\Resources\Leave\LeaveRequestResource;
use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Models\AttendanceEvent;
use App\Models\Employee;
use App\Models\EquipmentMeter;
use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\PartRequest;
use App\Models\PermitToWork;
use App\Models\PmSchedule;
use App\Models\Section;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrderCloseout;
use App\Services\Cmms\WorkOrderCloseoutService;
use Database\Seeders\FarzadTileErpDemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the Persian ceramic demo is isolated, readable in panels and safe to rerun', function () {
    $password = bin2hex(random_bytes(24));
    config(['farzad_demo.password' => $password]);
    $real = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $existing = $real->equipment()->create(['name' => 'تجهیز اصلی دست‌نخورده']);

    $this->artisan('db:seed', ['--class' => FarzadTileErpDemoSeeder::class])->assertSuccessful();
    $demo = Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->sole();
    $operator = User::where('username', 'farzad-demo-operator')->sole();
    $manager = User::where('username', 'farzad-demo-manager')->sole();
    $supervisor = User::where('username', 'farzad-demo-supervisor')->sole();

    expect($demo->equipment()->count())->toBe(8)
        ->and($demo->equipment()->where('name', 'کوره رولری پخت سریع')->exists())->toBeTrue()
        ->and(PmSchedule::where('factory_id', $demo->id)->count())->toBe(9)
        ->and(EquipmentMeter::where('factory_id', $demo->id)->sole()->current_value)->toBe(980)
        ->and($demo->workRequests()->count())->toBe(5)
        ->and(Employee::where('factory_id', $demo->id)->count())->toBe(7)
        ->and(AttendanceEvent::where('factory_id', $demo->id)->count())->toBe(6)
        ->and(LeaveRequest::where('factory_id', $demo->id)->orderBy('id')->pluck('status')->all())->toBe(['pending', 'approved', 'rejected'])
        ->and($demo->automationLetters()->count())->toBe(4)
        ->and(PermitToWork::where('permit_number', 'DEMO-PTW-KILN-01')->exists())->toBeTrue()
        ->and(Hash::check($password, $operator->password))->toBeTrue()
        ->and($operator->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($operator->canAccessPanel(Filament::getPanel('automation')))->toBeFalse()
        ->and($operator->canAccessPanel(Filament::getPanel('hr')))->toBeTrue();

    $press = SparePart::where('factory_id', $demo->id)->where('code', 'DEMO-SP-PRESS')->sole();
    expect((int) $press->quantity)->toBe(6)->and($press->availableQuantity())->toBe(4);
    expect(PartRequest::where('spare_part_id', $press->id)->sole()->status)->toBe('approved');

    $this->actingAs($manager)->get(EquipmentResource::getUrl('index', panel: 'maintenance', tenant: $demo))
        ->assertOk()->assertSee('پرس هیدرولیک کاشی کف')->assertDontSee($existing->name);
    session()->flush();
    $this->actingAs($supervisor)->get(AutomationLetterResource::getUrl('index', panel: 'automation', tenant: $demo))
        ->assertOk()->assertSee('هماهنگی توقف برنامه‌ای کوره رولری');

    session()->flush();
    $this->actingAs($operator)->get(LeaveRequestResource::getUrl('index', panel: 'hr', tenant: $demo))
        ->assertOk()->assertDontSee('آرمان نیک‌روش');

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($demo);
    $this->actingAs($manager);
    $order = $demo->workRequests()->where('work_priority', 'critical')->sole()->workOrder;
    $service = app(WorkOrderCloseoutService::class);
    $service->decide($order, $manager, $order->latestCloseout->id, WorkOrderCloseout::MANAGER, 'approved', null);
    expect($order->refresh()->status)->toBe('completed')
        ->and($order->work_description)->toContain('بازرسی رولر خروجی');

    $units = Section::query()->where('factory_id', $demo->id);
    expect((clone $units)->whereBetween('code', ['11', '17'])->count())->toBe(7);
    (clone $units)->where('code', '11')->sole()->update(['name' => 'نام سفارشی واحد']);
    (clone $units)->where('code', '17')->sole()->delete();

    $this->artisan('db:seed', ['--class' => FarzadTileErpDemoSeeder::class])->assertSuccessful();
    expect((clone $units)->where('code', '11')->sole()->name)->toBe('نام سفارشی واحد')
        ->and((clone $units)->where('code', '17')->sole()->name)->toBe('تأسیسات و هوای فشرده')
        ->and(Section::where('factory_id', $real->id)->whereBetween('code', ['11', '17'])->exists())->toBeFalse()
        ->and($demo->equipment()->count())->toBe(8)
        ->and($order->refresh()->status)->toBe('completed')
        ->and($press->movements()->count())->toBe(1)
        ->and(DB::table('equipment')->where('factory_id', $real->id)->sole()->id)->toBe($existing->id);
});

test('the demo refuses a production environment even with a configured password', function () {
    app()->instance('env', 'production');
    config(['farzad_demo.password' => bin2hex(random_bytes(24))]);
    try {
        expect(fn () => app(FarzadTileErpDemoSeeder::class)->run())->toThrow(RuntimeException::class, 'محیط local یا testing');
        expect(Factory::where('slug', FarzadTileErpDemoSeeder::SLUG)->exists())->toBeFalse();
    } finally {
        app()->instance('env', 'testing');
    }
});
