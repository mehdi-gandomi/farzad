<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Pages;

use App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWorkRequests extends ListRecords
{
    protected static string $resource = WorkRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('ثبت گزارش خرابی'),
            Action::make('technicalService')
                ->label('ثبت درخواست خدمات فنی')
                ->url(WorkRequestResource::getUrl('technical-service'))
                ->visible(fn (): bool => CreateTechnicalServiceRequest::canAccess()),
        ];
    }
}
