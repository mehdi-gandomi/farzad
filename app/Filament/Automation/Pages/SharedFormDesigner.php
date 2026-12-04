<?php

namespace App\Filament\Automation\Pages;

use App\Models\SharedForm;
use App\Services\SharedForms\FormDefinition;
use App\Services\SharedForms\SharedFormAccess;
use App\Services\SharedForms\SharedFormWorkflow;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class SharedFormDesigner extends Page
{
    use WithPagination;

    protected static ?string $slug = 'shared-form-designer';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected string $view = 'filament.shared-forms.designer';

    #[Locked]
    public ?int $formId = null;

    #[Locked]
    public int $revision = 0;

    #[Locked]
    public int $layoutVersion = 0;

    public array $draft = [];

    public static function getNavigationLabel(): string
    {
        return __('shared_forms.designer');
    }

    public function getTitle(): string
    {
        return __('shared_forms.designer');
    }

    public static function canAccess(): bool
    {
        return SharedFormAccess::canDesign();
    }

    public function mount(): void
    {
        $this->newDraft();
    }

    public function newDraft(): void
    {
        $this->resetErrorBag();
        $this->reset('formId', 'revision');
        $this->draft = ['title' => '', 'instructions' => '', 'panel' => 'maintenance', 'roles' => [], 'fields' => [self::emptyField()]];
        $this->layoutVersion++;
    }

    public function editDraft(int $id): void
    {
        $form = app(SharedFormWorkflow::class)->design($id);
        abort_if($form->archived_at !== null, 409);
        $this->resetErrorBag();
        $this->loadDraft($form);
    }

    public function updatedDraftPanel(): void
    {
        $this->draft['roles'] = [];
    }

    public function addField(): void
    {
        if (count($this->draft['fields'] ?? []) < 30) {
            $this->draft['fields'][] = self::emptyField();
        }
    }

    public function removeField(int $index): void
    {
        if ($index >= 0 && count($this->draft['fields'] ?? []) > 1 && array_key_exists($index, $this->draft['fields'])) {
            array_splice($this->draft['fields'], $index, 1);
            $this->layoutVersion++;
            $this->resetErrorBag();
        }
    }

    public function moveField(int $index, string $direction): void
    {
        $step = match ($direction) {
            'up' => -1,
            'down' => 1,
            default => 0,
        };
        $to = $index + $step;
        if ($step !== 0 && isset($this->draft['fields'][$index], $this->draft['fields'][$to])) {
            [$this->draft['fields'][$index], $this->draft['fields'][$to]] = [$this->draft['fields'][$to], $this->draft['fields'][$index]];
            $this->layoutVersion++;
            $this->resetErrorBag();
        }
    }

    public function saveDraft(): void
    {
        $form = app(SharedFormWorkflow::class)->saveDraft($this->formId, $this->revision, $this->draft);
        $this->loadDraft($form);
        Notification::make()->title(__('shared_forms.draft_saved'))->success()->send();
    }

    public function publishDraft(): void
    {
        abort_if($this->formId === null, 404);
        $form = app(SharedFormWorkflow::class)->publish($this->formId, $this->revision, $this->draft);
        $this->loadDraft($form);
        Notification::make()->title(__('shared_forms.published'))->success()->send();
    }

    public function archiveDraft(): void
    {
        abort_if($this->formId === null, 404);
        app(SharedFormWorkflow::class)->archive($this->formId, $this->revision);
        $this->newDraft();
        Notification::make()->title(__('shared_forms.archived'))->success()->send();
    }

    protected function getViewData(): array
    {
        [$factory] = SharedFormAccess::workspace() ?? abort(403);
        $panel = is_string($this->draft['panel'] ?? null) ? $this->draft['panel'] : '';

        return [
            'designs' => app(SharedFormWorkflow::class)->designs()->with('latestVersion')->latest('id')->paginate(20, pageName: 'designPage'),
            'panels' => array_keys(SharedFormAccess::PANELS),
            'roles' => SharedFormAccess::roleOptions($factory, $panel),
            'types' => FormDefinition::FIELD_TYPES,
        ];
    }

    private function loadDraft(SharedForm $form): void
    {
        $this->formId = $form->id;
        $this->revision = $form->draft_revision;
        $this->draft = $form->draft;
        $this->draft['roles'] = array_map(strval(...), $this->draft['roles']);
        $this->layoutVersion++;
        $this->resetErrorBag();
    }

    private static function emptyField(): array
    {
        return ['label' => '', 'type' => 'text', 'required' => false, 'options' => null];
    }
}
