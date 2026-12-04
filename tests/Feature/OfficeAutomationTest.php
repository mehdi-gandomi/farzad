<?php

use App\Filament\Automation\Resources\Letters\AutomationLetterResource;
use App\Filament\Automation\Resources\Letters\Pages\ManageAutomationLetters;
use App\Models\AutomationLetter;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use App\Services\Automation\AutomationAccess;
use App\Services\Automation\LetterWorkflow;
use App\Services\WorkspacePeople;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function automationActor(Factory $factory, string $roleName = 'automation_clerk'): User
{
    $user = User::factory()->create();
    $role = Role::findOrCreate($roleName, 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'automation', 'role_id' => $role->id]);

    return $user;
}

function automationDraftFields(array $overrides = []): array
{
    return [...[
        'subject' => 'گزارش شیفت',
        'body' => 'نتیجهٔ پیگیری کار',
        'direction' => 'internal',
        'priority' => 'normal',
        'confidentiality' => 'internal',
    ], ...$overrides];
}

test('office correspondence moves from a draft to inbox, referral and archive with an audit trail', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $sender = automationActor($factory);
    $first = automationActor($factory);
    $second = automationActor($factory);
    $this->actingAs($sender);
    Filament::setCurrentPanel(Filament::getPanel('automation'));
    Filament::setTenant($factory);

    $url = AutomationLetterResource::getUrl('index', panel: 'automation', tenant: $factory);
    $this->get($url)->assertOk()->assertSee('کارتابل ورودی');

    Storage::fake('automation-private');
    $file = UploadedFile::fake()->create('attachment.pdf', 12, 'application/pdf');
    Livewire::test(ManageAutomationLetters::class)
        ->callAction('create', automationDraftFields(['attachment_paths' => [$file]]))->assertHasNoActionErrors();
    $letter = AutomationLetter::sole();
    Storage::disk('automation-private')->assertExists($letter->attachment_paths);
    expect($letter->status)->toBe(AutomationLetter::DRAFT)->and($letter->registryNumber())->toBeNull();

    Livewire::test(ManageAutomationLetters::class)->set('activeTab', 'drafts')
        ->callTableAction('register', $letter, data: ['recipient_id' => $first->id, 'note' => 'اقدام شود'])
        ->assertHasNoTableActionErrors();
    expect($letter->refresh()->registryNumber())->toBe('AUT-000001')
        ->and($letter->assignee_id)->toBe($first->id);
    Livewire::test(ManageAutomationLetters::class)->set('activeTab', 'sent')
        ->assertTableActionHidden('register', $letter)->assertTableActionHidden('edit', $letter);

    $this->actingAs($first);
    Livewire::test(ManageAutomationLetters::class)->assertCanSeeTableRecords([$letter])
        ->callTableAction('markRead', $letter)->assertHasNoTableActionErrors();
    expect($letter->refresh()->read_at)->not->toBeNull();
    Livewire::test(ManageAutomationLetters::class)->callTableAction('forward', $letter, data: ['recipient_id' => $second->id])
        ->assertHasNoTableActionErrors();
    expect($letter->refresh()->assignee_id)->toBe($second->id)->and($letter->read_at)->toBeNull();
    Livewire::test(ManageAutomationLetters::class)->assertCanNotSeeTableRecords([$letter]);

    $this->actingAs($second);
    Livewire::test(ManageAutomationLetters::class)->callTableAction('archive', $letter, data: ['note' => 'انجام شد'])
        ->assertHasNoTableActionErrors();
    expect($letter->refresh()->status)->toBe(AutomationLetter::ARCHIVED)
        ->and($letter->events()->orderBy('id')->pluck('type')->all())->toBe(['draft_created', 'registered', 'read', 'forwarded', 'archived']);
});

