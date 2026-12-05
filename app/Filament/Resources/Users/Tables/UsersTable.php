<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Actions\AdminImpersonate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label(__('Username'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('login_enabled')
                    ->label(__('user_login.enabled'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('Global roles'))
                    ->badge()
                    ->separator(', '),
                TextColumn::make('factoryPanelAccesses.factory.name')
                    ->label(__('Factory access'))
                    ->hidden(fn (): bool => ! config('factories.enabled'))
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                AdminImpersonate::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
