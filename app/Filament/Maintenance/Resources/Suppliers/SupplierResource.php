<?php

namespace App\Filament\Maintenance\Resources\Suppliers;

use App\Filament\Maintenance\Resources\Suppliers\Pages\ManageSuppliers;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $model = Supplier::class;

    protected static ?string $modelLabel = 'تأمین‌کننده';

    protected static ?string $pluralModelLabel = 'تأمین‌کنندگان';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('نام')->required()->maxLength(255),
            TextInput::make('phone')->label('تلفن')->tel()->maxLength(255),
            TextInput::make('email')->label('ایمیل')->email()->maxLength(255),
            TextInput::make('contact_name')->label('نام رابط')->maxLength(255),
            TextInput::make('website')->label('وب‌سایت')->url()->maxLength(255),
            TextInput::make('address')->label('نشانی')->maxLength(255),
            Textarea::make('notes')->label('توضیحات'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('phone')->label('تلفن'),
            TextColumn::make('email')->label('ایمیل'),
            TextColumn::make('contact_name')->label('نام رابط')->searchable()->placeholder('—'),
            TextColumn::make('address')->label('نشانی')->searchable()->toggleable(isToggledHiddenByDefault: true),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuppliers::route('/')];
    }
}
