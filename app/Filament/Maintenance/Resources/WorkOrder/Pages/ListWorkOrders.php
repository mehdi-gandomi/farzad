<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Pages;

use App\Filament\Maintenance\Resources\WorkOrder\Tables\WorkOrderTable;
use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListWorkOrders extends ListRecords
{
    protected static string $resource = WorkOrderResource::class;

    public function getTabs(): array
    {
        $user = Filament::auth()->user();
        $tabs = [
            'all' => Tab::make(__('همه')),
            'mine' => Tab::make(__('کارهای من'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('assigned_to', $user?->getAuthIdentifier())),
        ];

        foreach (static::overviewTabs() as $key => $label) {
            $tabs[$key] = Tab::make($label)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::applyOverviewFilter($query, $key));
        }

        return $tabs;
    }

    public static function overviewTabs(): array
    {
        $tabs = [
            'open' => __('باز'),
            'in_progress' => __('در حال انجام'),
            'waiting' => __('لیست انتظار'),
            'overdue' => __('دارای تأخیر'),
        ];

        if (! Filament::auth()->user()?->hasWorkspaceRole('section_manager', 'maintenance_planner', 'maintenance_admin')) {
            unset($tabs['waiting']);
        }

        return $tabs;
    }

    public static function applyOverviewFilter(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'open' => $query->where('status', 'pending'),
            'in_progress' => $query->where('status', 'in_progress'),
            'waiting' => $query->where('status', 'deferred'),
            'overdue' => $query->whereIn('status', ['pending', 'in_progress', 'deferred'])
                ->where('planned_start', '<', now()),
            default => $query,
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('دستور کار جدید'),
            Action::make('saveWorkView')->label('ذخیره نمای شخصی')
                ->schema([TextInput::make('name')->label('نام نما')->required()->maxLength(80)])
                ->action(function (array $data): void {
                    $this->personalViews()->upsert([
                        'user_id' => Filament::auth()->id(),
                        'factory_id' => Filament::getTenant()->getKey(),
                        'name' => trim($data['name']),
                        'configuration' => json_encode([
                            'tab' => $this->activeTab,
                            'filters' => $this->tableFilters,
                            'search' => $this->tableSearch,
                            'sort' => $this->tableSort,
                            'columns' => $this->tableColumns,
                        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
                    ], ['factory_id', 'user_id', 'name'], ['configuration']);

                    Notification::make()->title('نمای شخصی ذخیره شد.')->success()->send();
                }),
            Action::make('openWorkView')->label('باز کردن نمای شخصی')
                ->schema([Select::make('view')->label('نما')->options(fn (): array => $this->personalViews()
                    ->orderBy('name')->pluck('name', 'id')->all())->searchable()->required()])
                ->action(function (array $data): void {
                    $view = $this->personalViews()->where('id', $data['view'])->first();
                    abort_if($view === null, 404);
                    $configuration = json_decode($view->configuration, true, flags: JSON_THROW_ON_ERROR);
                    $this->activeTab = array_key_exists($configuration['tab'] ?? '', $this->getTabs())
                        ? $configuration['tab']
                        : 'all';
                    $this->tableFilters = $configuration['filters'];
                    $this->tableSort = $configuration['sort'];
                    $this->tableSearch = $configuration['search'];
                    $this->setTableColumns($configuration['columns']);
                    $this->tableDeferredFilters = $this->tableFilters;
                    $this->resetPage();
                }),
            Action::make('exportWorkOrders')->label('خروجی CSV دستورکارها')
                ->action(fn (): StreamedResponse => $this->exportWorkOrders()),
        ];
    }

    private function personalViews(): QueryBuilder
    {
        return DB::table('maintenance_work_views')
            ->where('factory_id', Filament::getTenant()->getKey())
            ->where('user_id', Filament::auth()->id());
    }

    private function exportWorkOrders(): StreamedResponse
    {
        $orders = $this->getFilteredSortedTableQuery()->with(['workRequest.equipment', 'assignee']);

        return response()->streamDownload(function () use ($orders): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['شماره', 'تجهیز', 'وضعیت', 'فوریت', 'مسئول'], escape: '');

            foreach ($orders->lazy() as $order) {
                $fields = [
                    $order->id,
                    $order->workRequest?->equipment?->name,
                    WorkOrderTable::STATUSES[$order->status] ?? $order->status,
                    WorkOrderTable::PRIORITIES[$order->workRequest?->priority] ?? '',
                    $order->assignee?->name,
                ];
                fputcsv($stream, array_map(function ($value): string {
                    $value = (string) $value;

                    return preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value) ? "'".$value : $value;
                }, $fields), escape: '');
            }

            fclose($stream);
        }, 'دستورکارها.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
