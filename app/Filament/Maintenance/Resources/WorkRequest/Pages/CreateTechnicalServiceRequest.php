<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Pages;

use Filament\Facades\Filament;

class CreateTechnicalServiceRequest extends CreateWorkRequest
{
    protected static ?string $title = 'ثبت درخواست خدمات فنی';

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return ($user?->managesMaintenanceSection($user->sectionIdForFactory(Filament::getTenant())) ?? false)
            && $user->hasWorkspacePermission('review_work_request');
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->authorizeAccess();

        return [...parent::mutateFormDataBeforeCreate($data),
            'request_type' => 'service',
            'reported_section_id' => Filament::auth()->user()->sectionIdForFactory(Filament::getTenant()),
        ];
    }
}
