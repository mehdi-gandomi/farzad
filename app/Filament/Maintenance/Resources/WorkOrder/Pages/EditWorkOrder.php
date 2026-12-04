<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Pages;

use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditWorkOrder extends EditRecord
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            abort_unless(WorkOrderResource::canEdit($record), 403);
            $record->addAttachmentPaths(array_filter([...(array) ($data['new_attachments'] ?? []), $data['camera_photo'] ?? null]));

            return parent::handleRecordUpdate($record, $data);
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
