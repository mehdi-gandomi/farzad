<?php

namespace App\Filament\Maintenance\Resources\EquipmentMeters\Pages;

use App\Filament\Maintenance\Resources\EquipmentMeters\EquipmentMeterResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ManageEquipmentMeters extends ListRecords
{
    protected static string $resource = EquipmentMeterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => [
                ...$data,
                'factory_id' => Filament::getTenant()?->getKey(),
            ]),
        ];
    }
}
