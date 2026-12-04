<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Tables;

use App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource;
use App\Models\WorkRequest;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class WorkRequestTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('technicalReview'))
            ->columns([
                TextColumn::make('request_number')
                    ->label('شماره درخواست')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('equipment.code')
                    ->label('کد دستگاه')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('equipment.name')
                    ->label('نام دستگاه')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('reportedSection.name')
                    ->label('بخش')
                    ->searchable(),

                TextColumn::make('description')->label('شرح درخواست')->searchable()->limit(80),
                TextColumn::make('requester.name')->label('درخواست‌کننده')->searchable()->toggleable(isToggledHiddenByDefault: true),

                BadgeColumn::make('action_type')
                    ->label('نوع اقدام')
                    ->colors([
                        'danger' => 'em',
                        'primary' => 'pm',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'em' => 'اضطراری (EM)',
                        'pm' => 'پیشگیرانه (PM)',
                        default => $state,
                    }),

                BadgeColumn::make('priority')
                    ->label('اولویت')
                    ->colors([
                        'secondary' => 'low',
                        'primary' => 'medium',
                        'warning' => 'high',
                        'danger' => 'emergency',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'low' => 'عادی',
                        'medium' => 'متوسط',
                        'high' => 'فوریت بالا',
                        'emergency' => 'اضطراری',
                        default => $state,
                    }),

                BadgeColumn::make('status')
                    ->label('وضعیت')
                    ->colors([
                        'secondary' => 'open',
                        'warning' => fn ($state) => in_array($state, ['assigned', 'in_progress']),
                        'success' => fn ($state) => in_array($state, ['completed', 'closed_no_issue']),
                        'danger' => 'cancelled',
                        'primary' => 'reviewed',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'باز',
                        'assigned' => 'تخصیص‌یافته',
                        'in_progress' => 'در حال انجام',
                        'completed' => 'تکمیل‌شده',
                        'cancelled' => 'لغو شده',
                        'closed_no_issue' => 'بسته (بدون مشکل)',
                        'reviewed' => 'بررسی‌شده',
                        default => $state,
                    }),

                TextColumn::make('technicalReview.reviewer_name')
                    ->label(__('work_request_review.reviewer'))->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('technicalReview.reviewed_at')
                    ->label(__('work_request_review.reviewed_at'))->dateTime('Y/m/d H:i')->placeholder('—')
                    ->when(app()->isLocale('fa'), fn (TextColumn $column): TextColumn => $column->jalaliDateTime('Y/m/d H:i'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('technicalReview.confirmed')
                    ->label(__('work_request_review.outcome'))->badge()->placeholder('—')
                    ->formatStateUsing(fn (bool $state): string => __($state ? 'work_request_review.confirmed' : 'work_request_review.rejected'))
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('تاریخ ثبت')
                    ->jalaliDateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'open' => 'باز',
                        'assigned' => 'تخصیص‌یافته',
                        'in_progress' => 'در حال انجام',
                        'completed' => 'تکمیل‌شده',
                        'cancelled' => 'لغو شده',
                        'closed_no_issue' => 'بسته (بدون مشکل)',
                        'reviewed' => 'بررسی‌شده',
                    ]),

                SelectFilter::make('action_type')
                    ->label('نوع اقدام')
                    ->options([
                        'em' => 'اضطراری (EM)',
                        'pm' => 'پیشگیرانه (PM)',
                    ]),

                SelectFilter::make('priority')
                    ->label('اولویت')
                    ->options([
                        'low' => 'عادی',
                        'medium' => 'متوسط',
                        'high' => 'فوریت بالا',
                        'emergency' => 'اضطراری',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('reviewWorkRequest')
                    ->label('بررسی گزارش خرابی')
                    ->authorize(fn (WorkRequest $record): bool => self::canReview($record))
                    ->schema([
                        Radio::make('has_problem')->label('مشکل تأیید شد؟')->boolean()->required()->live(),
                        Textarea::make('close_note')->label('دلیل بستن')
                            ->visible(fn (Get $get): bool => in_array($get('has_problem'), [false, 0, '0'], true))
                            ->required(),
                        Textarea::make('technical_notes')->label('شرح فنی')
                            ->visible(fn (Get $get): bool => (bool) $get('has_problem'))->required(),
                        TextInput::make('root_cause')->label('علت ریشه‌ای')->maxLength(255)
                            ->visible(fn (Get $get): bool => (bool) $get('has_problem'))->required(),
                        Select::make('work_priority')->label('اولویت فنی')
                            ->options(['normal' => 'معمولی', 'sensitive' => 'حساس', 'critical' => 'فوق‌حساس'])
                            ->visible(fn (Get $get): bool => (bool) $get('has_problem'))->required(),
                    ])
                    ->action(function (WorkRequest $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $request = WorkRequest::query()->lockForUpdate()->findOrFail($record->getKey());
                            abort_unless(self::canReview($request), 403);

                            $hasProblem = (bool) $data['has_problem'];
                            $request->update([
                                'has_problem' => $hasProblem,
                                'status' => $hasProblem ? 'reviewed' : 'closed_no_issue',
                                'close_note' => $hasProblem ? null : $data['close_note'],
                                'technical_notes' => $hasProblem ? $data['technical_notes'] : null,
                                'root_cause' => $hasProblem ? $data['root_cause'] : null,
                                'work_priority' => $hasProblem ? $data['work_priority'] : null,
                            ]);

                            $reviewer = Filament::auth()->user();
                            $request->technicalReview()->create([
                                'source_request_id' => $request->getKey(),
                                'factory_id' => $request->factory_id,
                                'section_id' => $request->section_id,
                                'reviewer_id' => $reviewer->getKey(),
                                'reviewer_name' => $reviewer->name,
                                'confirmed' => $hasProblem,
                                'reason' => $hasProblem ? $data['technical_notes'] : $data['close_note'],
                                'reviewed_at' => now(),
                            ]);

                            if ($hasProblem) {
                                $request->workOrder()->updateOrCreate([], ['notes' => $data['technical_notes']]);
                            }
                        });
                    }),
                Action::make('viewReviewNote')
                    ->label(__('work_request_review.details'))
                    ->authorize(fn (WorkRequest $record): bool => WorkRequestResource::canView($record))
                    ->visible(fn (WorkRequest $record): bool => $record->technicalReview !== null || filled($record->technical_notes) || filled($record->close_note))
                    ->modalSubmitAction(false)
                    ->modalDescription(fn (WorkRequest $record): string => (string) ($record->technicalReview?->reason ?? ($record->technical_notes ?: $record->close_note))),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function canReview(WorkRequest $request): bool
    {
        $user = Filament::auth()->user();

        return $request->status === 'assigned'
            && $request->section_id !== null
            && $request->factory_id === Filament::getTenant()?->getKey()
            && ($user?->managesMaintenanceSection($request->section_id) ?? false)
            && $user->hasWorkspacePermission('review_work_request')
            && $request->technicalReview === null;
    }
}
