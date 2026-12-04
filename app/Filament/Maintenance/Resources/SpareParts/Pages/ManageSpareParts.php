<?php

namespace App\Filament\Maintenance\Resources\SpareParts\Pages;

use App\Filament\Maintenance\Resources\SpareParts\SparePartResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageSpareParts extends ManageRecords
{
    protected static string $resource = SparePartResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => [
                ...$data,
                'factory_id' => Filament::getTenant()->getKey(),
            ]),
        ];
    }
}
