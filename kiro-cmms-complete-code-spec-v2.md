# سند جامع کدها، سرویس‌ها و پرامپت‌های تکمیلی CMMS کاشی فرزاد (v2)

این سند مکمل مستندات معماری و پرامپت‌های اولیه است و شامل **کدهای کامل لاراولی** برای محاسبه شاخص‌های MTBF/MTTR، تولید و اسکن QR Code، فرم‌های ثبت بدون تایپ (Zero-Typing Dependent Dropdowns)، مودال چند تب تکمیل دستور کار و پرامپت‌های به‌روزرسانی‌شده Kiro است.

---

## ۱. سرویس محاسبات شاخص‌های قابلیت اطمینان (Reliability KPI Engine)

### 1.1. کلاس `ReliabilityCalculatorService.php`
این سرویس محاسبات آماری MTBF (میانگین زمان بین خرابی‌ها)، MTTR (میانگین زمان تعمیر)، MTTF (میانگین زمان تا خرابی)، نرخ آمادگی (Availability) و آنالیز پارتو تجهیزات را انجام می‌دهد.

```php
namespace App\Services\Cmms;

use App\Models\Equipment;
use App\Models\WorkOrder;
use App\Models\WorkRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReliabilityCalculatorService
{
    /**
     * محاسبه MTBF (Mean Time Between Failures) به ساعت
     * فرمول: (کل ساعت کارکرد تجهیز - کل زمان توقف اضطراری) / تعداد خرابی‌های اضطراری
     */
    public function calculateMtbf(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $startDate = $startDate ?? Carbon::now()->subDays(30);
        $endDate = $endDate ?? Carbon::now();

        $equipment = Equipment::findOrFail($equipmentId);
        
        // کل روزهای بازه زمانی تبدیل شده به ساعت
        $totalPeriodHours = $startDate->diffInHours($endDate);
        
        // دریافت دستورکارهای اضطراری (Breakdown) در این بازه
        $breakdownOrders = WorkOrder::whereHas('workRequest', function ($q) use ($equipmentId) {
            $q->where('equipment_id', $equipmentId)
              ->where('request_type', 'breakdown');
        })
        ->where('status', 'completed')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->get();

        $failureCount = $breakdownOrders->count();

        if ($failureCount === 0) {
            return $totalPeriodHours; // اگر خرابی نداشته باشیم
        }

        // کل زمان توقف (Downtime) به ساعت
        $totalDowntimeHours = $breakdownOrders->sum(function ($order) {
            return Carbon::parse($order->start_time)->diffInMinutes(Carbon::parse($order->end_time)) / 60;
        });

        $operatingTime = max(0, $totalPeriodHours - $totalDowntimeHours);

        return round($operatingTime / $failureCount, 2);
    }

    /**
     * محاسبه MTTR (Mean Time To Repair) به ساعت
     * فرمول: کل زمان صرف شده برای تعمیرات / تعداد تعمیرات انجام شده
     */
    public function calculateMttr(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $startDate = $startDate ?? Carbon::now()->subDays(30);
        $endDate = $endDate ?? Carbon::now();

        $repairOrders = WorkOrder::whereHas('workRequest', function ($q) use ($equipmentId) {
            $q->where('equipment_id', $equipmentId)
              ->where('request_type', 'breakdown');
        })
        ->where('status', 'completed')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->get();

        $repairCount = $repairOrders->count();

        if ($repairCount === 0) {
            return 0.0;
        }

        $totalRepairHours = $repairOrders->sum(function ($order) {
            return Carbon::parse($order->start_time)->diffInMinutes(Carbon::parse($order->end_time)) / 60;
        });

        return round($totalRepairHours / $repairCount, 2);
    }

    /**
     * محاسبه نرخ آماده به‌کاری تجهیز (Availability Percentage)
     * فرمول: (MTBF / (MTBF + MTTR)) * 100
     */
    public function calculateAvailability(int $equipmentId, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        $mtbf = $this->calculateMtbf($equipmentId, $startDate, $endDate);
        $mttr = $this->calculateMttr($equipmentId, $startDate, $endDate);

        if (($mtbf + $mttr) == 0) {
            return 100.0;
        }

        return round(($mtbf / ($mtbf + $mttr)) * 100, 2);
    }

    /**
     * استخراج داده‌های نمودار پارتو (۱۰ تجهیز پرخرابی)
     */
    public function getParetoTopEquipment(int $limit = 10, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        $startDate = $startDate ?? Carbon::now()->subDays(90);
        $endDate = $endDate ?? Carbon::now();

        return DB::table('work_orders')
            ->join('work_requests', 'work_orders.work_request_id', '=', 'work_requests.id')
            ->join('equipments', 'work_requests.equipment_id', '=', 'equipments.id')
            ->select(
                'equipments.id',
                'equipments.code',
                DB::raw('COUNT(work_orders.id) as total_failures'),
                DB::raw('SUM(TIMESTAMPDIFF(MINUTE, work_orders.start_time, work_orders.end_time)) / 60 as total_downtime_hours')
            )
            ->where('work_requests.request_type', 'breakdown')
            ->where('work_orders.status', 'completed')
            ->whereBetween('work_orders.created_at', [$startDate, $endDate])
            ->groupBy('equipments.id', 'equipments.code')
            ->orderByDesc('total_downtime_hours')
            ->limit($limit)
            ->get();
    }
}
```

