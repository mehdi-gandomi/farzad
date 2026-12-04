<?php

namespace App\Filament\Maintenance\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Str;

class MaintenanceGuide extends Page
{
    protected static ?string $title = 'راهنمای سامانه';

    protected static ?string $navigationLabel = 'راهنمای سامانه';

    protected function getViewData(): array
    {
        return ['guide' => Str::markdown(
            file_get_contents(base_path('MAINTENANCE-GUIDE.md')),
            ['html_input' => 'strip', 'allow_unsafe_links' => false],
        )];
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'راهنما';

    protected string $view = 'filament.maintenance.pages.maintenance-guide';
}
