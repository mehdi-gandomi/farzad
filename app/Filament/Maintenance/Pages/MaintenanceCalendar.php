<?php

namespace App\Filament\Maintenance\Pages;

use App\Filament\Maintenance\Resources\PmSchedule\PmScheduleResource;
use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use App\Models\PmSchedule;
use App\Models\Section;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\Cmms\JalaliCalendarRange;
use App\Services\WorkspacePeople;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class MaintenanceCalendar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $title = 'تقویم برنامه‌ریزی نگهداری';

    protected static string|\UnitEnum|null $navigationGroup = 'برنامه‌ریزی';

    protected string $view = 'filament.maintenance.pages.maintenance-calendar';

    #[Locked]
    public int $weekOffset = 0;

    #[Locked]
    public int $monthOffset = 0;

    #[Locked]
    public string $viewMode = 'week';

    public ?int $sectionId = null;

    public ?int $assigneeId = null;

    public function moveWeek(int $direction): void
    {
        $this->weekOffset = max(-520, min(520, $this->weekOffset + ($direction <=> 0)));
    }

    public function goToCurrentWeek(): void
    {
        $this->weekOffset = 0;
    }

    public function setViewMode(string $mode): void
    {
        abort_unless(in_array($mode, ['week', 'month'], true), 422);
        $this->viewMode = $mode;
    }

    public function moveMonth(int $direction): void
    {
        $this->monthOffset = max(-120, min(120, $this->monthOffset + ($direction <=> 0)));
    }

    public function goToCurrentMonth(): void
    {
        $this->monthOffset = 0;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dispatchOrder')
                ->label(__('maintenance_calendar.dispatch'))
                ->authorize(fn (): bool => WorkOrderResource::canViewAny())
                ->schema([
                    Select::make('order')->label(__('maintenance_calendar.unscheduled_order'))->options(fn (): array => $this->dispatchOptions())
                        ->searchable()->required(),
                    DateTimePicker::make('planned_start')->label(__('maintenance_calendar.start_time'))->jalali()
                        ->timezone(JalaliCalendarRange::TIMEZONE)->seconds(false)->required(),
                    Select::make('assigned_to')->label(__('maintenance_calendar.assignee'))->options(fn (): array => $this->assignees())
                        ->searchable(),
                ])
                ->action(function (array $data): void {
                    $dispatched = DB::transaction(function () use ($data): bool {
                        $order = $this->unscheduledOrders()->lockForUpdate()->find($data['order']);

                        if ($order === null || ! WorkOrderResource::canEdit($order)) {
                            return false;
                        }

                        $assigneeId = $data['assigned_to'] ?? null;
                        abort_if($assigneeId !== null && ! array_key_exists($assigneeId, $this->assignees()), 403);
                        $order->update([
                            'planned_start' => CarbonImmutable::parse($data['planned_start'])->toDateTimeString(),
                            'assigned_to' => $assigneeId ?? $order->assigned_to,
                        ]);

                        return true;
                    });

                    if ($dispatched) {
                        Notification::make()->title(__('maintenance_calendar.dispatched'))->success()->send();
                    } else {
                        Notification::make()->title(__('maintenance_calendar.unavailable'))->warning()->send();
                    }
                }),
        ];
    }

    private function unscheduledOrders(): Builder
    {
        return WorkOrderResource::scopeEloquentQueryToTenant(WorkOrder::query(), Filament::getTenant())
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereNull('planned_start');
    }

    private function dispatchOptions(): array
    {
        return $this->unscheduledOrders()->with('workRequest')->orderByDesc('id')->get()
            ->filter(fn (WorkOrder $order): bool => WorkOrderResource::canEdit($order))
            ->mapWithKeys(fn (WorkOrder $order): array => [$order->id => "#{$order->id} · {$order->workRequest?->description}"])
            ->all();
    }

    private function assignees(): array
    {
        return WorkspacePeople::options(
            User::whereHas('factoryPanelAccesses', fn (Builder $access) => $access
                ->where('factory_id', Filament::getTenant()->getKey())->where('panel_id', 'maintenance')),
            Filament::getTenant(),
        );
    }

    public function getViewData(): array
    {
        $factory = Filament::getTenant();
        $today = CarbonImmutable::now(JalaliCalendarRange::TIMEZONE);
        $isMonth = $this->viewMode === 'month';
        $range = $isMonth
            ? JalaliCalendarRange::month($today, $this->monthOffset)
            : JalaliCalendarRange::week($today, $this->weekOffset);
        $start = $range->start->setTimezone(config('app.timezone'))->toDateTimeString();
        $end = $range->end->setTimezone(config('app.timezone'))->toDateTimeString();
        $orders = WorkOrderResource::scopeEloquentQueryToTenant(WorkOrder::query(), $factory)
            ->whereNotIn('status', ['cancelled', 'deferred'])
            ->where('planned_start', '>=', $start)->where('planned_start', '<', $end)
            ->when($this->sectionId, fn (Builder $query) => $query->whereHas('workRequest', fn (Builder $requests) => $requests->where('section_id', $this->sectionId)))
            ->when($this->assigneeId, fn (Builder $query) => $query->where('assigned_to', $this->assigneeId))
            ->with(['workRequest.equipment', 'assignee'])->get()
            ->map(fn (WorkOrder $order): array => [
                'at' => CarbonImmutable::parse($order->planned_start, config('app.timezone'))->setTimezone(JalaliCalendarRange::TIMEZONE),
                'title' => __('دستور کار').' #'.$order->id.' · '.$order->workRequest?->equipment?->name,
                'details' => $order->assignee?->name,
                'url' => WorkOrderResource::canEdit($order) ? WorkOrderResource::getUrl('edit', ['record' => $order]) : null,
            ]);
        $pm = collect();

        if ($this->sectionId === null && $this->assigneeId === null && PmScheduleResource::canViewAny()) {
            $pm = PmSchedule::where('factory_id', $factory->id)->where('is_active', true)
                ->where('next_due_at', '>=', $start)->where('next_due_at', '<', $end)->get()
                ->map(fn (PmSchedule $schedule): array => [
                    'at' => CarbonImmutable::instance($schedule->next_due_at)->setTimezone(JalaliCalendarRange::TIMEZONE),
                    'title' => 'PM · '.$schedule->title,
                    'details' => null,
                    'url' => PmScheduleResource::canEdit($schedule) ? PmScheduleResource::getUrl('edit', ['record' => $schedule]) : null,
                ]);
        }

        return [
            'isMonth' => $isMonth,
            'today' => $today,
            'monthTitle' => JalaliCalendarRange::format($range->start, 'F Y'),
            'days' => $range->days(),
            'weekRows' => $isMonth ? $range->weekRows() : [],
            'events' => $orders->concat($pm)->sortBy('at')->groupBy(fn (array $event): string => $event['at']->toDateString()),
            'sections' => Section::where('factory_id', $factory->id)->orderBy('name')->pluck('name', 'id'),
            'assignees' => $this->assignees(),
            'unscheduledOrders' => WorkOrderResource::canViewAny() ? $this->dispatchOptions() : [],
        ];
    }
}
