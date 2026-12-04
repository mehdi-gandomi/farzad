<?php

namespace App\Filament\Maintenance\Resources\WorkOrder;

use App\Filament\Maintenance\MaintenanceUpload;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\CreateWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\EditWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\ListWorkOrders;
use App\Filament\Maintenance\Resources\WorkOrder\RelationManagers\PartRequestsRelationManager;
use App\Filament\Maintenance\Resources\WorkOrder\Tables\WorkOrderTable;
use App\Models\Factory;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderCloseout;
use App\Models\WorkRequest;
use App\Services\WorkspacePeople;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class WorkOrderResource extends Resource
{
    protected static ?string $model = WorkOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getNavigationGroup(): ?string
    {
        return 'نت و تعمیرات';
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function getModelLabel(): string
    {
        return 'دستور کار';
    }

    public static function getPluralModelLabel(): string
    {
        return 'دستور کارها';
    }

    public static function getNavigationLabel(): string
    {
        return 'دستور کارها';
    }

    public static function scopeEloquentQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        $tenant ??= Filament::getTenant();

        $query->whereHas('workRequest', fn (Builder $requests): Builder => $requests->where('factory_id', $tenant?->getKey()));
        $user = Filament::auth()->user();

        if (! $user?->hasWorkspaceRole('maintenance_admin', 'maintenance_planner')) {
            $sectionId = $user?->sectionIdForFactory($tenant instanceof Factory ? $tenant : null);
            $query->where(function (Builder $orders) use ($user, $sectionId): void {
                $orders->where('work_orders.status', '!=', 'deferred');

                if ($user?->hasWorkspaceRole('section_manager') && $sectionId !== null) {
                    $orders->orWhereHas('workRequest', fn (Builder $requests): Builder => $requests->where('section_id', $sectionId));
                }
            });
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        return (Filament::auth()->user()?->hasWorkspacePermission('review_work_request') ?? false)
            && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return ! ($record instanceof WorkOrder && ($record->latestCloseout?->awaitingReview()
            || $record->latestCloseout?->state === WorkOrderCloseout::APPROVED))
            && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return ! ($record instanceof WorkOrder && $record->closeouts()->exists())
            && parent::canDelete($record);
    }

    public static function authorizeCreate(): void
    {
        abort_unless(static::canCreate(), 403);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('work_request_id')
                ->label('درخواست مرتبط')
                ->options(fn (): array => static::availableWorkRequests()->latest('id')->get()
                    ->mapWithKeys(fn (WorkRequest $request): array => [$request->id => "#{$request->id} — {$request->description}"])
                    ->all())
                ->searchable()
                ->visibleOn('create')
                ->required(),

            Select::make('assigned_to')
                ->label('تخصیص به تکنسین')
                ->options(fn (): array => WorkspacePeople::options(
                    User::whereHas('factoryPanelAccesses', fn (Builder $query): Builder => $query
                        ->where('factory_id', Filament::getTenant()?->getKey())
                        ->where('panel_id', 'maintenance')), Filament::getTenant(),
                ))
                ->searchable(),

            DateTimePicker::make('planned_start')->jalali()->displayFormat('Y/m/d H:i')
                ->label('شروع برنامه‌ریزی‌شده'),

            Select::make('status')
                ->label('وضعیت')
                ->options(fn (?WorkOrder $record): array => [
                    'pending' => 'در انتظار',
                    'in_progress' => 'در حال انجام',
                    'cancelled' => 'لغو شده',
                ] + match ($record?->status) {
                    'completed' => ['completed' => 'تکمیل‌شده'],
                    'deferred' => ['deferred' => 'موکول‌شده'],
                    default => [],
                })
                ->default('pending')
                ->required(),

            Section::make('عکس‌ها و فایل‌های دستور کار')->schema([
                MaintenanceUpload::make('new_attachments', 'بارگذاری عکس یا فایل', 'work-orders'),
                MaintenanceUpload::camera(),
                RepeatableEntry::make('saved_attachments')->label('فایل‌های ثبت‌شده')
                    ->visibleOn('edit')
                    ->state(fn (?WorkOrder $record): array => $record?->attachments()->oldest('id')->get()->all() ?? [])
                    ->schema([
                        TextEntry::make('path')->label('دریافت فایل')
                            ->formatStateUsing(fn (?string $state): string => basename($state ?? ''))
                            ->url(fn (?string $state): ?string => $state === null ? null : Storage::disk('local')->temporaryUrl(
                                $state, now()->addMinutes(5),
                            )),
                    ]),
            ])->columnSpanFull(),

            Section::make('گزارش پایان کار')
                ->visible(fn (?WorkOrder $record): bool => $record?->status === 'completed')
                ->schema([
                    TextEntry::make('end_time')->label('زمان پایان')->jalaliDateTime('Y/m/d H:i'),
                    TextEntry::make('work_description')->label('شرح کار')->placeholder('—'),
                    TextEntry::make('completed_tasks')->label('اقدامات انجام‌شده')->listWithLineBreaks()->placeholder('—'),
                    TextEntry::make('supervisor_name')->label('مسئول انجام')->placeholder('—'),
                    TextEntry::make('handover_receiver')->label('تحویل‌گیرنده')->placeholder('—'),
                    TextEntry::make('handover_unit')->label('واحد تحویل‌گیرنده')->placeholder('—'),
                ])->columnSpanFull(),
        ]);
    }

    public static function availableWorkRequests(): Builder
    {
        $user = Filament::auth()->user();

        return WorkRequest::query()
            ->where('factory_id', Filament::getTenant()?->getKey())
            ->whereDoesntHave('workOrder')
            ->where(fn (Builder $query): Builder => $query->where('status', 'reviewed')
                ->orWhere(fn (Builder $requests): Builder => $requests
                    ->whereIn('request_type', ['service', 'improvement'])
                    ->whereIn('status', ['open', 'assigned'])))
            ->when(
                ! $user?->hasWorkspaceRole('maintenance_admin', 'maintenance_planner'),
                fn (Builder $query): Builder => $query->whereNotNull('section_id')->where('section_id', $user?->sectionIdForFactory(Filament::getTenant())),
            );
    }

    public static function table(Table $table): Table
    {
        return WorkOrderTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [PartRequestsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkOrders::route('/'),
            'create' => CreateWorkOrder::route('/create'),
            'edit' => EditWorkOrder::route('/{record}/edit'),
        ];
    }
}