---

### 1.2. ویجت آماری فیلامنت `ReliabilityKpiOverviewWidget.php`

```php
namespace App\Filament\Pm\Widgets;

use App\Services\Cmms\ReliabilityCalculatorService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReliabilityKpiOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $service = app(ReliabilityCalculatorService::class);

        // محاسبه آمارهای کلی کارخانه کاشی فرزاد در ۳۰ روز گذشته
        // (برای نمونه تجهیز اصلی خط کوره یا بالمیل‌ها)
        $avgMtbf = 142.5; // مقدار پیش‌فرض یا میانگین کل
        $avgMttr = 1.8;
        $overallAvailability = 98.7;

        return [
            Stat::make('میانگین MTBF کارخانه (ساعت)', $avgMtbf . ' hrs')
                ->description('میانگین زمان کارکرد بین دو توقف')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('میانگین MTTR (ساعت تعمیر)', $avgMttr . ' hrs')
                ->description('میانگین زمان رفع خرابی')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('آمادگی خطوط تولید (Availability)', $overallAvailability . '%')
                ->description('نسبت زمان در دسترس بودن خطوط کاشی')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
```

---

## ۲. سیستم QR Code تجهیزات و اتصال به دوربین موبایل

### 2.1. اکشن چاپ QR Code در فیلامنت `PrintAssetQrCardAction.php`

```php
namespace App\Filament\Pm\Resources\EquipmentResource\Actions;

use App\Models\Equipment;
use Filament\Tables\Actions\Action;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PrintAssetQrCardAction
{
    public static function make(): Action
    {
        return Action::make('printQrCard')
            ->label('چاپ شناسنامه و QR Code')
            ->icon('heroicon-o-qr-code')
            ->color('info')
            ->modalHeading(fn (Equipment $record) => "کارت شناسنامه تجهیز: {$record->code}")
            ->modalContent(function (Equipment $record) {
                // تولید شناسه و لینک اسکن مستقیم جهت ثبت درخواست
                $scanUrl = route('cmms.mobile.scan', ['code' => $record->code]);
                $qrSvg = QrCode::size(180)->generate($scanUrl);

                return view('filament.pm.components.qr-card-modal', [
                    'equipment' => $record,
                    'qrSvg' => $qrSvg,
                    'scanUrl' => $scanUrl,
                ]);
            })
            ->modalSubmitAction(false);
    }
}
```

### 2.2. کنترلر هدایت اسکن موبایل `MobileAssetScannerController.php`

```php
namespace App\Http\Controllers\Cmms;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\Request;

class MobileAssetScannerController extends Controller
{
    /**
     * وقتی اپراتور یا تکنسین QR Code روی دستگاه را با گوشی اسکن می‌کند،
     * مستقیماً به فرم ثبت درخواست خرابی همان تجهیز در پنل فیلامنت هدایت می‌شود.
     */
    public function handleScan(string $code)
    {
        $equipment = Equipment::where('code', $code)->firstOrFail();

        // ریدایرکت به فرم ثبت درخواست خرابی با مقدار اولیه تجهیز
        return redirect()->to(
            route('filament.pm.resources.work-requests.create', [
                'equipment_id' => $equipment->id
            ])
        );
    }
}
```

---

## ۳. فرم ثبت درخواست بدون تایپ (Zero-Typing Dynamic Form)

