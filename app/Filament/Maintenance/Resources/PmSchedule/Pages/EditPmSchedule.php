<?php

namespace App\Filament\Maintenance\Resources\PmSchedule\Pages;

use App\Filament\Maintenance\Resources\PmSchedule\PmScheduleResource;
use App\Models\Equipment;
use App\Models\PmSchedule;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPmSchedule extends EditRecord
{
    protected static string $resource = PmScheduleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->frequency_type === 'meter_based') {
            unset($data['frequency_type'], $data['equipment_id'], $data['equipment_meter_id'], $data['meter_due_value'], $data['next_due_at']);

            return $data;
        }

        $data['equipment_family_id'] = Equipment::where('factory_id', $this->record->factory_id)
            ->findOrFail($data['equipment_id'])->equipment_family_id;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->occurrenceAction('skipOccurrence', 'رد کردن نوبت بدون دستور کار', 'نوبت به سررسید بعدی منتقل شد.',
                fn (PmSchedule $record, string $dueDate): bool => $record->skipOccurrence($dueDate)),
            $this->occurrenceAction('generateOccurrence', 'ایجاد دستور کار این نوبت', 'دستور کار PM ایجاد شد.',
                fn (PmSchedule $record): bool => $record->generateOccurrence(Filament::auth()->user())),
            Action::make('pauseSchedule')
                ->label('توقف برنامه')
                ->authorize($this->canManageSchedule(...))
                ->visible(fn (PmSchedule $record): bool => $record->is_active)
                ->requiresConfirmation()
                ->action(fn (PmSchedule $record) => $this->setScheduleActive($record, false)),
            Action::make('resumeSchedule')
                ->label('فعال‌سازی برنامه')
                ->authorize($this->canManageSchedule(...))
                ->visible(fn (PmSchedule $record): bool => ! $record->is_active
                    && ($record->frequency_type !== 'meter_based' || $record->meter_due_value !== null))
                ->requiresConfirmation()
                ->action(fn (PmSchedule $record) => $this->setScheduleActive($record, true)),
            DeleteAction::make(),
        ];
    }

    private function canManageSchedule(PmSchedule $record): bool
    {
        return PmScheduleResource::canEdit($record)
            && $record->factory_id === Filament::getTenant()?->getKey();
    }

    private function setScheduleActive(PmSchedule $record, bool $isActive): void
    {
        $record->update(['is_active' => $isActive]);
        $this->refreshFormData(['is_active']);
    }

    private function occurrenceAction(string $name, string $label, string $successMessage, \Closure $perform): Action
    {
        return Action::make($name)
            ->label($label)
            ->authorize($this->canManageSchedule(...))
            ->visible(fn (PmSchedule $record): bool => $record->is_active && $record->next_due_at !== null)
            ->requiresConfirmation()
            ->schema([
                Hidden::make('due_date')->required(),
                Hidden::make('recurrence')->required(),
            ])
            ->fillForm(fn (PmSchedule $record): array => [
                'due_date' => $record->next_due_at->toDateTimeString(),
                'recurrence' => $record->frequency_type.':'.$record->frequency_value,
            ])
            ->action(function (PmSchedule $record, array $data, Action $action) use ($perform, $successMessage): void {
                if ($data['due_date'] !== $record->next_due_at?->toDateTimeString()
                    || $data['recurrence'] !== $record->frequency_type.':'.$record->frequency_value
                    || ! $perform($record, $data['due_date'])) {
                    Notification::make()->title('برنامه تغییر کرده است. صفحه را دوباره بارگذاری کنید.')->warning()->send();
                    $action->halt();
                }

                $record->refresh();
                $this->refreshFormData(['next_due_at']);
                Notification::make()->title($successMessage)->success()->send();
            });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
