<?php

namespace App\Filament\Automation\Resources\Letters;

use App\Filament\Automation\Resources\Letters\Pages\ManageAutomationLetters;
use App\Filament\Automation\Resources\Letters\Pages\ViewAutomationLetter;
use App\Models\AutomationLetter;
use App\Models\AutomationLetterEvent;
use App\Models\User;
use App\Policies\AutomationLetterPolicy;
use App\Services\Automation\AutomationAccess;
use App\Services\Automation\LetterWorkflow;
use App\Services\WorkspacePeople;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Facades\Impersonation;

class AutomationLetterResource extends Resource
{
    protected static ?string $model = AutomationLetter::class;

    protected static ?string $slug = 'letters';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getModelLabel(): string
    {
        return __('automation.letter');
    }

    public static function getPluralModelLabel(): string
    {
        return __('automation.letters');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $factory = AutomationAccess::currentFactory();
        $actor = Filament::auth()->user();

        return $factory && $actor instanceof User
            ? AutomationAccess::visibleLetters($query, $actor, $factory)
            : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('subject')->label(__('automation.subject'))->required()->maxLength(255)->columnSpanFull(),
            Select::make('direction')->label(__('automation.direction'))->options(__('automation.directions'))->default('internal')->required(),
            Select::make('priority')->label(__('automation.priority'))->options(__('automation.priorities'))->default('normal')->required(),
            Select::make('confidentiality')->label(__('automation.confidentiality'))->options(__('automation.classifications'))->default('internal')->required(),
            DatePicker::make('due_on')->label(__('automation.due_on'))
                ->when(app()->isLocale('fa'), fn (DatePicker $picker): DatePicker => $picker->jalali()),
            TextInput::make('external_party')->label(__('automation.external_party'))->maxLength(255),
            TextInput::make('external_reference')->label(__('automation.external_reference'))->maxLength(100),
            Textarea::make('body')->label(__('automation.body'))->required()->maxLength(20000)->rows(8)->columnSpanFull(),
            FileUpload::make('attachment_paths')->label(__('automation.attachments'))->multiple()->maxFiles(10)
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240)
                ->disk('automation-private')->visibility('private')
                ->directory(fn (): string => LetterWorkflow::uploadDirectory(AutomationAccess::currentFactory(), Filament::auth()->user()))
                ->preventFilePathTampering()->previewable(false)->fetchFileInformation(false)
                ->getUploadedFileUsing(fn (string $file): array => ['name' => basename($file), 'size' => 0, 'type' => null, 'url' => null])
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('automation.letter'))->schema([
                TextEntry::make('number')->label(__('automation.registry_number'))->state(fn (AutomationLetter $record) => $record->registryNumber())->placeholder('—'),
                TextEntry::make('status')->label(__('automation.status'))->badge()->formatStateUsing(fn (string $state) => __('automation.states.'.$state)),
                TextEntry::make('subject')->label(__('automation.subject'))->columnSpanFull(),
                TextEntry::make('author.name')->label(__('automation.author')),
                TextEntry::make('assignee.name')->label(__('automation.assignee'))->placeholder('—'),
                TextEntry::make('external_party')->label(__('automation.external_party'))->placeholder('—'),
                TextEntry::make('external_reference')->label(__('automation.external_reference'))->placeholder('—'),
                TextEntry::make('body')->label(__('automation.body'))->columnSpanFull(),
                TextEntry::make('due_on')->label(__('automation.due_on'))->date()->placeholder('—')
                    ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d')),
            ])->columns(2)->columnSpanFull(),
            RepeatableEntry::make('downloads')->label(__('automation.attachments'))
                ->state(fn (AutomationLetter $record): array => array_map(
                    fn (string $file, int $index): array => [
                        'name' => basename($file),
                        'href' => route('filament.automation.letters.attachment', [
                            'tenant' => AutomationAccess::currentFactory()?->slug, 'letter' => $record, 'attachment' => $index,
                        ]),
                    ], array_values($record->attachment_paths ?? []), array_keys(array_values($record->attachment_paths ?? [])),
                ))
                ->schema([
                    TextEntry::make('name')->label(__('automation.attachments')),
                    TextEntry::make('href')->hiddenLabel()->formatStateUsing(fn () => __('automation.download'))
                        ->url(fn (?string $state) => $state),
                ])->columns(2)
                ->columnSpanFull(),
            RepeatableEntry::make('ledger')->label(__('automation.history'))
                ->state(fn (AutomationLetter $record) => $record->events()->with(['actor', 'recipient'])->oldest('id')->get()->map(fn (AutomationLetterEvent $entry) => [
                    'event' => __('automation.events.'.$entry->type),
                    'actor' => $entry->actor?->name,
                    'recipient' => $entry->recipient?->name,
                    'note' => $entry->note,
                    'time' => $entry->created_at,
                ])->all())
                ->schema([
                    TextEntry::make('event')->label(__('automation.event')),
                    TextEntry::make('actor')->label(__('automation.actor')),
                    TextEntry::make('recipient')->label(__('automation.recipient'))->placeholder('—'),
                    TextEntry::make('note')->label(__('automation.note'))->placeholder('—'),
                    TextEntry::make('time')->label(__('automation.time'))->dateTime()
                        ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d H:i')),
                ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $canEdit = fn (AutomationLetter $record): bool => ! Impersonation::isImpersonating()
            && app(AutomationLetterPolicy::class)->update(Filament::auth()->user(), $record);
        $canProcess = fn (AutomationLetter $record): bool => ! Impersonation::isImpersonating()
            && app(AutomationLetterPolicy::class)->process(Filament::auth()->user(), $record);

        return $table
            ->columns([
                TextColumn::make('registry_serial')->label(__('automation.registry_number'))->sortable()
                    ->formatStateUsing(fn (AutomationLetter $record) => $record->registryNumber())->placeholder('—')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $number = preg_replace('/^AUT-/i', '', trim($search));

                        return ctype_digit($number) ? $query->where('registry_serial', (int) $number) : $query->whereRaw('1 = 0');
                    }),
                TextColumn::make('subject')->label(__('automation.subject'))->searchable()->wrap(),
                TextColumn::make('direction')->label(__('automation.direction'))->badge()->formatStateUsing(fn (string $state) => __('automation.directions.'.$state)),
                TextColumn::make('status')->label(__('automation.status'))->badge()->formatStateUsing(fn (string $state) => __('automation.states.'.$state)),
                TextColumn::make('priority')->label(__('automation.priority'))->badge()->formatStateUsing(fn (string $state) => __('automation.priorities.'.$state)),
                TextColumn::make('confidentiality')->label(__('automation.confidentiality'))->badge()->formatStateUsing(fn (string $state) => __('automation.classifications.'.$state)),
                TextColumn::make('assignee.name')->label(__('automation.assignee'))->placeholder('—'),
                TextColumn::make('due_on')->label(__('automation.due_on'))->date()->sortable()->placeholder('—')
                    ->when(app()->isLocale('fa'), fn (TextColumn $column): TextColumn => $column->jalaliDateTime('Y/m/d'))
                    ->color(fn (AutomationLetter $record): ?string => $record->status === AutomationLetter::REGISTERED
                        && $record->due_on?->lt(today()) ? 'danger' : null),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('direction')->label(__('automation.direction'))->options(__('automation.directions')),
                SelectFilter::make('priority')->label(__('automation.priority'))->options(__('automation.priorities')),
                Filter::make('overdue')->label(__('automation.overdue'))
                    ->query(fn (Builder $query) => $query->where('status', AutomationLetter::REGISTERED)->whereDate('due_on', '<', today())),
            ])
            ->recordActions([
                Action::make('view')->label(__('automation.view'))->icon('heroicon-o-eye')
                    ->authorize(fn (AutomationLetter $record): bool => app(AutomationLetterPolicy::class)->view(Filament::auth()->user(), $record))
                    ->url(fn (AutomationLetter $record): string => self::getUrl('view', ['record' => $record])),
                EditAction::make()->authorize($canEdit)->using(fn (AutomationLetter $record, array $data) => app(LetterWorkflow::class)->updateDraft($record, $data)),
                Action::make('register')->label(__('automation.register'))->icon('heroicon-o-paper-airplane')
                    ->authorize($canEdit)->schema(self::routingSchema())
                    ->action(fn (AutomationLetter $record, array $data) => app(LetterWorkflow::class)->register($record, (int) $data['recipient_id'], $data['note'] ?? null)),
                Action::make('forward')->label(__('automation.forward'))->icon('heroicon-o-arrow-uturn-right')
                    ->authorize($canProcess)->schema(self::routingSchema())
                    ->action(fn (AutomationLetter $record, array $data) => app(LetterWorkflow::class)->forward($record, (int) $data['recipient_id'], $data['note'] ?? null)),
                Action::make('markRead')->label(__('automation.mark_read'))->icon('heroicon-o-check')
                    ->authorize($canProcess)->visible(fn (AutomationLetter $record) => $record->read_at === null)
                    ->action(fn (AutomationLetter $record) => app(LetterWorkflow::class)->markRead($record)),
                Action::make('archive')->label(__('automation.archive'))->icon('heroicon-o-archive-box')
                    ->authorize($canProcess)->schema([Textarea::make('note')->label(__('automation.result'))->required()->maxLength(2000)])
                    ->action(fn (AutomationLetter $record, array $data) => app(LetterWorkflow::class)->archive($record, $data['note'])),
            ]);
    }

    private static function routingSchema(): array
    {
        return [
            Select::make('recipient_id')->label(__('automation.recipient'))->searchable()->required()
                ->options(fn (): array => WorkspacePeople::options(
                    AutomationAccess::eligibleUsers(AutomationAccess::currentFactory()), AutomationAccess::currentFactory(),
                )),
            Textarea::make('note')->label(__('automation.note'))->maxLength(2000),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAutomationLetters::route('/'),
            'view' => ViewAutomationLetter::route('/{record}'),
        ];
    }
}