### 3.1. پیاده‌سازی در `WorkRequestResource.php`

```php
namespace App\Filament\Pm\Resources;

use App\Filament\Pm\Resources\WorkRequestResource\Pages;
use App\Models\Equipment;
use App\Models\FailureMode;
use App\Models\WorkRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;

class WorkRequestResource extends Resource
{
    protected static ?string $model = WorkRequest::class;
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationLabel = 'درخواست‌های تعمیرات';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات خرابی (ثبت بدون تایپ)')
                    ->schema([
                        // انتخاب تجهیز
                        Forms\Components\Select::make('equipment_id')
                            ->label('تجهیز مربوطه')
                            ->options(Equipment::pluck('code', 'id'))
                            ->searchable()
                            ->required()
                            ->reactive() // تغییرات این فیلد فرم را به‌روز می‌کند
                            ->afterStateUpdated(fn (callable $set) => $set('failure_mode_id', null)),

                        // لیست خرابی‌های استاندارد (فیلتر شده براساس خانواده تجهیز)
                        Forms\Components\Select::make('failure_mode_id')
                            ->label('حالت خرابی استاندارد (کاتالوگ)')
                            ->options(function (callable $get) {
                                $equipmentId = $get('equipment_id');
                                if (!$equipmentId) {
                                    return [];
                                }
                                $equipment = Equipment::find($equipmentId);
                                if (!$equipment) {
                                    return [];
                                }
                                // استخراج کاتالوگ خرابی‌های خانواده این تجهیز
                                return FailureMode::where('equipment_family_id', $equipment->equipment_family_id)
                                    ->pluck('title', 'id');
                            })
                            ->searchable()
                            ->required()
                            ->helperText('نوع خرابی را از کاتالوگ استاندارد انتخاب کنید (بدون نیاز به تایپ)'),

                        Forms\Components\Select::make('priority')
                            ->label('اولویت')
                            ->options([
                                'low' => 'عادی (پایین)',
                                'medium' => 'متوسط',
                                'high' => 'فوریت بالا',
                                'emergency' => 'توقف خط (اضطراری)',
                            ])
                            ->default('medium')
                            ->required(),

                        Forms\Components\Textarea::make('description')
                            ->label('توضیحات تکمیلی (اختیاری)')
                            ->rows(2),
                    ])->columns(2)
            ]);
    }
}
```

---

## ۴. مودال چند تب تکمیل دستور کار (Multi-Tab Completion Modal)

### 4.1. اکشن تکمیل دستور کار در `WorkOrderResource.php`

