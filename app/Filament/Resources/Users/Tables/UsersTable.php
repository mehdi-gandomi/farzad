<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use STS\FilamentImpersonate\Actions\Impersonate;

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
                Impersonate::make()
                    ->redirectTo(fn (): string => route('panel-switch')),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
