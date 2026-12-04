<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Actions;

use App\Filament\Maintenance\MaintenanceUpload;
use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteWorkOrderAction
{
    public static function make(): Action
    {
        return Action::make('completeWorkOrder')
            ->label('ثبت گزارش پایان کار')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->authorize(fn (): bool => Filament::auth()->user()?->hasWorkspacePermission('review_work_request') ?? false)
            ->visible(fn (WorkOrder $record): bool => in_array($record->status, ['pending', 'in_progress']))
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
            ->action(function (WorkOrder $record, array $data): void {
                DB::transaction(function () use ($record, $data): void {
                    $record = WorkOrderResource::scopeEloquentQueryToTenant(WorkOrder::query(), Filament::getTenant())
                        ->lockForUpdate()->findOrFail($record->getKey());
                    abort_unless(in_array($record->status, ['pending', 'in_progress'], true), 409);

                    $canRecordCost = Filament::auth()->user()?->hasWorkspacePermission('view_maintenance_costs') ?? false;
                    $actualStart = $record->start_time;
                    $actualEnd = now();
                    if ($record->workRequest?->action_type === 'em') {
                        $actualStart = Carbon::parse($data['actual_start']);
                        $actualEnd = Carbon::parse($data['actual_end']);
                        if ($actualEnd->lessThan($actualStart) || $actualEnd->isFuture()) {
                            throw ValidationException::withMessages([
                                'actual_end' => __('interface.invalid_downtime'),
                            ]);
                        }
                    }

                    // ۱. به‌روزرسانی وضعیت و زمان پایان
                    $record->update([
                        'status' => 'completed',
                        'start_time' => $actualStart,
                        'end_time' => $actualEnd,
                        'work_description' => $data['work_description'] ?? null,
                        'completed_tasks' => array_values(array_intersect_key(self::taskOptions($record), array_flip($data['completed_tasks'] ?? []))),
                        'delay_reason' => $data['delay_reason'] ?? null,
                        'delay_duration_hours' => $data['delay_duration_hours'] ?? null,
                        'supervisor_name' => $data['supervisor_name'] ?? null,
                        'handover_receiver' => $data['handover_receiver'] ?? null,
                        'handover_unit' => $data['handover_unit'] ?? null,
                    ]);

                    // ۲. ثبت نفر-ساعت
                    foreach ($data['labors'] ?? [] as $labor) {
                        if (! $canRecordCost) {
                            unset($labor['cost_amount']);
                        }
                        $record->labors()->create($labor);
                    }

                    // ۳. ثبت قطعات مصرفی
                    foreach ($data['parts'] ?? [] as $part) {
                        if (! $canRecordCost) {
                            unset($part['cost_amount']);
                        }
                        $record->parts()->create($part);
                    }

                    // ۴. ذخیره فایل‌های پیوست
                    $record->addAttachmentPaths(array_filter([...(array) ($data['attachments'] ?? []), $data['camera_photo'] ?? null]));

                    // ۵. به‌روزرسانی وضعیت درخواست والد
                    $record->workRequest?->update(['status' => 'completed']);
                });
            });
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
