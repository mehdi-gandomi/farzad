<?php

namespace App\Filament\Maintenance\Pages;

use App\Filament\Maintenance\Widgets\EquipmentParetoChartWidget;
use App\Filament\Maintenance\Widgets\MaintenanceBacklogWidget;
use App\Filament\Maintenance\Widgets\ReliabilityKpiOverviewWidget;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;

class MaintenanceReports extends Dashboard
{
    protected static string $routePath = '/reports';

    protected static ?string $title = 'گزارش و شاخص';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->hasWorkspacePermission('view_kpi_dashboard') ?? false;
    }

    public function getWidgets(): array
    {
        return [ReliabilityKpiOverviewWidget::class, MaintenanceBacklogWidget::class, EquipmentParetoChartWidget::class];
    }
}
