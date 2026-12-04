<?php

namespace App\Filament\SharedForms;

use App\Services\SharedForms\SharedFormAccess;
use App\Services\SharedForms\SharedFormWorkflow;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

abstract class SharedFormsPage extends Page
{
    use WithPagination;

    protected static ?string $slug = 'shared-forms';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'filament.shared-forms.inbox';

    #[Locked]
    public ?int $selectedId = null;

    #[Locked]
    public ?int $versionId = null;

    #[Locked]
    public ?string $responseToken = null;

    public array $answers = [];

    public static function getNavigationLabel(): string
    {
        return __('shared_forms.inbox');
    }

    public function getTitle(): string
    {
        return __('shared_forms.inbox');
    }

    public static function canAccess(): bool
    {
        return SharedFormAccess::workspace() !== null;
    }

    public function openForm(int $id): void
    {
        $form = app(SharedFormWorkflow::class)->available()->findOrFail($id);
        $this->resetErrorBag();
        $this->selectedId = $form->id;
        $this->versionId = $form->latestVersion->id;
        $this->responseToken = (string) Str::uuid();
        $this->answers = [];
    }

    public function closeForm(): void
    {
        $this->resetErrorBag();
        $this->reset('selectedId', 'versionId', 'responseToken', 'answers');
    }

    public function submitForm(): void
    {
        abort_if($this->selectedId === null || $this->versionId === null || $this->responseToken === null, 404);
        app(SharedFormWorkflow::class)->submit($this->selectedId, $this->versionId, $this->responseToken, $this->answers);
        $this->closeForm();
        $this->resetPage('responsesPage');
        Notification::make()->title(__('shared_forms.submitted'))->success()->send();
    }

    protected function getViewData(): array
    {
        $workflow = app(SharedFormWorkflow::class);
        $selected = $this->selectedId === null ? null : $workflow->available()->find($this->selectedId);

        return [
            'forms' => $workflow->available()->latest('id')->paginate(15, pageName: 'availablePage'),
            'selectedVersion' => $selected?->latestVersion?->id === $this->versionId ? $selected?->latestVersion : null,
            'responses' => $workflow->ownSubmissions()->latest('id')->paginate(10, pageName: 'responsesPage'),
        ];
    }
}
