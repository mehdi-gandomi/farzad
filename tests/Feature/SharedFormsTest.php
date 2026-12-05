<?php

use App\Filament\Automation\Pages\SharedFormDesigner;
use App\Filament\Automation\Pages\SharedForms as AutomationSharedForms;
use App\Filament\HumanResources\Pages\SharedForms as HrSharedForms;
use App\Filament\Maintenance\Pages\SharedForms as MaintenanceSharedForms;
use App\Models\Factory;
use App\Models\SharedForm;
use App\Models\SharedFormSubmission;
use App\Models\User;
use App\Services\SharedForms\SharedFormWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function sharedFormsActor(Factory $factory, string $panel, string $role): User
{
    $user = User::factory()->create();
    $user->factoryPanelAccesses()->create([
        'factory_id' => $factory->id,
        'panel_id' => $panel,
        'role_id' => Role::findOrCreate($role, 'web')->id,
    ]);

    return $user;
}

function sharedFormsUse(TestCase $test, Factory $factory, string $panel, User $user): void
{
    session()->flush();
    $test->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel($panel));
    Filament::setTenant($factory);
}

function sharedFormsDraft(string $panel, int $roleId): array
{
    return [
        'title' => 'کنترل رولر خروجی کوره',
        'instructions' => 'بازرسی خط تولید کاشی پس از توقف برنامه‌ای',
        'panel' => $panel,
        'roles' => [(string) $roleId],
        'fields' => [
            ['label' => 'توضیح بازرس', 'type' => 'text', 'required' => true, 'options' => null],
            ['label' => 'وضعیت رولر', 'type' => 'choice', 'required' => true, 'options' => "سالم\nنیازمند بازدید"],
            ['label' => 'اقدام فوری؟', 'type' => 'yes_no', 'required' => false, 'options' => null],
        ],
    ];
}

test('the Automation designer publishes a scoped form accessible in Maintenance without Automation access', function () {
    config(['app.locale' => 'fa']);
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $designer = sharedFormsActor($factory, 'automation', 'automation_manager');
    $clerk = sharedFormsActor($factory, 'automation', 'automation_clerk');
    $technician = sharedFormsActor($factory, 'maintenance', 'reporter');
    $other = sharedFormsActor($factory, 'maintenance', 'maintenance_planner');
    $outsideFactory = Factory::factory()->create();
    $outsider = sharedFormsActor($outsideFactory, 'maintenance', 'reporter');
    $role = Role::findByName('reporter', 'web');

    sharedFormsUse($this, $factory, 'automation', $clerk);
    $this->get(SharedFormDesigner::getUrl(panel: 'automation', tenant: $factory))->assertForbidden();

    sharedFormsUse($this, $factory, 'automation', $designer);
    $this->get(SharedFormDesigner::getUrl(panel: 'automation', tenant: $factory))->assertOk()->assertSee('فرم‌ساز سازمانی');

    $draft = sharedFormsDraft('maintenance', $role->id);
    Livewire::test(SharedFormDesigner::class)
        ->set('draft', $draft)
        ->call('saveDraft')->assertHasNoErrors();
    $form = SharedForm::sole();
    expect($form->latestVersion)->toBeNull();

    sharedFormsUse($this, $factory, 'maintenance', $technician);
    $this->get(MaintenanceSharedForms::getUrl(panel: 'maintenance', tenant: $factory))
        ->assertOk()->assertDontSee($draft['title']);

    sharedFormsUse($this, $factory, 'automation', $designer);
    Livewire::test(SharedFormDesigner::class)->call('editDraft', $form->id)->call('publishDraft')->assertHasNoErrors();
    expect($form->refresh()->latestVersion->number)->toBe(1);

    sharedFormsUse($this, $factory, 'automation', $designer);
    $this->get(AutomationSharedForms::getUrl(panel: 'automation', tenant: $factory))
        ->assertOk()->assertDontSee($draft['title']);

    sharedFormsUse($this, $factory, 'maintenance', $other);
    Livewire::test(MaintenanceSharedForms::class)->assertDontSee($draft['title'])->call('openForm', $form->id)->assertNotFound();
    sharedFormsUse($this, $outsideFactory, 'maintenance', $outsider);
    Livewire::test(MaintenanceSharedForms::class)->assertDontSee($draft['title'])->call('openForm', $form->id)->assertNotFound();

    sharedFormsUse($this, $factory, 'maintenance', $technician);
    expect($technician->canAccessPanel(Filament::getPanel('automation')))->toBeFalse();
    $this->get(MaintenanceSharedForms::getUrl(panel: 'maintenance', tenant: $factory))->assertOk()->assertSee($draft['title']);
    Livewire::test(MaintenanceSharedForms::class)
        ->call('openForm', $form->id)->assertSee('وضعیت رولر')
        ->call('submitForm')->assertHasErrors(['answers.field_0', 'answers.field_1'])
        ->set('answers.field_0', 'رولر خروجی سالم است')
        ->set('answers.field_1', 'شناسه جعلی')
        ->call('submitForm')->assertHasErrors(['answers.field_1'])
        ->set('answers.field_1', 'سالم')
        ->call('submitForm')->assertHasNoErrors()->assertSee('رولر خروجی سالم است');

    $submission = SharedFormSubmission::sole();
    expect($submission->submitted_by)->toBe($technician->id)
        ->and($submission->answers)->toBe(['field_0' => 'رولر خروجی سالم است', 'field_1' => 'سالم', 'field_2' => null]);

    $peer = sharedFormsActor($factory, 'maintenance', 'reporter');
    sharedFormsUse($this, $factory, 'maintenance', $peer);
    Livewire::test(MaintenanceSharedForms::class)->assertSee($draft['title'])->assertDontSee('رولر خروجی سالم است');
});

