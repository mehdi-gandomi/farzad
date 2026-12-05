<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\AdminImpersonate;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->getRecord()->is(Filament::auth()->user())) {
            unset($data['login_enabled']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            AdminImpersonate::make()->record($this->getRecord()),
            DeleteAction::make(),
        ];
    }
}
