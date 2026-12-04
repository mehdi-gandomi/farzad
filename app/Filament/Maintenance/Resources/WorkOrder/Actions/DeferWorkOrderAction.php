<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Actions;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\Shift\ShiftResource;
use App\Models\Shift;
use App\Models\WorkOrder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\DB;

class DeferWorkOrderAction
{
    public static function make(): Action
    {
        return Action::make('deferWorkOrder')
            ->label(__('موکول به شیفت بعد'))
            ->authorize(fn (WorkOrder $record): bool => self::canDefer($record))
            ->schema([
                QuickAddSelect::make('shift_id')->createFromResource(ShiftResource::class)->label(__('شیفت مقصد'))->required()
                    ->options(fn (WorkOrder $record): array => Shift::query()
                        ->where('factory_id', $record->workRequest->factory_id)
                        ->orderBy('start_time')->pluck('name', 'id')->all()),
                Textarea::make('defer_note')->label(__('توضیح تعویق')),
            ])
            ->action(function (WorkOrder $record, array $data): void {
                DB::transaction(function () use ($record, $data): void {
                    $order = WorkOrder::query()->lockForUpdate()->findOrFail($record->getKey());
                    abort_unless(self::canDefer($order), 403);
                    $shift = Shift::query()->where('factory_id', $order->workRequest->factory_id)
                        ->findOrFail($data['shift_id']);

                    $order->update([
                        'status' => 'deferred',
                        'deferred_to_shift_id' => $shift->id,
                        'defer_note' => $data['defer_note'] ?? null,
                    ]);
                });
            });
    }

    private static function canDefer(WorkOrder $order): bool
    {
        $user = Filament::auth()->user();
        $request = $order->workRequest;

        return in_array($order->status, ['pending', 'in_progress'], true)
            && ! $order->latestCloseout?->awaitingReview()
            && $request?->section_id !== null
            && $request->section_id === $user?->sectionIdForFactory(Filament::getTenant())
            && $request->factory_id === Filament::getTenant()?->getKey()
            && $user->hasWorkspaceRole('section_manager')
            && $user->hasWorkspacePermission('defer_work_order');
    }
}
