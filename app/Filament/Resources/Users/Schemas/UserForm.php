<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Factory;
use App\Models\User;
use App\Services\Automation\AutomationAccess;
use Closure;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $multipleFactories = (bool) config('factories.enabled');
        $defaultFactoryId = $multipleFactories ? null : Factory::query()
            ->where('slug', Factory::DEFAULT_SLUG)->firstOrFail()->getKey();
        $accessLabel = $multipleFactories ? __('Factory access') : __('Panel access');
        $assignDefaultFactory = $multipleFactories ? null
            : fn (array $data): array => [...$data, 'factory_id' => $defaultFactoryId];

        return $schema
            ->components([
                Tabs::make(__('User management'))
                    ->tabs([
                        Tab::make(__('Profile'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('name')
                                        ->label(__('Name'))
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('username')
                                        ->label(__('Username'))
                                        ->required()
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(255),
                                    TextInput::make('email')
                                        ->label(__('Email'))
                                        ->email()
                                        ->required()
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(255),
                                    Checkbox::make('login_enabled')
                                        ->label(__('user_login.enabled'))
                                        ->helperText(__('user_login.help'))
                                        ->default(true)
                                        ->disabled(fn (?User $record): bool => $record !== null && $record->is(Filament::auth()->user())),
                                    TextInput::make('password')
                                        ->label(__('Password'))
                                        ->password()
                                        ->revealable()
                                        ->required(fn (string $operation): bool => $operation === 'create')
                                        ->dehydrated(fn ($state): bool => filled($state))
                                        ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
                                ]),
                            ]),
                        Tab::make($accessLabel)
                            ->icon('heroicon-o-building-office')
                            ->schema([
                                Repeater::make('factoryPanelAccesses')
                                    ->label($accessLabel)
                                    ->relationship(modifyQueryUsing: $multipleFactories ? null
                                        : fn (Builder $query): Builder => $query->where('factory_id', $defaultFactoryId))
                                    ->mutateRelationshipDataBeforeCreateUsing($assignDefaultFactory)
                                    ->mutateRelationshipDataBeforeSaveUsing($assignDefaultFactory)
                                    ->defaultItems(0)
                                    ->columns($multipleFactories ? 3 : 2)
                                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($multipleFactories): void {
                                        $assigned = [];

                                        foreach ((array) $value as $assignment) {
                                            $factory = $multipleFactories ? ($assignment['factory_id'] ?? null) : Factory::DEFAULT_SLUG;
                                            $panel = $assignment['panel_id'] ?? null;

                                            if ($factory && $panel) {
                                                if (isset($assigned[$factory][$panel])) {
                                                    $fail($multipleFactories
                                                        ? __('A role is already assigned for this factory and panel.')
                                                        : __('A role is already assigned for this panel.'));

                                                    return;
                                                }

                                                $assigned[$factory][$panel] = true;
                                            }
                                        }
                                    })
                                    ->schema([
                                        ...($multipleFactories ? [
                                            Select::make('factory_id')->label(__('Factory'))
                                                ->relationship('factory', 'name')->required()->searchable(),
                                        ] : []),
                                        Select::make('panel_id')->label(__('Panel'))
                                            ->options(fn (): array => Factory::operationalPanelOptions())->default('maintenance')->required()
                                            ->live()->afterStateUpdated(fn (Set $set) => $set('role_id', null)),
                                        Select::make('role_id')->label(__('Roles'))
                                            ->relationship('role', 'name', fn (Builder $query, Get $get): Builder => $query
                                                ->where('guard_name', 'web')->where('name', '!=', 'super_admin')
                                                ->when($get('panel_id') === 'automation',
                                                    fn (Builder $roles) => $roles->whereIn('name', AutomationAccess::ROLES),
                                                    fn (Builder $roles) => $roles->whereNotIn('name', AutomationAccess::ROLES)))
                                            ->rule(fn (Get $get) => $get('panel_id') === 'automation'
                                                ? Rule::exists('roles', 'id')->where('guard_name', 'web')->whereIn('name', AutomationAccess::ROLES)
                                                : Rule::exists('roles', 'id')->where('guard_name', 'web')
                                                    ->whereNotIn('name', ['super_admin', ...AutomationAccess::ROLES]))
                                            ->required()->searchable(),
                                    ]),
                            ]),
                        Tab::make(__('Global roles'))
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Section::make(__('Global roles'))
                                    ->description(__('تعیین کنید کاربر به کدام پنلها و سطوح دسترسی داشته باشد.'))
                                    ->schema([
                                        CheckboxList::make('roles')
                                            ->label(__('Roles'))
                                            ->relationship('roles', 'name')
                                            ->searchable()
                                            ->columns(2),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
