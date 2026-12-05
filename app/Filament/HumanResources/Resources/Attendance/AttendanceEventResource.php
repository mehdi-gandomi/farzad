<?php

namespace App\Filament\HumanResources\Resources\Attendance;

use App\Filament\HumanResources\Resources\Attendance\Pages\ListAttendanceEvents;
use App\Models\AttendanceDevice;
use App\Models\AttendanceEvent;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendanceEventResource extends AttendanceResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $model = AttendanceEvent::class;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('attendance.event');
    }

    public static function getPluralModelLabel(): string
    {
        return __('attendance.events');
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['device', 'employee']))->columns([
            TextColumn::make('employee.name')->label(__('attendance.employee'))->searchable(),
            TextColumn::make('employee.personnel_number')->label(__('attendance.personnel_number'))->searchable(),
            TextColumn::make('device.name')->label(__('attendance.device'))->searchable(),
            TextColumn::make('occurred_at')->label(__('attendance.occurred_local'))->sortable()
                ->formatStateUsing(fn (AttendanceEvent $record): string => CarbonImmutable::parse($record->getRawOriginal('occurred_at'), 'UTC')
                    ->setTimezone($record->device->timezone)->format('Y/m/d H:i:s P'))
                ->description(fn (AttendanceEvent $record): string => $record->getRawOriginal('occurred_at').' UTC'),
            TextColumn::make('direction')->label(__('attendance.direction'))->badge()
                ->formatStateUsing(fn (string $state): string => __('attendance.directions.'.$state)),
            TextColumn::make('source_event_id')->label(__('attendance.source_event_id'))->searchable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('attendance_device_id')->label(__('attendance.device'))
                ->options(fn (): array => AttendanceDevice::query()->where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
            SelectFilter::make('direction')->label(__('attendance.direction'))->options(__('attendance.directions')),
        ])->defaultSort('occurred_at', 'desc')
            ->emptyStateHeading(__('attendance.no_events'))
            ->emptyStateDescription(__('attendance.integration_pending'));
    }

    public static function getPages(): array
    {
        return ['index' => ListAttendanceEvents::route('/')];
    }
}
