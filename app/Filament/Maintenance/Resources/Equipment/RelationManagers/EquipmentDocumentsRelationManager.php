<?php

namespace App\Filament\Maintenance\Resources\Equipment\RelationManagers;

use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Models\EquipmentDocument;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class EquipmentDocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'آرشیو فنی';

    public function form(Schema $schema): Schema
    {
        $types = ['schematic', 'datasheet', 'wbs_tree', 'spare_parts_list', 'pm_plan', 'emergency_repair_log', 'catalogue',
            'electrical_docs', 'mechanical_docs', 'plc_docs', 'pm_checklist_daily', 'pm_checklist_monthly', 'pm_checklist_annual',
            'operator_cleaning_sop', 'operator_lubrication_sop', 'operator_inspection_sop', 'maintenance_sop', 'other'];

        return $schema->components([
            Select::make('document_type')->label('نوع مدرک')->required()
                ->options(array_combine($types, array_map(EquipmentDocument::documentTypeLabel(...), $types)))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('equipment_id', $this->getOwnerRecord()->getKey())),
            TextInput::make('title')->label('عنوان')->required()->maxLength(255),
            FileUpload::make('path')->label('فایل')->disk('local')->visibility('private')
                ->directory($this->documentDirectory())->preventFilePathTampering()
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(20480)->required(),
        ]);
    }

    private function documentDirectory(): string
    {
        return 'equipment-documents/'.$this->getOwnerRecord()->getKey();
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable(),
                TextColumn::make('document_type')->label('نوع')->formatStateUsing(EquipmentDocument::documentTypeLabel(...)),
                TextColumn::make('uploader.name')->label('بارگذاری‌کننده')->placeholder('—'),
                TextColumn::make('created_at')->label('تاریخ بارگذاری')->jalaliDateTime('Y/m/d H:i')->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->authorize(fn (): bool => EquipmentResource::canEdit($this->getOwnerRecord()))
                    ->mutateFormDataUsing(fn (array $data): array => [...$data, 'status' => 'available', 'uploaded_by' => Filament::auth()->id()]),
            ])
            ->recordActions([
                EditAction::make()->authorize(fn (): bool => EquipmentResource::canEdit($this->getOwnerRecord())),
                Action::make('download')->label('دریافت فایل')
                    ->authorize(fn (EquipmentDocument $record): bool => EquipmentResource::canView($this->getOwnerRecord())
                        && $record->path !== null && dirname($record->path) === $this->documentDirectory())
                    ->action(fn (EquipmentDocument $record) => Storage::disk('local')->download($record->path)),
            ]);
    }
}
