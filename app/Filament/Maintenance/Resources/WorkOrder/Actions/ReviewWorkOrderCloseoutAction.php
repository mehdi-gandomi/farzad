<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\Actions;

use App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderCloseout;
use App\Services\Cmms\WorkOrderCloseoutService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;

class ReviewWorkOrderCloseoutAction
{
    public static function make(): Action
    {
        return Action::make('reviewWorkOrderCloseout')
            ->label(__('closeout.review'))->icon('heroicon-o-check-badge')
            ->authorize(fn (WorkOrder $record): bool => app(WorkOrderCloseoutService::class)->canReview($record, Filament::auth()->user()))
            ->schema([
                TextEntry::make('summary')->label(__('closeout.report'))->state(fn (WorkOrder $record): array => self::summary($record))
                    ->listWithLineBreaks(),
                Hidden::make('revision_id')->default(fn (WorkOrder $record) => $record->latestCloseout?->id)->required(),
                Hidden::make('step')->default(fn (WorkOrder $record) => $record->latestCloseout?->state)->required(),
                Select::make('decision')->label(__('closeout.decision'))
                    ->options(['approved' => __('closeout.approved'), 'returned' => __('closeout.returned')])->live()->required(),
                Textarea::make('reason')->label(__('closeout.reason'))->maxLength(2000)
                    ->required(fn (Get $get): bool => $get('decision') === 'returned'),
            ])
            ->action(fn (WorkOrder $record, array $data) => app(WorkOrderCloseoutService::class)->decide(
                $record, Filament::auth()->user(), (int) $data['revision_id'], $data['step'], $data['decision'], $data['reason'] ?? null,
            ));
    }

    public static function history(): Action
    {
        return Action::make('workOrderCloseoutHistory')
            ->label(__('closeout.history'))->icon('heroicon-o-clipboard-document-list')
            ->authorize(fn (WorkOrder $record): bool => WorkOrderResource::canView($record))
            ->visible(fn (WorkOrder $record): bool => $record->latestCloseout !== null)
            ->modalSubmitAction(false)
            ->schema([
                TextEntry::make('decisions')->label(__('closeout.history'))->listWithLineBreaks()
                    ->state(fn (WorkOrder $record): array => $record->closeouts()->with('decisions')->latest('id')->get()
                        ->flatMap(fn (WorkOrderCloseout $closeout): array => [
                            '#'.$closeout->id.' · '.$closeout->submitter_name.' · '.$closeout->created_at->format('Y/m/d H:i'),
                            ...$closeout->decisions->map(fn ($entry): string => implode(' · ', array_filter([
                                __('closeout.'.$entry->step), __('closeout.'.$entry->decision), $entry->reviewer_name,
                                $entry->created_at->format('Y/m/d H:i'), $entry->reason,
                            ])))->all(),
                        ])->all()),
            ]);
    }

    private static function summary(WorkOrder $order): array
    {
        $report = $order->latestCloseout?->report ?? [];
        $values = $report['attributes'] ?? [];

        return array_values(array_filter([
            $order->latestCloseout?->submitter_name,
            $values['work_description'] ?? null,
            implode(' · ', array_filter([$values['start_time'] ?? null, $values['end_time'] ?? null])),
            ...($values['completed_tasks'] ?? []),
            ...array_map(fn (array $part): string => $part['part_name'].' × '.($part['quantity'] ?? 1), $report['parts'] ?? []),
        ]));
    }
}
