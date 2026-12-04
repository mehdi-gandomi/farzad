<?php

use App\Filament\HumanResources\Resources\Employees\EmployeeResource;
use App\Filament\HumanResources\Resources\Employees\Pages\ManageEmployees;
use App\Filament\HumanResources\Resources\Leave\LeaveRequestResource;
use App\Filament\HumanResources\Resources\Leave\Pages\ListLeaveRequests;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\HumanResources\LeaveWorkflow;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\ImpersonateManager;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function leaveUser(Factory $factory, bool $isReviewer = false, bool $hasProfile = true): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate($isReviewer ? 'hr_manager' : 'hr_employee', 'web');
    if ($isReviewer) {
        $role->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'));
    }
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'hr', 'role_id' => $role->id]);
    if ($hasProfile) {
        Employee::create(['factory_id' => $factory->id, 'user_id' => $user->id, 'name' => $user->name, 'personnel_number' => 'L-'.$user->id]);
    }

    return $user;
}

function leaveSnapshot(string $html, string $path, string $component = ListLeaveRequests::class): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
    foreach ($matches[1] as $encoded) {
        $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5);
        $memo = json_decode($snapshot, true)['memo'] ?? [];
        if (($memo['path'] ?? null) === ltrim($path, '/') && ($memo['name'] ?? null) === $component) {
            return $snapshot;
        }
    }

    throw new RuntimeException('Livewire leave snapshot missing.');
}

test('an active linked employee only reaches their leave page and the route guard persists for actual Livewire requests', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $other = Factory::factory()->create();
    $user = leaveUser($factory);
    $unlinked = leaveUser($factory, hasProfile: false);
    $url = LeaveRequestResource::getUrl('index', panel: 'hr', tenant: $factory);
    $this->actingAs($user);
    $this->get(route('filament.hr.pages.dashboard', ['tenant' => $factory->slug]))->assertRedirect($url);
    $this->get(EmployeeResource::getUrl('index', panel: 'hr', tenant: $factory))->assertForbidden();
    $this->get(LeaveRequestResource::getUrl('index', panel: 'hr', tenant: $other))->assertForbidden();
    $page = $this->get($url)->assertOk()->assertSee(__('leave.requests'));

    $snapshot = leaveSnapshot($page->getContent(), parse_url($url, PHP_URL_PATH));
    $request = ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['path' => '', 'method' => 'mountAction', 'params' => ['create']]]]]];
    $this->postJson(app('livewire')->getUpdateUri(), $request, ['X-Livewire' => true])->assertOk();
    $this->actingAs($unlinked);
    $this->get($url)->assertForbidden();
    $this->postJson(app('livewire')->getUpdateUri(), $request, ['X-Livewire' => true])->assertForbidden();

    $employeeUrl = EmployeeResource::getUrl('index', panel: 'hr', tenant: $factory);
    $this->actingAs(leaveUser($factory, isReviewer: true, hasProfile: false));
    $managerPage = $this->get($employeeUrl)->assertOk();
    $managerSnapshot = leaveSnapshot($managerPage->getContent(), parse_url($employeeUrl, PHP_URL_PATH), ManageEmployees::class);
    $this->actingAs($user);
    $this->postJson(app('livewire')->getUpdateUri(), ['components' => [[
        'snapshot' => $managerSnapshot, 'updates' => [], 'calls' => [],
    ]]], ['X-Livewire' => true])->assertForbidden();
});

test('employee self-service binds the real personnel record and rejects overlapping dates', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $user = leaveUser($factory);
    $other = leaveUser($factory);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($factory);

    $data = ['kind' => 'annual', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-12', 'reason' => 'Scheduled'];
    Livewire::test(ListLeaveRequests::class)->callAction('create', data: $data)->assertHasNoActionErrors();
    $record = LeaveRequest::sole();
    expect($record->requested_by)->toBe($user->id)
        ->and($record->factory_id)->toBe($factory->id)
        ->and($record->employee->user_id)->toBe($user->id);
    Livewire::test(ListLeaveRequests::class)->callAction('create', data: $data)->assertHasActionErrors(['starts_on']);

    $this->actingAs($other);
    Livewire::test(ListLeaveRequests::class)->assertCanNotSeeTableRecords([$record]);
    expect(fn () => app(LeaveWorkflow::class)->withdraw($record))->toThrow(HttpException::class);

    $this->actingAs($user);
    Livewire::test(ListLeaveRequests::class)->callTableAction('withdraw', $record)->assertHasNoTableActionErrors();
    expect($record->refresh()->status)->toBe('withdrawn');
    app(LeaveWorkflow::class)->submit($data);
    expect(LeaveRequest::count())->toBe(2);
});

test('review is factory scoped, authenticated, non-self and cannot rewrite decisions', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->firstOrFail();
    $outsideFactory = Factory::factory()->create();
    $requester = leaveUser($factory, isReviewer: true);
    $reviewer = leaveUser($factory, isReviewer: true, hasProfile: false);
    $outsider = leaveUser($outsideFactory, isReviewer: true, hasProfile: false);
    $this->actingAs($requester);
    Filament::setCurrentPanel(Filament::getPanel('hr'));
    Filament::setTenant($factory);
    $flow = app(LeaveWorkflow::class);
    $request = $flow->submit(['kind' => 'sick', 'starts_on' => '2026-12-13', 'ends_on' => '2026-12-13']);

    expect(fn () => $flow->decide($request, 'approved', null))->toThrow(HttpException::class);
    $this->actingAs($outsider);
    Filament::setTenant($outsideFactory);
    expect(fn () => $flow->decide($request, 'approved', null))->toThrow(ModelNotFoundException::class);
    $this->actingAs($reviewer);
    Filament::setTenant($factory);
    $this->withSession([ImpersonateManager::SESSION_KEY => $requester->id]);
    expect(fn () => $flow->decide($request, 'approved', null))->toThrow(HttpException::class);
    session()->forget(ImpersonateManager::SESSION_KEY);
    expect(fn () => $flow->decide($request, 'rejected', '  '))->toThrow(ValidationException::class);
    Livewire::test(ListLeaveRequests::class)->callTableAction('decide', $request, data: [
        'status' => 'rejected', 'decision_reason' => 'Documentation missing',
    ])->assertHasNoTableActionErrors();
    expect($request->refresh()->status)->toBe('rejected')
        ->and($request->decided_by)->toBe($reviewer->id)
        ->and($request->decider_name)->toBe($reviewer->name)
        ->and($request->decision_reason)->toBe('Documentation missing')
        ->and($request->decided_at)->not->toBeNull()
        ->and($requester->notifications()->count())->toBe(1);
    expect(fn () => $flow->decide($request, 'approved', null))->toThrow(HttpException::class);
});
