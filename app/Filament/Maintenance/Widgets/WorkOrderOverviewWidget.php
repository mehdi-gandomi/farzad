<?php

namespace App\Filament\Maintenance\Widgets;

use App\Filament\Maintenance\Resources\WorkOrder\Pages\ListWorkOrders;
use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WorkOrderOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $tenant = Filament::getTenant();
        $orders = WorkOrderResource::scopeEloquentQueryToTenant(WorkOrderResource::getEloquentQuery(), $tenant);
        $stats = [];

        foreach (ListWorkOrders::overviewTabs() as $tab => $label) {
            $stats[] = Stat::make($label, ListWorkOrders::applyOverviewFilter(clone $orders, $tab)->count())
                ->url(WorkOrderResource::getUrl('index', ['tab' => $tab], tenant: $tenant));
        }

        return $stats;
    }
}
