<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Pages;

use App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkRequest extends CreateRecord
{
    protected static string $resource = WorkRequestResource::class;

    protected static ?string $title = 'ثبت گزارش خرابی';

    /** پیش‌پر کردن factory_id از tenant جاری */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['factory_id'] = Filament::getTenant()?->id;
        $data['requested_by'] = auth()->id();
        $data['request_type'] = 'breakdown';

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
