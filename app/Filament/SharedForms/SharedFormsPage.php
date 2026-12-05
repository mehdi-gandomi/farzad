<?php

namespace App\Filament\SharedForms;

use App\Models\SharedFormVersion;
use App\Services\SharedForms\SharedFormAccess;
use App\Services\SharedForms\SharedFormWorkflow;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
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
        $this->cacheSchema('responseDates', null);
    }

    public function closeForm(): void
    {
        $this->resetErrorBag();
        $this->reset('selectedId', 'versionId', 'responseToken', 'answers');
        $this->cacheSchema('responseDates', null);
    }

    public function submitForm(): void
    {
        abort_if($this->selectedId === null || $this->versionId === null || $this->responseToken === null, 404);
        $answers = array_replace($this->answers, $this->getSchema('responseDates')->getState());
        app(SharedFormWorkflow::class)->submit($this->selectedId, $this->versionId, $this->responseToken, $answers);
        $this->closeForm();
        $this->resetPage('responsesPage');
        Notification::make()->title(__('shared_forms.submitted'))->success()->send();
    }

    public function responseDates(Schema $schema): Schema
    {
        $pickers = [];

        foreach ($this->respondingVersion()?->definition['fields'] ?? [] as $index => $field) {
            if ($field['type'] === 'date') {
                $pickers[] = DatePicker::make('field_'.$index)
                    ->label($field['label'])
                    ->required($field['required']);
            }
        }

        return $schema->statePath('answers')->components($pickers);
    }

    protected function respondingVersion(): ?SharedFormVersion
    {
        $selected = $this->selectedId === null
            ? null
            : app(SharedFormWorkflow::class)->available()->find($this->selectedId);

        return $selected?->latestVersion?->id === $this->versionId ? $selected?->latestVersion : null;
    }

    protected function getViewData(): array
    {
        $workflow = app(SharedFormWorkflow::class);

        return [
            'forms' => $workflow->available()->latest('id')->paginate(15, pageName: 'availablePage'),
            'selectedVersion' => $this->respondingVersion(),
            'responses' => $workflow->ownSubmissions()->latest('id')->paginate(10, pageName: 'responsesPage'),
        ];
    }
}
