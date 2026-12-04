<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Pages;

use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateWorkOrder extends CreateRecord
{
    protected static string $resource = WorkOrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $request = WorkOrderResource::availableWorkRequests()->lockForUpdate()->find($data['work_request_id']);

            if ($request === null) {
                throw ValidationException::withMessages(['data.work_request_id' => 'این درخواست دیگر برای ایجاد دستور کار در دسترس نیست.']);
            }

            $order = $request->workOrder()->create($data);
            $order->addAttachmentPaths(array_filter([...(array) ($data['new_attachments'] ?? []), $data['camera_photo'] ?? null]));

            return $order;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
