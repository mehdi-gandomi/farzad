<?php

namespace App\Filament\HumanResources\Resources\Leave\Pages;

use App\Filament\HumanResources\Resources\Leave\LeaveRequestResource;
use App\Policies\LeaveRequestPolicy;
use App\Services\HumanResources\LeaveWorkflow;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;

class ListLeaveRequests extends ManageRecords
{
    protected static string $resource = LeaveRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('leave.submit'))->createAnother(false)
                ->authorize(fn (): bool => app(LeaveRequestPolicy::class)->create(Filament::auth()->user()))
                ->using(function (array $data, CreateAction $action) {
                    try {
                        return app(LeaveWorkflow::class)->submit($data);
                    } catch (ValidationException $exception) {
                        $path = 'mountedActions.'.$action->getNestingIndex().'.data.';
                        $errors = [];
                        foreach ($exception->errors() as $key => $messages) {
                            $errors[$path.$key] = $messages;
                        }
                        throw ValidationException::withMessages($errors);
                    }
                }),
        ];
    }
}
