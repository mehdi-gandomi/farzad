<?php

namespace App\Filament\Maintenance\Resources\WorkRequest;

use App\Filament\Maintenance\Resources\WorkRequest\Pages\CreateTechnicalServiceRequest;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\CreateWorkRequest;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\EditWorkRequest;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\ListWorkRequests;
use App\Filament\Maintenance\Resources\WorkRequest\Schemas\WorkRequestForm;
use App\Filament\Maintenance\Resources\WorkRequest\Tables\WorkRequestTable;
use App\Models\WorkRequest;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkRequestResource extends Resource
{
    protected static ?string $model = WorkRequest::class;

    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    public static function getNavigationGroup(): ?string
    {
        return 'نت و تعمیرات';
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getModelLabel(): string
    {
        return 'درخواست تعمیر';
    }

    public static function getPluralModelLabel(): string
    {
        return 'درخواست‌های تعمیر';
    }

    public static function getNavigationLabel(): string
    {
        return 'درخواست‌های تعمیر';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('factory_id', Filament::getTenant()?->id);
    }

    public static function form(Schema $schema): Schema
    {
        return WorkRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkRequestTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkRequests::route('/'),
            'create' => CreateWorkRequest::route('/create'),
            'technical-service' => CreateTechnicalServiceRequest::route('/technical-service'),
            'edit' => EditWorkRequest::route('/{record}/edit'),
        ];
    }
}
