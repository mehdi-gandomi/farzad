<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\RelationManagers;

use App\Models\PartRequest;
use App\Models\SparePart;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PartRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'partRequests';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('maintenance_records.part_requests');
    }

    public function table(Table $table): Table
    {
        /** @var WorkOrder $order */
        $order = $this->getOwnerRecord();

        return $table
            ->modelLabel(__('maintenance_records.part_request'))
            ->pluralModelLabel(__('maintenance_records.part_requests'))
            ->emptyStateHeading(__('maintenance_records.no_part_requests'))
            ->columns([
                TextColumn::make('part_name')->label('قطعه'),
                TextColumn::make('part_code')->label('کد درخواستی')->placeholder('—'),
                TextColumn::make('requester.name')->label('درخواست‌کننده')->placeholder('—'),
                TextColumn::make('quantity')->label('تعداد'),
                TextColumn::make('status')->label('وضعیت')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'در انتظار',
                        'approved' => 'تأیید شده',
                        'rejected' => 'رد شده',
                        'fulfilled' => 'تحویل شده',
                        default => $state,
                    }),
                TextColumn::make('sparePart.code')->label(__('interface.warehouse_part_code'))->placeholder('—'),
                TextColumn::make('warehouse_name')->label(__('warehouse.name'))
                    ->state(fn (PartRequest $record): ?string => $record->spare_part_id === null ? null : ($record->warehouse?->name ?? __('warehouse.main')))->placeholder('—'),
                TextColumn::make('received_at')->label('زمان تحویل')->jalaliDateTime('Y/m/d H:i')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('processPartRequest')->label('رسیدگی انبار')
                    ->authorize(fn (): bool => self::canProcess($order))
                    ->visible(fn (PartRequest $record): bool => in_array($record->status, ['pending', 'approved'], true))
                    ->schema(fn (PartRequest $record): array => [
                        Select::make('decision')->label('تصمیم')
                            ->options($record->status === 'approved'
                                ? ['fulfilled' => __('interface.issue_release'), 'rejected' => __('interface.cancel_release')]
                                : ['approved' => __('interface.approve_reserve'), 'rejected' => __('interface.reject_request')])
                            ->required()->live(),
                        Select::make('spare_part_id')->label(__('interface.warehouse_part'))->searchable()
                            ->options(fn (): array => SparePart::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all())
                            ->visible(fn (Get $get): bool => $get('decision') === 'approved'
                                || ($get('decision') === 'fulfilled' && $record->spare_part_id === null))
                            ->required(),
                        Select::make('warehouse_id')->label(__('warehouse.name'))->searchable()->default(0)
                            ->options(fn (): array => Warehouse::options())
                            ->visible(fn (Get $get): bool => $get('decision') === 'approved'),
                        TextInput::make('issued_quantity')->label(__('interface.issued_quantity'))->integer()
                            ->minValue(1)->maxValue($record->quantity)->default($record->quantity)
                            ->visible(fn (Get $get): bool => $get('decision') === 'fulfilled')->required(),
                    ])
                    ->action(function (PartRequest $record, array $data, Action $action) use ($order): void {
                        abort_unless(self::canProcess($order), 403);

                        try {
                            DB::transaction(function () use ($record, $data, $order): void {
                                $decision = $data['decision'];
                                $partId = $record->spare_part_id ?? ($data['spare_part_id'] ?? null);
                                $part = $partId === null ? null : SparePart::where('factory_id', $order->workRequest->factory_id)
                                    ->lockForUpdate()->findOrFail($partId);
                                $request = $order->partRequests()->lockForUpdate()->findOrFail($record->getKey());
                                abort_unless($request->status === $record->status && $request->spare_part_id === $record->spare_part_id
                                    && $request->warehouse_id === $record->warehouse_id, 409);

                                if ($decision === 'rejected') {
                                    abort_unless(in_array($request->status, ['pending', 'approved'], true), 409);
                                    $request->update(['status' => 'rejected']);

                                    return;
                                }

                                abort_unless($part !== null, 422);
                                if ($decision === 'approved') {
                                    abort_unless($request->status === 'pending', 409);
                                    $warehouseId = Warehouse::selected($data['warehouse_id'] ?? null);
                                    if ($request->quantity > $part->availableQuantityAt($warehouseId, currentRead: true)) {
                                        throw ValidationException::withMessages(['spare_part_id' => __('interface.insufficient_reservable_stock')]);
                                    }
                                    $request->update(['status' => 'approved', 'spare_part_id' => $part->id, 'warehouse_id' => $warehouseId]);

                                    return;
                                }

                                abort_unless($decision === 'fulfilled' && $request->status === 'approved', 409);
                                $issued = (int) $data['issued_quantity'];
                                abort_unless($issued > 0 && $issued <= $request->quantity, 422);
                                // Release this reservation before issuing. Both changes roll back together on error.
                                $request->update(['status' => 'fulfilled', 'spare_part_id' => $part->id, 'received_at' => now()]);
                                $part->recordMovement(-$issued, Filament::auth()->user(), 'درخواست قطعه #'.$request->id, $request->warehouse_id);
                            }, attempts: 3);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->validator->errors()->first())->send();
                            $action->halt();
                        }
                    }),
            ])
            ->headerActions([
                Action::make('requestPart')
                    ->label('درخواست قطعه')
                    ->authorize(fn (): bool => Gate::allows('create', [PartRequest::class, $order]))
                    ->schema([
                        TextInput::make('part_name')->label('نام قطعه')->maxLength(255)->required(),
                        TextInput::make('part_code')->label('کد قطعه')->maxLength(255),
                        TextInput::make('specifications')->label('مشخصات فنی')->maxLength(255),
                        TextInput::make('quantity')->label('تعداد')->integer()->minValue(1)->maxValue(2147483647)->default(1)->required(),
                        Textarea::make('justification')->label('دلیل درخواست'),
                    ])
                    ->action(function (array $data) use ($order): void {
                        Gate::authorize('create', [PartRequest::class, $order]);

                        $order->partRequests()->create([
                            ...$data,
                            'section_id' => $order->workRequest->section_id,
                            'requested_by' => Filament::auth()->id(),
                        ]);
                    }),
            ]);
    }

    private static function canProcess(WorkOrder $order): bool
    {
        return $order->workRequest?->factory_id === Filament::getTenant()?->getKey()
            && (Filament::auth()->user()?->hasWorkspacePermission('manage_inventory') ?? false);
    }
}
