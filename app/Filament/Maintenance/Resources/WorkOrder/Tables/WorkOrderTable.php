<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Tables;

use App\Filament\Maintenance\Resources\WorkOrder\Actions\CompleteWorkOrderAction;
use App\Filament\Maintenance\Resources\WorkOrder\Actions\DeferWorkOrderAction;
use App\Filament\Maintenance\Resources\WorkOrder\Actions\ReviewWorkOrderCloseoutAction;
use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use App\Models\WorkOrder;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkOrderTable
{
    public const array PRIORITIES = ['low' => 'عادی', 'medium' => 'متوسط', 'high' => 'بالا', 'emergency' => 'اضطراری'];

    public const array STATUSES = [
        'pending' => 'در انتظار',
        'in_progress' => 'در حال انجام',
        'completed' => 'تکمیل‌شده',
        'deferred' => 'موکول‌شده',
        'cancelled' => 'لغو شده',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['latestCloseout', 'workRequest']))
            ->columns([
                TextColumn::make('workRequest.priority')->label('فوریت گزارش')
                    ->formatStateUsing(fn (string $state): string => self::PRIORITIES[$state] ?? $state)
                    ->toggleable(),
                TextColumn::make('workRequest.work_priority')->label('اولویت فنی')->toggleable(),
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('workRequest.equipment.code')
                    ->label('کد دستگاه')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('workRequest.equipment.name')
                    ->label('نام دستگاه')
                    ->searchable()
                    ->placeholder('—'),

                BadgeColumn::make('pm_level')
                    ->label('سطح PM')
                    ->colors([
                        'primary' => 'PM3',
                        'warning' => 'PM4',
                        'danger' => 'PM8',
                    ])
                    ->placeholder('—'),

                BadgeColumn::make('status')
                    ->label('وضعیت')
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                        'primary' => 'deferred',
                    ])
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),

                TextColumn::make('latestCloseout.state')->label(__('closeout.state'))->badge()
                    ->formatStateUsing(fn (string $state): string => __('closeout.'.$state))->placeholder('—'),

                TextColumn::make('assignee.name')
                    ->label('مسئول')
                    ->placeholder('—'),

                TextColumn::make('planned_start')
                    ->label('شروع برنامه‌ریزی‌شده')
                    ->jalaliDateTime('Y/m/d H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('end_time')
                    ->label('پایان کار')
                    ->jalaliDateTime('Y/m/d H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('start_time')->label('شروع واقعی')->jalaliDateTime('Y/m/d H:i')
                    ->sortable()->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('closeout_review')->label(__('closeout.state'))
                    ->options(__('closeout.states'))
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null,
                        fn (Builder $orders, string $state): Builder => $orders->whereHas('latestCloseout', fn (Builder $latest): Builder => $latest->where('state', $state)))),
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options(self::STATUSES),

                SelectFilter::make('request_priority')
                    ->label('فوریت گزارش')
                    ->options(self::PRIORITIES)
                    ->query(fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null,
                        fn (Builder $orders, string $priority): Builder => $orders->whereHas('workRequest',
                            fn (Builder $requests): Builder => $requests->where('priority', $priority)))),

                SelectFilter::make('pm_level')
                    ->label('سطح PM')
                    ->options([
                        'PM3' => 'PM3',
                        'PM4' => 'PM4',
                        'PM8' => 'PM8',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                CompleteWorkOrderAction::make(),
                ReviewWorkOrderCloseoutAction::make(),
                ReviewWorkOrderCloseoutAction::history(),
                DeferWorkOrderAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords(fn (WorkOrder $record): bool => WorkOrderResource::canDelete($record)),
                ]),
            ]);
    }
}