test('published schema is immutable and stale snapshots cannot submit to a new version', function () {
    $factory = Factory::factory()->create();
    $designer = sharedFormsActor($factory, 'automation', 'automation_manager');
    $technician = sharedFormsActor($factory, 'maintenance', 'reporter');
    $role = Role::findByName('reporter', 'web');
    $workflow = app(SharedFormWorkflow::class);
    $draft = sharedFormsDraft('maintenance', $role->id);

    sharedFormsUse($this, $factory, 'automation', $designer);
    $form = $workflow->saveDraft(null, 0, $draft);
    $form = $workflow->publish($form->id, $form->draft_revision, $draft);
    $first = $form->latestVersion;
    expect(fn () => $first->update(['number' => 100]))->toThrow(LogicException::class);

    sharedFormsUse($this, $factory, 'maintenance', $technician);
    $answers = ['field_0' => 'تیغه خروجی بررسی شد', 'field_1' => 'سالم'];
    $token = (string) Str::uuid();
    $submission = $workflow->submit($form->id, $first->id, $token, $answers);
    expect($workflow->submit($form->id, $first->id, $token, $answers)->id)->toBe($submission->id);
    expect(fn () => $submission->delete())->toThrow(LogicException::class);

    sharedFormsUse($this, $factory, 'automation', $designer);
    $draft['fields'][0]['label'] = 'نظر سرپرست خط';
    $changed = $workflow->saveDraft($form->id, $form->draft_revision, $draft);
    expect(fn () => $workflow->saveDraft($form->id, $form->draft_revision, $draft))->toThrow(ValidationException::class);
    $changed = $workflow->publish($changed->id, $changed->draft_revision, $draft);
    expect($changed->latestVersion->number)->toBe(2);

    sharedFormsUse($this, $factory, 'maintenance', $technician);
    expect(fn () => $workflow->submit($form->id, $first->id, (string) Str::uuid(), $answers))->toThrow(ValidationException::class);
    expect($submission->fresh()->version->definition['fields'][0]['label'])->toBe('توضیح بازرس');

    sharedFormsUse($this, $factory, 'automation', $designer);
    $workflow->archive($changed->id, $changed->draft_revision);
    sharedFormsUse($this, $factory, 'maintenance', $technician);
    expect($workflow->available()->count())->toBe(0)->and($workflow->ownSubmissions()->count())->toBe(1);
});

test('ordinary HR employees may use the form page but need an active profile and exact audience', function () {
    $factory = Factory::factory()->create();
    $employee = sharedFormsActor($factory, 'hr', 'hr_employee');
    $employeeProfile = $employee->employeeProfiles()->create([
        'factory_id' => $factory->id, 'name' => 'کارمند آزمایشی', 'personnel_number' => 'TEST-HR', 'is_active' => true,
    ]);
    $designer = sharedFormsActor($factory, 'automation', 'automation_manager');
    $role = Role::findByName('hr_employee', 'web');
    $workflow = app(SharedFormWorkflow::class);
    $draft = sharedFormsDraft('hr', $role->id);

    sharedFormsUse($this, $factory, 'automation', $designer);
    expect(fn () => $workflow->saveDraft(null, 0, sharedFormsDraft('maintenance', $role->id)))->toThrow(ValidationException::class);
    $form = $workflow->saveDraft(null, 0, $draft);
    $workflow->publish($form->id, $form->draft_revision, $draft);
    sharedFormsUse($this, $factory, 'hr', $employee);
    $this->get(HrSharedForms::getUrl(panel: 'hr', tenant: $factory))->assertOk()->assertSee($draft['title']);

    $employeeProfile->update(['is_active' => false]);
    $this->get(HrSharedForms::getUrl(panel: 'hr', tenant: $factory))->assertForbidden();
});

test('shared form answers use the Persian picker and store a validated Gregorian date only', function () {
    app()->setLocale('fa');
    $factory = Factory::factory()->create();
    $designer = sharedFormsActor($factory, 'automation', 'automation_manager');
    $reporter = sharedFormsActor($factory, 'maintenance', 'reporter');
    $role = Role::findByName('reporter', 'web');
    $draft = sharedFormsDraft('maintenance', $role->id);
    $draft['fields'] = [
        ['label' => 'تاریخ بازرسی', 'type' => 'date', 'required' => true, 'options' => null],
        ['label' => 'یادداشت', 'type' => 'text', 'required' => true, 'options' => null],
    ];

    sharedFormsUse($this, $factory, 'automation', $designer);
    $workflow = app(SharedFormWorkflow::class);
    $form = $workflow->saveDraft(null, 0, $draft);
    $form = $workflow->publish($form->id, $form->draft_revision, $draft);

    sharedFormsUse($this, $factory, 'maintenance', $reporter);
    Livewire::test(MaintenanceSharedForms::class)
        ->call('openForm', $form->id)
        ->assertSee('تاریخ بازرسی')
        ->assertSee('filamentJalaliFormComponent')
        ->set('answers.field_1', 'بازرسی انجام شد')
        ->call('submitForm')->assertHasErrors(['answers.field_0'])
        ->set('answers.field_0', '2025-03-21 00:00:00')
        ->call('submitForm')->assertHasNoErrors();

    expect(SharedFormSubmission::sole()->answers)->toBe([
        'field_0' => '2025-03-21',
        'field_1' => 'بازرسی انجام شد',
    ]);
});
