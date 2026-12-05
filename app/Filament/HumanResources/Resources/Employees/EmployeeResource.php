<?php

namespace App\Filament\HumanResources\Resources\Employees;

use App\Filament\HumanResources\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use App\Models\Section;
use App\Models\User;
use App\Services\HumanResources\CreateEmployee;
use App\Services\HumanResources\EmployeePrivateProfile;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class EmployeeResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $model = Employee::class;

    protected static ?string $modelLabel = 'پروندهٔ پرسنلی';

    protected static ?string $pluralModelLabel = 'پرونده‌های پرسنلی';

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('personnel_number')->label('شمارهٔ پرسنلی')->required()->maxLength(60)->scopedUnique(),
            TextInput::make('name')->label('نام و نام خانوادگی')->required()->maxLength(255),
            TextInput::make('job_title')->label('سمت')->maxLength(255),
            Select::make('section_id')->label('بخش')->searchable()
                ->options(fn (): array => Section::where('factory_id', Filament::getTenant()?->getKey())->pluck('name', 'id')->all()),
            Select::make('user_id')->label('حساب کاربری')->searchable()->scopedUnique()
                ->hidden(fn (Get $get): bool => (bool) $get('create_account'))
                ->options(fn (): array => User::whereHas('factoryPanelAccesses', fn (Builder $access) => $access
                    ->where('factory_id', Filament::getTenant()?->getKey()))->pluck('name', 'id')->all()),
            Checkbox::make('create_account')->label(__('employee-account.create'))
                ->helperText(__('employee-account.create_help'))->default(false)->live()->visibleOn('create'),
            TextInput::make('account_username')->label(__('employee-account.username'))
                ->helperText(__('employee-account.username_help'))->required()->maxLength(80)
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_account')),
            TextInput::make('account_email')->label(__('employee-account.email'))->email()->required()->maxLength(255)
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_account')),
            TextInput::make('account_password')->label(__('employee-account.password'))->password()->autocomplete('new-password')
                ->helperText(__('employee-account.password_help'))->required()->rule(Password::min(14)->letters()->numbers())
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_account')),
            TextInput::make('account_password_confirmation')->label(__('employee-account.password_confirmation'))
                ->password()->autocomplete('new-password')->required()->same('account_password')
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_account')),
            DatePicker::make('hired_on')->label('تاریخ استخدام'),
            Toggle::make('is_active')->label('فعال')->default(true),
            FormSection::make(__('employee-profile.title'))->description(__('employee-profile.description'))
                ->columns(2)->collapsible()->columnSpanFull()->schema([
                    DatePicker::make('birth_date')->label(__('employee-profile.birth_date'))->maxDate(today('Asia/Tehran'))
                        ->when(app()->isLocale('fa'), fn (DatePicker $picker): DatePicker => $picker->jalali()),
                    self::privateIdentifier('national_id', 10),
                    self::profileSelect('gender')->live(),
                    self::profileSelect('marital_status'),
                    TextInput::make('children_count')->label(__('employee-profile.children_count'))->integer()->minValue(0)->maxValue(50),
                    self::profileSelect('military_status')->visible(fn (Get $get): bool => $get('gender') === 'male'),
                    Textarea::make('residence')->label(__('employee-profile.residence'))->maxLength(500)->columnSpanFull(),
                    Toggle::make('insured')->label(__('employee-profile.insured'))->default(false)->live(),
                    self::privateIdentifier('insurance_number', 30)->visible(fn (Get $get): bool => (bool) $get('insured')),
                    self::privateIdentifier('phone', 16),
                    Checkbox::make('remove_national_id')->label(__('employee-profile.remove_national_id'))->visibleOn('edit'),
                    Checkbox::make('remove_phone')->label(__('employee-profile.remove_phone'))->visibleOn('edit'),
                ]),
        ]);
    }

    private static function profileSelect(string $field): Select
    {
        return Select::make($field)->label(__('employee-profile.'.$field))->options(
            collect(EmployeePrivateProfile::OPTIONS[$field])->mapWithKeys(fn (string $option): array => [$option => __('employee-profile.options.'.$option)])->all()
        );
    }

    private static function privateIdentifier(string $field, int $length): TextInput
    {
        return TextInput::make($field)->label(__('employee-profile.'.$field))->inputMode('tel')->autocomplete('off')
            ->maxLength($length)->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('employee-profile.keep_identifier') : null);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('personnel_number')->label('شمارهٔ پرسنلی')->searchable(),
            TextColumn::make('name')->label('نام')->searchable(),
            TextColumn::make('job_title')->label('سمت'),
            TextColumn::make('section.name')->label('بخش'),
            IconColumn::make('is_active')->label('فعال')->boolean(),
        ])->recordActions([
            EditAction::make()
                ->authorize(fn (): bool => CreateEmployee::authorized())
                ->mutateRecordDataUsing(fn (array $data, Employee $record): array => [...$data, ...EmployeePrivateProfile::formData($record)])
                ->using(function (#[SensitiveParameter] array $data, Employee $record, EditAction $action): Employee {
                    EmployeePrivateProfile::authorize($record);
                    $factory = Filament::getTenant();
                    try {
                        $details = Validator::make($data, [
                            'personnel_number' => ['required', 'string', 'max:60', Rule::unique('employees')->where('factory_id', $factory->id)->ignore($record)],
                            'name' => ['required', 'string', 'max:255'],
                            'job_title' => ['nullable', 'string', 'max:255'],
                            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('factory_id', $factory->id)],
                            'user_id' => [
                                'nullable', 'integer',
                                Rule::exists('factory_panel_accesses', 'user_id')->where('factory_id', $factory->id),
                                Rule::unique('employees', 'user_id')->where('factory_id', $factory->id)->ignore($record),
                            ],
                            'hired_on' => ['nullable', 'date_format:Y-m-d'],
                            'is_active' => ['required', 'boolean'],
                        ])->validate();

                        return DB::transaction(function () use ($data, $record, $details, $factory): Employee {
                            $employee = Employee::query()->where('factory_id', $factory->id)->lockForUpdate()->findOrFail($record->id);
                            $profile = EmployeePrivateProfile::validated($data, $employee->private_profile ?? []);
                            $employee->fill($details)->forceFill(['private_profile' => $profile])->save();

                            return $employee;
                        }, attempts: 3);
                    } catch (ValidationException $exception) {
                        $path = 'mountedActions.'.$action->getNestingIndex().'.data.';
                        $errors = [];
                        foreach ($exception->errors() as $key => $messages) {
                            $errors[$path.$key] = $messages;
                        }
                        throw ValidationException::withMessages($errors);
                    }
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEmployees::route('/')];
    }
}
