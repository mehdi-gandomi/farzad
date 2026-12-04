<?php

namespace App\Filament\Maintenance\Widgets;

use App\Filament\Maintenance\Pages\MaintenanceReports;
use App\Filament\Maintenance\Resources\WorkOrder\Tables\WorkOrderTable;
use App\Models\Factory;
use App\Models\WorkOrder;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class MaintenanceBacklogWidget extends Widget
{
    protected string $view = 'filament.maintenance.widgets.maintenance-backlog';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return MaintenanceReports::canAccess();
    }

    protected function getViewData(): array
    {
        abort_unless(self::canView(), 403);
        $factory = Filament::getTenant();
        $user = Filament::auth()->user();
        $orders = WorkOrder::query()
            ->join('work_requests', 'work_requests.id', '=', 'work_orders.work_request_id')
            ->where('work_requests.factory_id', $factory->getKey())
            ->whereIn('work_orders.status', ['pending', 'in_progress', 'deferred']);

        return [
            'factory' => $factory,
            'factories' => $user->getTenants(Filament::getCurrentPanel())
                ->filter(fn (Factory $item): bool => $user->hasWorkspacePermission('view_kpi_dashboard', $item))
                ->mapWithKeys(fn (Factory $item): array => [$item->name => MaintenanceReports::getUrl(tenant: $item)]),
            'groups' => [
                'وضعیت' => (clone $orders)->selectRaw('work_orders.status, COUNT(*) AS total')
                    ->groupBy('work_orders.status')->pluck('total', 'status')
                    ->mapWithKeys(fn ($count, string $status): array => [WorkOrderTable::STATUSES[$status] => $count]),
                'فوریت گزارش' => (clone $orders)->selectRaw('work_requests.priority, COUNT(*) AS total')
                    ->groupBy('work_requests.priority')->pluck('total', 'priority')
                    ->mapWithKeys(fn ($count, string $priority): array => [WorkOrderTable::PRIORITIES[$priority] ?? $priority => $count]),
                'مسئول اجرا' => (clone $orders)->leftJoin('users', 'users.id', '=', 'work_orders.assigned_to')
                    ->selectRaw('users.id AS assignee_id, users.name AS assignee_name, COUNT(*) AS total')
                    ->groupBy('users.id', 'users.name')->orderByDesc('total')->get()
                    ->mapWithKeys(fn ($row): array => [
                        $row->assignee_id ? $row->assignee_name.' (#'.$row->assignee_id.')' : 'بدون مسئول' => $row->total,
                    ]),
            ],
        ];
    }
}
