<?php

namespace App\Filament\Maintenance\Resources\Warehouses\Pages;

use App\Filament\Maintenance\Resources\Warehouses\WarehouseResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageWarehouses extends ManageRecords
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->mutateDataUsing(fn (array $data): array => [
            ...$data, 'factory_id' => Filament::getTenant()->getKey(),
        ])];
    }
}
