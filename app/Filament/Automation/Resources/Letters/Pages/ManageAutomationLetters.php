<?php

namespace App\Filament\Automation\Resources\Letters\Pages;

use App\Filament\Automation\Resources\Letters\AutomationLetterResource;
use App\Models\AutomationLetter;
use App\Services\Automation\LetterWorkflow;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Facades\Impersonation;

class ManageAutomationLetters extends ManageRecords
{
    protected static string $resource = AutomationLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('automation.new_draft'))->visible(fn () => ! Impersonation::isImpersonating())
                ->using(fn (array $data) => app(LetterWorkflow::class)->createDraft($data)),
        ];
    }

    public function getTabs(): array
    {
        $actor = Filament::auth()->id();

        return [
            'inbox' => Tab::make(__('automation.inbox'))->modifyQueryUsing(fn (Builder $query) => $query
                ->where('assignee_id', $actor)->where('status', AutomationLetter::REGISTERED)),
            'drafts' => Tab::make(__('automation.drafts'))->modifyQueryUsing(fn (Builder $query) => $query
                ->where('author_id', $actor)->where('status', AutomationLetter::DRAFT)),
            'sent' => Tab::make(__('automation.sent'))->modifyQueryUsing(fn (Builder $query) => $query
                ->where('status', '!=', AutomationLetter::DRAFT)
                ->where(fn (Builder $sent) => $sent->where('author_id', $actor)->orWhereHas('events', fn (Builder $events) => $events
                    ->where('actor_id', $actor)->where('type', 'forwarded')))),
            'archive' => Tab::make(__('automation.archive'))->modifyQueryUsing(fn (Builder $query) => $query
                ->where('status', AutomationLetter::ARCHIVED)),
            'all' => Tab::make(__('automation.registry')),
        ];
    }
}
