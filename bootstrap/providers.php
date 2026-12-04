<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AutomationPanelProvider;
use App\Providers\Filament\HumanResourcesPanelProvider;
use App\Providers\Filament\MaintenancePanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    MaintenancePanelProvider::class,
    HumanResourcesPanelProvider::class,
    AutomationPanelProvider::class,
];
