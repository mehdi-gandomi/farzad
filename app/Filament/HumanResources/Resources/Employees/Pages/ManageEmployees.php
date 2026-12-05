<?php

namespace App\Filament\HumanResources\Resources\Employees\Pages;

use App\Filament\HumanResources\Resources\Employees\EmployeeResource;
use App\Services\HumanResources\CreateEmployee;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class ManageEmployees extends ManageRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->authorize(fn (): bool => CreateEmployee::authorized())
                ->createAnother(false)
                ->using(function (#[SensitiveParameter] array $data, CreateAction $action) {
                    try {
                        return app(CreateEmployee::class)->handle($data);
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
