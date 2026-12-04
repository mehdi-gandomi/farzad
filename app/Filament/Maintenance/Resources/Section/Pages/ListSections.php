<?php

namespace App\Filament\Maintenance\Resources\Section\Pages;

use App\Filament\Maintenance\Resources\Section\SectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSections extends ListRecords
{
    protected static string $resource = SectionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
