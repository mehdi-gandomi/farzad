<?php

namespace App\Filament\Maintenance\Resources\Equipment\Tables;

use App\Filament\Maintenance\Resources\Equipment\Actions\PrintAssetQrCardAction;
use App\Models\Equipment;
use App\Models\EquipmentFamily;
use App\Models\Location;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('کد دستگاه')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('equipmentFamily.name')
                    ->label('خانواده تجهیز')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('location.name')
                    ->label('محل استقرار')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('serial_number')->label('شماره سریال')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('manufacturer')->label('سازنده')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('model_number')->label('مدل')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('barcode')->label('بارکد')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('installation_date')->label('تاریخ نصب')->jalaliDate('Y/m/d')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('warranty_expires_on')->label('پایان گارانتی')->jalaliDate('Y/m/d')->sortable()->placeholder('—'),
                TextColumn::make('location.floor_plan_path')->label('نقشه مکان')->placeholder('—')
                    ->formatStateUsing(fn (): string => 'مشاهده نقشه')
                    ->url(fn (Equipment $record): ?string => $record->location?->factory_id === Filament::getTenant()?->getKey()
                        && $record->location?->floor_plan_path
                        ? Storage::disk('local')->temporaryUrl($record->location->floor_plan_path, now()->addMinutes(5))
                        : null, shouldOpenInNewTab: true),

                BadgeColumn::make('criticality.criticality_rank')
                    ->label('اهمیت')
                    ->colors([
                        'danger' => 'A',
                        'warning' => 'B',
                        'success' => 'C',
                    ])
                    ->placeholder('—'),
            ])
            ->filters([
                Filter::make('expired_warranty')->label('گارانتی منقضی')
                    ->query(fn (Builder $query): Builder => $query->where('warranty_expires_on', '<', today()->toDateString())),
                SelectFilter::make('equipment_family_id')->label('خانواده تجهیز')
                    ->options(fn (): array => EquipmentFamily::orderBy('name')->pluck('name', 'id')->all())->searchable(),
                SelectFilter::make('location_id')->label('محل استقرار')
                    ->options(fn (): array => Location::where('factory_id', Filament::getTenant()?->getKey())
                        ->orderBy('name')->pluck('name', 'id')->all())->searchable(),
            ])
            ->recordActions([
                PrintAssetQrCardAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
