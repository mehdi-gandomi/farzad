<?php

namespace App\Filament\Maintenance\Resources\Equipment\Pages;

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('همهٔ تجهیزات'),
            'ranked' => Tab::make('رتبه‌بندی‌شده')->modifyQueryUsing(fn (Builder $query) => $query->whereHas('criticality')),
        ];

        foreach (['A', 'B', 'C'] as $priority) {
            $tabs[$priority] = Tab::make('اولویت '.$priority)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('criticality',
                    fn (Builder $assessments) => $assessments->where('criticality_rank', $priority)));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
