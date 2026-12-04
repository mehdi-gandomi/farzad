<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Actions;

use App\Filament\Maintenance\MaintenanceUpload;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Cmms\WorkOrderCloseoutService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class CompleteWorkOrderAction
{
    public static function make(): Action
    {
        return Action::make('completeWorkOrder')
            ->label(__('closeout.submit'))
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->authorize(fn (WorkOrder $record): bool => app(WorkOrderCloseoutService::class)->canSubmit($record, Filament::auth()->user()))
            ->form([
                Tabs::make('گزارش عملیات تعمیرات')
                    ->tabs([
                        // ─── تب ۱: چک‌لیست کارهای انجام‌شده ───────────────
                        Tab::make('چک‌لیست کارهای انجام‌شده')
                            ->schema([
                                DateTimePicker::make('actual_start')
                                    ->label(__('interface.actual_start'))->jalali()->seconds(false)
                                    ->default(fn (WorkOrder $record) => $record->start_time)
                                    ->required(fn (WorkOrder $record): bool => $record->workRequest?->action_type === 'em')
                                    ->visible(fn (WorkOrder $record): bool => $record->workRequest?->action_type === 'em'),

                                DateTimePicker::make('actual_end')
                                    ->label(__('interface.actual_end'))->jalali()->seconds(false)->default(now(...))
                                    ->required(fn (WorkOrder $record): bool => $record->workRequest?->action_type === 'em')
                                    ->visible(fn (WorkOrder $record): bool => $record->workRequest?->action_type === 'em'),

                                CheckboxList::make('completed_tasks')
                                    ->label('اقدامات انجام‌شده (از لیست استاندارد)')
                                    ->options(self::taskOptions(...))
                                    ->columns(2),

                                Textarea::make('work_description')
                                    ->label('شرح کار انجام‌شده')
                                    ->rows(4),
                            ]),

                        // ─── تب ۲: نیروی انسانی (نفر-ساعت) ────────────────
                        Tab::make('نیروی انسانی (نفر-ساعت)')
                            ->schema([
                                Repeater::make('labors')
                                    ->label('اسامی تیم اجرایی')
                                    ->schema([
                                        Select::make('user_id')
                                            ->label('تکنسین / تعمیرکار')
                                            ->options(fn (): array => User::whereHas('factoryPanelAccesses', fn (Builder $access): Builder => $access
                                                ->where('factory_id', Filament::getTenant()?->getKey())
                                                ->where('panel_id', 'maintenance'))->orderBy('name')->pluck('name', 'id')->all())
                                            ->searchable()
                                            ->required(),
                                        TextInput::make('duration_minutes')
                                            ->label('زمان صرف‌شده (دقیقه)')
                                            ->integer()->maxValue(2147483647)
                                            ->minValue(1)
                                            ->required(),
                                        TextInput::make('cost_amount')->label('هزینهٔ نیروی کار (ریال)')
                                            ->integer()->minValue(0)->maxValue(999999999999)
                                            ->visible(fn (): bool => Filament::auth()->user()?->hasWorkspacePermission('view_maintenance_costs') ?? false),
                                    ])
                                    ->columns(2)
                                    ->minItems(1),

                                TextInput::make('supervisor_name')
                                    ->label('مسئول انجام / سرپرست نت'),
                            ]),

                        // ─── تب ۳: قطعات یدکی مصرف‌شده ────────────────────
                        Tab::make('قطعات یدکی مصرف‌شده')
                            ->schema([
                                Repeater::make('parts')
                                    ->label('قطعات مصرفی')
                                    ->schema([
                                        TextInput::make('part_name')
                                            ->label('نام قطعه')
                                            ->required(),
                                        TextInput::make('quantity')
                                            ->label('تعداد / مقدار')
                                            ->integer()->maxValue(2147483647)
                                            ->default(1)
                                            ->minValue(1),
                                        TextInput::make('cost_amount')->label('هزینهٔ کل این قطعه (ریال)')
                                            ->integer()->minValue(0)->maxValue(999999999999)
                                            ->visible(fn (): bool => Filament::auth()->user()?->hasWorkspacePermission('view_maintenance_costs') ?? false),
                                    ])
                                    ->columns(2),
                            ]),

                        // ─── تب ۴: تأخیر و مستندات ─────────────────────────
                        Tab::make('تأخیر و مستندات')
                            ->schema([
                                Select::make('delay_reason')
                                    ->label('علت تأخیر (در صورت وجود)')
                                    ->options([
                                        'lack_of_parts' => 'کمبود قطعه یدکی',
                                        'production_schedule' => 'برنامه‌ریزی تولید',
                                        'manpower_shortage' => 'کمبود نیروی انسانی',
                                        'contractor_wait' => 'انتظار برای پیمانکار خارجی',
                                        'other' => 'سایر',
                                    ]),

                                TextInput::make('delay_duration_hours')
                                    ->label('مدت تأخیر (ساعت)')
                                    ->integer()->maxValue(2147483647)
                                    ->minValue(0),

                                FileUpload::make('attachments')
                                    ->label('عکس قبل و بعد از تعمیر')
                                    ->multiple()
                                    ->visibility('private')->disk('local')->preventFilePathTampering()
                                    ->directory(fn (WorkOrder $record): string => 'work-orders/attachments/'.$record->getKey())
                                    ->image()
                                    ->maxSize(10240),
                                MaintenanceUpload::camera(),
                            ]),

                        // ─── تب ۵: تحویل دستگاه ────────────────────────────
                        Tab::make('تحویل دستگاه')
                            ->schema([
                                TextInput::make('handover_receiver')
                                    ->label('نام و امضا تحویل‌گیرنده'),
                                TextInput::make('handover_unit')
                                    ->label('نام واحد تحویل‌گیرنده'),
                            ]),
                    ]),
            ])
            ->action(fn (WorkOrder $record, array $data) => app(WorkOrderCloseoutService::class)
                ->submit($record, Filament::auth()->user(), $data, self::taskOptions($record)));
    }

    private static function taskOptions(WorkOrder $record): array
    {
        $familyId = $record->workRequest?->equipment?->equipment_family_id;

        if ($familyId === null) {
            return [];
        }

        return MaintenanceTask::where('equipment_family_id', $familyId)
            ->where(fn (Builder $query): Builder => $query->whereNull('pm_level')->orWhere('pm_level', $record->pm_level))
            ->orderBy('title')->pluck('title', 'id')->all();
    }
}
