<?php

namespace App\Filament\Maintenance\Resources\WorkRequest\Schemas;

use App\Filament\Maintenance\QuickAddSelect;
use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Filament\Maintenance\Resources\Section\SectionResource;
use App\Filament\Maintenance\Resources\WorkRequest\Pages\CreateTechnicalServiceRequest;
use App\Models\Equipment;
use App\Models\FailureMode;
use App\Models\Section;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class WorkRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // ─── بخش: اطلاعات دستگاه ─────────────────────────────────
                FormSection::make('اطلاعات دستگاه و بخش')
                    ->schema([
                        Grid::make(2)->schema([
                            // بخش مربوطه — الزامی برای مسیریابی
                            QuickAddSelect::make('reported_section_id')->createFromResource(SectionResource::class)
                                ->label('بخش مربوطه به خرابی')
                                ->options(fn ($livewire): array => Section::where('factory_id', Filament::getTenant()?->id)
                                    ->when($livewire instanceof CreateTechnicalServiceRequest,
                                        fn ($sections) => $sections->whereKey(Filament::auth()->user()->sectionIdForFactory(Filament::getTenant())))
                                    ->pluck('name', 'id')
                                    ->toArray())
                                ->default(fn ($livewire): ?int => $livewire instanceof CreateTechnicalServiceRequest
                                    ? Filament::auth()->user()->sectionIdForFactory(Filament::getTenant())
                                    : null)
                                ->searchable()
                                ->required()
                                ->live(),

                            QuickAddSelect::make('equipment_id')->createFromResource(EquipmentResource::class, create: Equipment::createWithCode(...))
                                ->label('دستگاه')
                                ->options(fn (): array => Equipment::where('factory_id', Filament::getTenant()?->id)
                                    ->get()
                                    ->mapWithKeys(fn (Equipment $e) => [
                                        $e->id => "{$e->code} — {$e->name}",
                                    ])
                                    ->toArray())
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (callable $set) => $set('failure_mode_id', null)),
                        ]),

                        // محل استقرار دستگاه
                        TextInput::make('equipment_location')
                            ->label('محل استقرار دستگاه')
                            ->maxLength(255),
                    ]),

                // ─── بخش: جزئیات خرابی (ثبت بدون تایپ) ───────────────────
                FormSection::make('جزئیات درخواست (ثبت بدون تایپ)')
                    ->schema([
                        Grid::make(2)->schema([
                            // حالت خرابی — فیلتر شده بر اساس خانواده دستگاه انتخابی
                            Select::make('failure_mode_id')
                                ->label('حالت خرابی (کاتالوگ استاندارد)')
                                ->options(function (Get $get): array {
                                    $equipmentId = $get('equipment_id');
                                    if (! $equipmentId) {
                                        return [];
                                    }
                                    $equipment = Equipment::find($equipmentId);
                                    if (! $equipment || ! $equipment->equipment_family_id) {
                                        return [];
                                    }

                                    return FailureMode::where('equipment_family_id', $equipment->equipment_family_id)
                                        ->pluck('title', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->helperText('پس از انتخاب دستگاه، لیست خرابی‌های استاندارد نمایش داده می‌شود'),

                            // نوع اقدام: EM / PM
                            Select::make('action_type')
                                ->label('نوع اقدام')
                                ->options([
                                    'em' => 'تعمیر اضطراری (EM)',
                                    'pm' => 'تعمیر پیشگیرانه (PM)',
                                ])
                                ->default('em')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            // نوع کار: برقی / مکانیکی / تاسیسات
                            Select::make('work_type')
                                ->label('نوع کار')
                                ->options([
                                    'electrical' => 'برقی',
                                    'mechanical' => 'مکانیکی',
                                    'facilities' => 'تاسیسات',
                                    'other' => 'سایر',
                                ]),

                            // محل انجام کار
                            Select::make('work_location')
                                ->label('محل انجام')
                                ->options([
                                    'internal' => 'داخل شرکت',
                                    'external' => 'خارج شرکت',
                                ])
                                ->default('internal')
                                ->live(),

                            // اولویت
                            Select::make('priority')
                                ->label('اولویت')
                                ->options([
                                    'low' => 'عادی (پایین)',
                                    'medium' => 'متوسط',
                                    'high' => 'فوریت بالا',
                                    'emergency' => 'توقف خط (اضطراری)',
                                ])
                                ->default('medium')
                                ->required(),
                        ]),

                        // نام شرکت پیمانکار — فقط اگر خارج شرکت انتخاب شده
                        TextInput::make('contractor_name')
                            ->label('نام شرکت انجام دهنده تعمیرات')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('work_location') === 'external'),
                    ]),

                // ─── بخش: شرح درخواست ────────────────────────────────────
                FormSection::make('شرح درخواست')
                    ->schema([
                        Textarea::make('description')
                            ->label('شرح درخواست / مشکل مشاهده‌شده')
                            ->required()
                            ->rows(3),

                        Textarea::make('fault_description')
                            ->label('شرح عیب و علت رخداد (در صورت اطلاع)')
                            ->rows(2),
                    ]),
            ]);
    }
}
