<?php

namespace App\Filament\Maintenance\Resources\Suppliers\Pages;

use App\Filament\Maintenance\Resources\Suppliers\SupplierResource;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;

class ManageSuppliers extends ManageRecords
{
    protected static string $resource = SupplierResource::class;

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
