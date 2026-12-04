<?php

namespace App\Filament\Maintenance\Widgets;

use App\Filament\Maintenance\Pages\MaintenanceReports;
use App\Services\Cmms\ReliabilityCalculatorService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class EquipmentParetoChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return MaintenanceReports::canAccess();
    }

    public function getHeading(): string
    {
        return 'پارتو تجهیزات پرخرابی (90 روز اخیر)';
    }

    protected function getData(): array
    {
        $service = app(ReliabilityCalculatorService::class);
        $factory = Filament::getTenant();
        $paretoData = $service->getParetoTopEquipment(
            limit: 10,
            startDate: Carbon::now()->subDays(90),
            endDate: Carbon::now(),
            factoryId: $factory?->id
        );

        $labels = $paretoData->pluck('code')
            ->map(fn ($code, $i) => $code ?: ('تجهیز '.($i + 1)))
            ->toArray();
        $dataset = $paretoData->pluck('total_downtime_hours')
            ->map(fn ($v) => round((float) $v, 1))
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'ساعت توقف',
                    'data' => $dataset,
                    'backgroundColor' => array_fill(0, count($dataset), '#ef4444'),
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