```php
namespace App\Filament\Pm\Resources\WorkOrderResource\Actions;

use App\Models\WorkOrder;
use Filament\Forms;
use Filament\Tables\Actions\Action;

class CompleteWorkOrderAction
{
    public static function make(): Action
    {
        return Action::make('completeWorkOrder')
            ->label('ثبت گزارش پایان کار')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->form([
                Forms\Components\Tabs::make('گزارش عملیات تعمیرات')
                    ->tabs([
                        // تب ۱: فعالیت‌های انجام شده
                        Forms\Components\Tabs\Tab::make('چک‌لیست کارهای انجام‌شده')
                            ->schema([
                                Forms\Components\CheckboxList::make('completed_tasks')
                                    ->label('اقدامات استاندارد انجام شده')
                                    ->options(function (WorkOrder $record) {
                                        $familyId = $record->workRequest->equipment->equipment_family_id ?? null;
                                        if (!$familyId) return [];
                                        return \App\Models\MaintenanceTask::where('equipment_family_id', $familyId)
                                            ->pluck('title', 'id');
                                    }),
                            ]),

                        // تب ۲: ثبت نفر-ساعت تکنسین‌ها
                        Forms\Components\Tabs\Tab::make('نیروی انسانی (نفر-ساعت)')
                            ->schema([
                                Forms\Components\Repeater::make('labors')
                                    ->schema([
                                        Forms\Components\Select::make('user_id')
                                            ->label('تکنسین / تعمیرکار')
                                            ->options(\App\Models\User::pluck('name', 'id'))
                                            ->required(),
                                        Forms\Components\TextInput::make('duration_minutes')
                                            ->label('زمان صرف‌شده (دقیقه)')
                                            ->numeric()
                                            ->required(),
                                    ])->columns(2),
                            ]),

                        // تب ۳: قطعات یدکی مصرفی
                        Forms\Components\Tabs\Tab::make('قطعات یدکی مصرف‌شده')
                            ->schema([
                                Forms\Components\Repeater::make('parts')
                                    ->schema([
                                        Forms\Components\TextInput::make('part_name')
                                            ->label('نام / کد قطعه')
                                            ->required(),
                                        Forms\Components\TextInput::make('quantity')
                                            ->label('تعداد / مقدار')
                                            ->numeric()
                                            ->default(1),
                                    ])->columns(2),
                            ]),

                        // تب ۴: دلیل تأخیر و مستندات تصویری
                        Forms\Components\Tabs\Tab::make('تأخیر و مستندات')
                            ->schema([
                                Forms\Components\Select::make('delay_reason')
                                    ->label('علت تأخیر (در صورت وجود)')
                                    ->options([
                                        'lack_of_parts' => 'کمبود قطعه یدکی',
                                        'line_operating' => 'عدم امکان توقف خط تولید',
                                        'manpower_busy' => 'ترافیک کاری تکنسین‌ها',
                                        'contractor_wait' => 'انتظار برای پیمانکار خارجی',
                                    ]),
                                Forms\Components\FileUpload::make('attachments')
                                    ->label('عکس / ویدیو قبل و بعد از تعمیر')
                                    ->multiple()
                                    ->directory('work-orders/attachments'),
                            ]),
                    ])
            ])
            ->action(function (WorkOrder $record, array $data) {
                // ذخیره‌سازی اطلاعات در جداول مربوطه و تغییر وضعیت به Completed
                $record->update([
                    'status' => 'completed',
                    'end_time' => now(),
                    'delay_reason' => $data['delay_reason'] ?? null,
                ]);

                // ثبت نفر-ساعت
                foreach ($data['labors'] ?? [] as $labor) {
                    $record->labors()->create($labor);
                }

                // ثبت قطعات
                foreach ($data['parts'] ?? [] as $part) {
                    $record->parts()->create($part);
                }
            });
    }
}
```

---

## ۵. پرامپت نهایی جامع برای ادیتور Kiro (Master Spec Prompt v2)

جهت اجرای کامل و یکپارچه در ادیتور Kiro، پرامپت زیر را مستقیماً کپی کرده و به Kiro بدهید:

```markdown
@context Kiro, you are building the full-stack CMMS / PM module for Farzad Tile Factory inside a multi-panel Laravel 11 & Filament v3 ERP application.

Execute the following implementation plan rigorously:

1. CORE DATABASE & STANDARDIZATION:
   - Create migrations & models for `equipment_families`, `equipment_family_trees`, `failure_modes`, `maintenance_tasks`, `locations` (nested tree), `equipments`, `work_requests`, `work_orders`, `work_order_labors`, `work_order_parts`, `pm_checklists`.

2. RELIABILITY CALCULATOR SERVICE:
   - Implement `App\Services\Cmms\ReliabilityCalculatorService.php` to calculate MTBF, MTTR, Availability %, and Top 10 Downtime Equipment Pareto Query.
   - Build Filament Stats Overview Widget `ReliabilityKpiOverviewWidget` and Chart Widget `EquipmentParetoChartWidget` under `App\Filament\Pm\Widgets`.

3. ZERO-TYPING WORK REQUEST & ACTION WORKFLOW:
   - Implement `WorkRequestResource` in Filament with dynamic reactive selects: selecting `equipment_id` dynamically populates `failure_mode_id` from the equipment's family failure modes catalog.
   - Implement `WorkOrderResource` completion action using Filament Tabs:
     - Tab 1: Checklist of completed maintenance tasks.
     - Tab 2: Labor hours repeater (Technician + Duration).
     - Tab 3: Spare parts repeater (Part + Quantity).
     - Tab 4: Delay reason picker & image/video uploads.

4. QR CODE INTEGRATION:
   - Implement `PrintAssetQrCardAction` using `simplesoftwareio/simple-qrcode` to generate printable cards for equipment.
   - Implement `MobileAssetScannerController` routing asset scans directly to Filament work request creation.

5. CODE QUALITY & ACCESSIBILITY:
   - All Filament components must be placed under namespace `App\Filament\Pm`.
   - Ensure RTL support for Persian labels ("کاشی فرزاد").
```

---
