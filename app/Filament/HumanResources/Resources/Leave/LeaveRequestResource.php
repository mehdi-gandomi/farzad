<?php

namespace App\Filament\HumanResources\Resources\Leave;

use App\Filament\HumanResources\Resources\Leave\Pages\ListLeaveRequests;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use App\Services\HumanResources\LeaveWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeaveRequestResource extends Resource
{
    protected static ?string $model = LeaveRequest::class;

    protected static ?string $slug = 'leave-requests';

    protected static bool $isScopedToTenant = false;  // Ownership and visibility are enforced by the policy query below.

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function getModelLabel(): string
    {
        return __('leave.request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('leave.requests');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        return $user instanceof User ? LeaveRequestPolicy::visibleQuery($query, $user) : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kind')->label(__('leave.kind'))->options(__('leave.kinds'))->required()->columnSpanFull(),
            DatePicker::make('starts_on')->label(__('leave.starts_on'))->required()
                ->when(app()->isLocale('fa'), fn (DatePicker $picker): DatePicker => $picker->jalali()),
            DatePicker::make('ends_on')->label(__('leave.ends_on'))->required()->afterOrEqual('starts_on')
                ->when(app()->isLocale('fa'), fn (DatePicker $picker): DatePicker => $picker->jalali()),
            Textarea::make('reason')->label(__('leave.reason'))->maxLength(2000)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('employee.name')->label(__('leave.employee')),
            TextEntry::make('kind')->label(__('leave.kind'))->formatStateUsing(fn (string $state): string => __('leave.kinds.'.$state)),
            TextEntry::make('starts_on')->label(__('leave.starts_on'))->date()
                ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d')),
            TextEntry::make('ends_on')->label(__('leave.ends_on'))->date()
                ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d')),
            TextEntry::make('status')->label(__('leave.status'))->badge()->formatStateUsing(fn (string $state): string => __('leave.statuses.'.$state)),
            TextEntry::make('reason')->label(__('leave.reason'))->columnSpanFull()->placeholder('—'),
            TextEntry::make('decider_name')->label(__('leave.decided_by'))->placeholder('—'),
            TextEntry::make('decided_at')->label(__('leave.decided_at'))->dateTime()->placeholder('—')
                ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d H:i')),
            TextEntry::make('decision_reason')->label(__('leave.decision_reason'))->columnSpanFull()->placeholder('—'),
            TextEntry::make('withdrawn_at')->label(__('leave.withdrawn_at'))->dateTime()->placeholder('—')
                ->when(app()->isLocale('fa'), fn (TextEntry $entry): TextEntry => $entry->jalaliDateTime('Y/m/d H:i')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('employee.name')->label(__('leave.employee'))->searchable(),
                TextColumn::make('kind')->label(__('leave.kind'))->formatStateUsing(fn (string $state): string => __('leave.kinds.'.$state)),
                TextColumn::make('starts_on')->label(__('leave.starts_on'))->date()->sortable()
                    ->when(app()->isLocale('fa'), fn (TextColumn $column): TextColumn => $column->jalaliDateTime('Y/m/d')),
                TextColumn::make('ends_on')->label(__('leave.ends_on'))->date()
                    ->when(app()->isLocale('fa'), fn (TextColumn $column): TextColumn => $column->jalaliDateTime('Y/m/d')),
                TextColumn::make('status')->label(__('leave.status'))->badge()->formatStateUsing(fn (string $state): string => __('leave.statuses.'.$state)),
                TextColumn::make('decider_name')->label(__('leave.decided_by'))->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label(__('leave.status'))->options(__('leave.statuses'))])
            ->recordActions([
                ViewAction::make()->authorize(fn (LeaveRequest $record): bool => app(LeaveRequestPolicy::class)->view(Filament::auth()->user(), $record)),
                Action::make('decide')->authorize(fn (LeaveRequest $record): bool => app(LeaveRequestPolicy::class)->decide(Filament::auth()->user(), $record))
                    ->label(__('leave.review'))->icon('heroicon-o-check-badge')
                    ->schema([
                        Select::make('status')->label(__('leave.status'))->options([
                            'approved' => __('leave.statuses.approved'),
                            'rejected' => __('leave.statuses.rejected'),
                        ])->required()->live(),
                        Textarea::make('decision_reason')->label(__('leave.decision_reason'))->maxLength(2000)
                            ->required(fn (Get $get): bool => $get('status') === 'rejected'),
                    ])
                    ->action(fn (LeaveRequest $record, array $data) => app(LeaveWorkflow::class)
                        ->decide($record, $data['status'], $data['decision_reason'] ?? null)),
                Action::make('withdraw')->authorize(fn (LeaveRequest $record): bool => app(LeaveRequestPolicy::class)->withdraw(Filament::auth()->user(), $record))
                    ->label(__('leave.withdraw'))->icon('heroicon-o-arrow-uturn-left')->requiresConfirmation()
                    ->action(fn (LeaveRequest $record) => app(LeaveWorkflow::class)->withdraw($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLeaveRequests::route('/')];
    }
}