test('factory boundaries hold for recipients, letter queries and confidential attachment downloads', function () {
    Storage::fake('automation-private');
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $outsideFactory = Factory::whereKeyNot($factory->id)->firstOrFail();
    $sender = automationActor($factory);
    $recipient = automationActor($factory);
    $manager = automationActor($factory, 'automation_manager');
    $outsider = automationActor($outsideFactory);
    $this->actingAs($sender);
    Filament::setCurrentPanel(Filament::getPanel('automation'));
    Filament::setTenant($factory);

    $workflow = app(LetterWorkflow::class);
    $path = LetterWorkflow::uploadDirectory($factory, $sender).'/internal.pdf';
    Storage::disk('automation-private')->put($path, '%PDF-test');
    $letter = $workflow->createDraft(automationDraftFields(['confidentiality' => 'confidential', 'attachment_paths' => [$path]]));
    expect(fn () => $workflow->register($letter, $outsider->id, null))->toThrow(ValidationException::class);
    expect($letter->refresh()->registry_serial)->toBeNull();

    $workflow->register($letter, $recipient->id, null);
    expect(fn () => $workflow->register($letter, $recipient->id, null))->toThrow(HttpException::class);
    expect($letter->refresh()->registryNumber())->toBe('AUT-000001');
    $attachment = route('filament.automation.letters.attachment', ['tenant' => $factory->slug, 'letter' => $letter, 'attachment' => 0]);

    $this->actingAs($manager);
    Livewire::test(ManageAutomationLetters::class)->set('activeTab', 'all')->assertCanNotSeeTableRecords([$letter]);
    $this->get($attachment)->assertNotFound();

    $this->actingAs($outsider);
    $this->get($attachment)->assertForbidden();

    $this->actingAs($recipient);
    $this->get($attachment)->assertDownload('internal.pdf');
    $this->get(AutomationLetterResource::getUrl('view', ['record' => $letter], panel: 'automation', tenant: $factory))
        ->assertOk()->assertSee('گردش و سابقهٔ نامه')->assertSee('دریافت فایل');
});

test('the shared directory uses only the active factory employment and does not grant panel access', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $other = Factory::whereKeyNot($factory->id)->firstOrFail();
    $user = automationActor($factory);
    $section = Section::create(['factory_id' => $factory->id, 'name' => 'تولید', 'manager_id' => $user->id]);
    Employee::create(['factory_id' => $factory->id, 'section_id' => $section->id, 'user_id' => $user->id,
        'personnel_number' => '5050', 'name' => 'علی نمونه', 'job_title' => 'سرپرست', 'is_active' => true]);
    Employee::create(['factory_id' => $other->id, 'user_id' => $user->id,
        'personnel_number' => '6060', 'name' => 'حساب دوم', 'job_title' => 'عنوان خصوصی', 'is_active' => true]);

    $this->actingAs($user);
    $options = WorkspacePeople::options(AutomationAccess::eligibleUsers($factory), $factory);
    expect($options[$user->id])->toContain('علی نمونه', 'سرپرست', 'تولید', 'مسئول:')
        ->not->toContain('عنوان خصوصی', '5050');
    expect($user->canAccessPanel(Filament::getPanel('maintenance')))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanel('hr')))->toBeFalse();
    $this->get(route('panel-switch'))->assertOk()->assertSee('اتوماسیون اداری');
});

test('maintenance approval scope follows the factory employment section instead of a stale user section', function () {
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $legacy = Section::create(['factory_id' => $factory->id, 'name' => 'واحد قدیمی']);
    $current = Section::create(['factory_id' => $factory->id, 'name' => 'واحد فعلی']);
    $user = User::factory()->create(['section_id' => $legacy->id]);
    $role = Role::findOrCreate('section_manager', 'web');
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    $legacy->update(['manager_id' => $user->id]);
    $current->update(['manager_id' => $user->id]);
    $profile = Employee::create(['factory_id' => $factory->id, 'section_id' => $current->id, 'user_id' => $user->id,
        'personnel_number' => '4030', 'name' => 'سرپرست', 'is_active' => true]);

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    expect($user->managesMaintenanceSection($legacy->id))->toBeFalse()
        ->and($user->managesMaintenanceSection($current->id))->toBeTrue();
    $profile->update(['is_active' => false]);
    expect($user->managesMaintenanceSection($current->id))->toBeFalse()
        ->and($user->managesMaintenanceSection($legacy->id))->toBeFalse();
});
