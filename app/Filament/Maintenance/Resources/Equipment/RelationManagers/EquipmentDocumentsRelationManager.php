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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EquipmentDocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('maintenance_records.archive');
    }

    public function form(Schema $schema): Schema
    {
        $types = ['schematic', 'datasheet', 'wbs_tree', 'spare_parts_list', 'pm_plan', 'emergency_repair_log', 'catalogue',
            'electrical_docs', 'mechanical_docs', 'plc_docs', 'pm_checklist_daily', 'pm_checklist_monthly', 'pm_checklist_annual',
            'operator_cleaning_sop', 'operator_lubrication_sop', 'operator_inspection_sop', 'maintenance_sop', 'other'];

        return $schema->components([
            Select::make('document_type')->label(__('maintenance_records.document_type'))->required()
                ->options(array_combine($types, array_map(EquipmentDocument::documentTypeLabel(...), $types)))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('equipment_id', $this->getOwnerRecord()->getKey())),
            TextInput::make('title')->label(__('maintenance_records.title'))->required()->maxLength(255),
            FileUpload::make('path')->label(__('maintenance_records.file'))->disk('local')->visibility('private')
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
            ->modelLabel(__('maintenance_records.document'))
            ->pluralModelLabel(__('maintenance_records.documents'))
            ->emptyStateHeading(fn (): string => filled($this->getTableSearch())
                ? __('maintenance_records.no_document_matches')
                : __('maintenance_records.no_documents'))
            ->emptyStateDescription(fn (Table $table): ?string => blank($this->getTableSearch())
                && ! $table->isReadOnly()
                && EquipmentResource::canEdit($this->getOwnerRecord())
                    ? __('maintenance_records.add_first_document')
                    : null)
            ->columns([
                TextColumn::make('title')->label(__('maintenance_records.title'))->searchable(),
                TextColumn::make('document_type')->label(__('maintenance_records.document_type'))
                    ->formatStateUsing(fn (string $state): string => EquipmentDocument::documentTypeLabel($state)),
                TextColumn::make('uploader.name')->label(__('maintenance_records.uploaded_by'))->placeholder('—'),
                TextColumn::make('created_at')->label(__('maintenance_records.uploaded_at'))->jalaliDateTime('Y/m/d H:i')->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->authorize(fn (): bool => EquipmentResource::canEdit($this->getOwnerRecord()))
                    ->mutateFormDataUsing(fn (array $data): array => [...$data, 'status' => 'available', 'uploaded_by' => Filament::auth()->id()]),
            ])
            ->recordActions([
                EditAction::make()->authorize(fn (): bool => EquipmentResource::canEdit($this->getOwnerRecord())),
                Action::make('download')->label(__('maintenance_records.download'))
                    ->authorize(fn (EquipmentDocument $record): bool => EquipmentResource::canView($this->getOwnerRecord())
                        && $record->path !== null && dirname($record->path) === $this->documentDirectory())
                    ->action(fn (EquipmentDocument $record) => Storage::disk('local')->download($record->path)),
            ]);
    }
}
