<?php

namespace App\Filament\Maintenance\Widgets;

use App\Filament\Maintenance\Pages\MaintenanceReports;
use App\Services\Cmms\ReliabilityCalculatorService;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReliabilityKpiOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return MaintenanceReports::canAccess();
    }

    protected function getStats(): array
    {
        $service = app(ReliabilityCalculatorService::class);
        $factory = Filament::getTenant();
        $averages = $factory
            ? $service->getFactoryAverages($factory->id)
            : ['avg_mtbf' => 0, 'avg_mttr' => 0, 'avg_availability' => 100];

        return [
            Stat::make('میانگین MTBF کارخانه (ساعت)', $averages['avg_mtbf'].' ساعت')
                ->description('میانگین زمان کارکرد بین دو توقف اضطراری')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('میانگین MTTR (ساعت تعمیر)', $averages['avg_mttr'].' ساعت')
                ->description('میانگین زمان رفع خرابی اضطراری')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('آمادگی خطوط تولید (Availability)', $averages['avg_availability'].'%')
                ->description('نسبت زمان در دسترس بودن تجهیزات')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color($averages['avg_availability'] >= 95 ? 'success' : 'warning'),
        ];
    }
}
