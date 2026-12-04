<?php

namespace App\Filament\Maintenance\Resources\WorkOrder\RelationManagers;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\SpareParts\SparePartResource;
use App\Models\PartRequest;
use App\Models\SparePart;
use App\Models\WorkOrder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PartRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'partRequests';

    protected static ?string $title = 'درخواست‌های قطعه';

    public function table(Table $table): Table
    {
        /** @var WorkOrder $order */
        $order = $this->getOwnerRecord();

        return $table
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
                TextColumn::make('received_at')->label('زمان تحویل')->jalaliDateTime('Y/m/d H:i')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('processPartRequest')->label('رسیدگی انبار')
                    ->authorize(fn (): bool => self::canProcess($order))
                    ->visible(fn (PartRequest $record): bool => in_array($record->status, ['pending', 'approved'], true))
                    ->schema(fn (PartRequest $record): array => $record->status === 'approved' ? [
                        QuickAddSelect::make('spare_part_id')->createFromResource(SparePartResource::class)->label('قطعهٔ انبار')->searchable()->required()
                            ->default($record->spare_part_id)
                            ->options(fn (): array => SparePart::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
                    ] : [
                        Select::make('decision')->label('تصمیم')->options(['approved' => 'تأیید', 'rejected' => 'رد'])->required(),
                    ])
                    ->action(function (PartRequest $record, array $data, Action $action) use ($order): void {
                        abort_unless(self::canProcess($order), 403);

                        try {
                            DB::transaction(function () use ($record, $data, $order): void {
                                $request = $order->partRequests()->lockForUpdate()->findOrFail($record->getKey());

                                if ($request->status === 'pending' && in_array($data['decision'] ?? null, ['approved', 'rejected'], true)) {
                                    $request->update(['status' => $data['decision']]);

                                    return;
                                }

                                abort_unless($request->status === 'approved' && isset($data['spare_part_id']), 409);
                                $part = SparePart::where('factory_id', $order->workRequest->factory_id)->findOrFail($data['spare_part_id']);
                                $part->recordMovement(-$request->quantity, Filament::auth()->user(), 'درخواست قطعه #'.$request->id);
                                $request->update(['status' => 'fulfilled', 'spare_part_id' => $part->id, 'received_at' => now()]);
                            });
                        } catch (ValidationException) {
                            Notification::make()->danger()->title('موجودی قطعه برای تحویل کافی نیست.')->send();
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
