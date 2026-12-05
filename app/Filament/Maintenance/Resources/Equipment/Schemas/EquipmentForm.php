<?php

namespace App\Filament\Maintenance\Resources\Equipment\Schemas;

use App\Filament\Maintenance\MaintenanceUpload;
use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource;
use App\Filament\Maintenance\Resources\Location\LocationResource;
use App\Models\Equipment;
use App\Models\EquipmentFamily;
use App\Models\Location;
use App\Models\Section;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class EquipmentForm
{
    public static function configure(Schema $schema, bool $requireFamily = false): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255),

                Select::make('coding_type')
                    ->label(__('equipment-coding.type'))
                    ->options(fn (): array => DB::table('equipment_type_codes')->orderBy('name_fa')
                        ->get()->mapWithKeys(fn (object $type): array => [$type->code => ($type->name_fa ?? $type->name).' — '.$type->code])->all())
                    ->required(fn (Get $get): bool => filled($get('coding_section')))
                    ->visible(fn (string $operation): bool => $operation !== 'edit')
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(self::suggestCode(...)),

                Select::make('coding_section')
                    ->label(__('equipment-coding.unit'))
                    ->options(fn (): array => Section::query()->where('factory_id', Filament::getTenant()?->id)
                        ->orderBy('name')->get()
                        ->filter(fn (Section $section): bool => Equipment::unitCode($section->code) !== null)
                        ->mapWithKeys(fn (Section $section): array => [$section->id => $section->name.' — '.Equipment::unitCode($section->code)])
                        ->all())
                    ->required(fn (Get $get): bool => filled($get('coding_type')))
                    ->visible(fn (string $operation): bool => $operation !== 'edit')
                    ->helperText(__('equipment-coding.unit_hint'))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(self::suggestCode(...)),

                TextInput::make('code')
                    ->label(__('equipment-coding.code'))
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->unique(ignoreRecord: true)
                    ->rule('regex:'.Equipment::CODE_PATTERN, fn (?Equipment $record, mixed $state): bool => $record === null || $record->code !== $state)
                    ->validationMessages([
                        'regex' => __('equipment-coding.format'),
                        'unique' => __('equipment-coding.taken'),
                    ])
                    ->placeholder('01BM0301')
                    ->helperText(fn (Get $get): string => filled($get('coding_type')) && filled($get('coding_section'))
                        ? __('equipment-coding.suggested_hint')
                        : __('equipment-coding.manual_hint')),

                QuickAddSelect::make('equipment_family_id')->createFromResource(EquipmentFamilyResource::class)
                    ->label('خانواده تجهیز')
                    ->options(fn (): array => EquipmentFamily::orderBy('name')->pluck('name', 'id')->all())
                    ->required($requireFamily)
                    ->searchable(),

                QuickAddSelect::make('location_id')->createFromResource(LocationResource::class)
                    ->label('محل استقرار')
                    ->options(fn (): array => Location::where('factory_id', Filament::getTenant()?->id)
                        ->pluck('name', 'id')
                        ->toArray())
                    ->searchable(),

                TextInput::make('serial_number')
                    ->label('شماره سریال'),

                TextInput::make('manufacturer')->label('سازنده')->maxLength(255),
                TextInput::make('model_number')->label('مدل')->maxLength(255),
                TextInput::make('barcode')->label('بارکد')->maxLength(100),
                Textarea::make('description')->label('توضیحات')->columnSpanFull(),
                MaintenanceUpload::make('attachment_paths', 'عکس و فایل تجهیز', 'equipment'),

                DatePicker::make('installation_date')
                    ->label(__('interface.installation_date')),
                DatePicker::make('warranty_expires_on')
                    ->label(__('interface.warranty_expires_on')),
            ]);
    }

    private static function suggestCode(Get $get, Set $set): void
    {
        $type = $get('coding_type');
        $sectionId = $get('coding_section');

        if (filled($type) && filled($sectionId)) {
            $set('code', Equipment::suggestedCode(Filament::getTenant(), $type, $sectionId));
        }
    }
}
