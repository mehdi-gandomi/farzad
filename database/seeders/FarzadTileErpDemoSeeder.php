<?php

namespace Database\Seeders;

use App\Models\AttendanceDevice;
use App\Models\AutomationLetter;
use App\Models\EquipmentFamily;
use App\Models\EquipmentMeter;
use App\Models\Factory;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\MaintenanceTask;
use App\Models\PmChecklistItem;
use App\Models\Section;
use App\Models\Shift;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserShift;
use App\Models\Warehouse;
use App\Models\WorkOrderCloseout;
use App\Services\Cmms\RecordEquipmentMeterReading;
use App\Services\HumanResources\RecordAttendanceEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class FarzadTileErpDemoSeeder extends Seeder
{
    public const SLUG = 'farzad-tile-demo';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('سید آزمایشی فقط در محیط local یا testing مجاز است.');
        }

        $password = config('farzad_demo.password');
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('برای کاربران آزمایشی یک FARZAD_DEMO_PASSWORD با طول ۱۲ تا ۷۲ بایت تعیین کنید.');
        }

        DB::transaction(function () use ($password): void {
            $factory = Factory::firstOrCreate(['slug' => self::SLUG], ['name' => 'کارخانه کاشی فرزاد (آزمایشی)']);
            $this->codingUnits($factory);

            if (! $factory->wasRecentlyCreated) {
                $this->command?->info('واحدهای کددار آزمایشی بررسی شدند؛ داده‌های قبلی بازنویسی نشدند.');

                return;
            }

            $now = CarbonImmutable::now('Asia/Tehran')->startOfMinute();
            $people = $this->staff($factory, $password, $now);
            $this->maintenance($factory, $people, $now);
            $this->office($factory, $people, $now);
            FarzadTileSharedFormsDemo::create($factory, $people);
            $this->humanResources($factory, $people, $now);
        });

        $this->command?->info('داده‌های فارسی کاشی فرزاد فقط در کارخانهٔ آزمایشی آماده‌اند.');
    }

    private function codingUnits(Factory $factory): void
    {
        foreach ([
            '11' => 'آماده‌سازی بدنه',
            '12' => 'گرانول‌سازی',
            '13' => 'سالن پرس',
            '14' => 'لعاب و چاپ',
            '15' => 'سالن پخت',
            '16' => 'سورت و بسته‌بندی',
            '17' => 'تأسیسات و هوای فشرده',
        ] as $code => $name) {
            Section::firstOrCreate(['factory_id' => $factory->id, 'code' => (string) $code], ['name' => $name]);
        }
    }

    private function staff(Factory $factory, string $password, CarbonImmutable $now): array
    {
        $people = [];
        foreach ([
            'operator' => ['یلدا کاویان', 'اپراتور پرس', 'PRESS', 'شکل‌دهی و پرس', ['maintenance' => 'reporter', 'hr' => 'hr_employee']],
            'technician' => ['سینا مهرگان', 'تکنسین مکانیک', 'NET', 'تعمیرات و نگهداری', ['maintenance' => 'reporter', 'hr' => 'hr_employee']],
            'supervisor' => ['آرمان نیک‌روش', 'سرپرست تعمیرات', 'NET', 'تعمیرات و نگهداری', ['maintenance' => 'section_manager', 'automation' => 'automation_clerk', 'hr' => 'hr_employee']],
            'manager' => ['نیلوفر روشن‌دل', 'مدیر نگهداری و تعمیرات', 'NET', 'تعمیرات و نگهداری', ['maintenance' => 'maintenance_admin', 'automation' => 'automation_manager']],
            'clerk' => ['ندا بهنام', 'کارشناس دبیرخانه', 'OFFICE', 'دبیرخانه', ['automation' => 'automation_clerk', 'hr' => 'hr_employee']],
            'hr' => ['مهسا پویان‌فر', 'مدیر منابع انسانی', 'HR', 'منابع انسانی', ['hr' => 'hr_manager', 'automation' => 'automation_clerk']],
            'planner' => ['امیر پارسا', 'برنامه‌ریز نت', 'NET', 'تعمیرات و نگهداری', ['maintenance' => 'maintenance_planner']],
        ] as $key => [$name, $title, $code, $sectionName, $accesses]) {
            $section = Section::firstOrCreate(['factory_id' => $factory->id, 'code' => $code], ['name' => $sectionName]);
            $user = User::create(['name' => $name, 'username' => "farzad-demo-$key", 'email' => "$key@farzad-demo.example", 'password' => $password]);
            $employee = $user->employeeProfiles()->create([
                'factory_id' => $factory->id, 'section_id' => $section->id, 'personnel_number' => 'DEMO-'.strtoupper($key),
                'name' => $name, 'job_title' => $title, 'hired_on' => $now->subMonths(8)->toDateString(),
            ]);
            foreach ($accesses as $panel => $roleName) {
                $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => $panel, 'role_id' => $this->role($roleName)->id]);
            }
            if ($key === 'supervisor' || $key === 'hr') {
                $section->update(['manager_id' => $user->id]);
            }
            $people[$key] = ['user' => $user, 'employee' => $employee, 'section' => $section];
        }

        return $people;
    }

    private function role(string $name): Role
    {
        $role = Role::findOrCreate($name, 'web');
        if ($role->wasRecentlyCreated) {
            $supervisor = ['create_work_request', 'review_work_request', 'close_work_request', 'create_part_request', 'defer_work_order'];
            $permissions = match ($name) {
                'reporter' => ['create_work_request'],
                'section_manager' => $supervisor,
                'maintenance_planner' => [...$supervisor, 'manage_pm_schedules', 'view_kpi_dashboard'],
                'maintenance_admin' => [...$supervisor, 'manage_pm_schedules', 'manage_equipment_families', 'manage_shifts', 'manage_sections', 'view_kpi_dashboard', 'manage_inventory', 'view_maintenance_costs', 'ViewAny:Equipment', 'View:Equipment', 'Create:Equipment', 'Update:Equipment'],
                'hr_manager' => ['manage_hr'],
                default => [],
            };

            foreach ($permissions as $permission) {
                $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }
        }

        return $role;
    }

    private function maintenance(Factory $factory, array $people, CarbonImmutable $now): void
    {
        $supervisor = $people['supervisor']['user'];
        $technician = $people['technician']['user'];
        $manager = $people['manager']['user'];
        $operator = $people['operator']['user'];
        $section = $people['supervisor']['section'];
        $shift = Shift::create(['factory_id' => $factory->id, 'name' => 'شیفت صبح تولید', 'start_time' => '06:00:00', 'end_time' => '14:00:00', 'crosses_midnight' => false]);
        Shift::create(['factory_id' => $factory->id, 'name' => 'شیفت شب پخت', 'start_time' => '22:00:00', 'end_time' => '06:00:00', 'crosses_midnight' => true]);
        UserShift::create([
            'user_id' => $technician->id, 'shift_id' => $shift->id, 'section_id' => $section->id,
            'effective_from' => $now->subDays(7)->toDateString(), 'created_by' => $supervisor->id,
        ]);

        $site = Location::create(['factory_id' => $factory->id, 'name' => 'مجتمع تولید کاشی فرزاد (آزمایشی)', 'code' => 'DEMO-SITE']);
        $supplier = Supplier::create([
            'factory_id' => $factory->id, 'name' => 'تأمین قطعات خطوط کاشی شرق (فرضی)',
            'email' => 'parts@farzad-demo.example', 'contact_name' => 'کارشناس فروش آزمایشی',
            'notes' => 'فقط برای تمرین فرایند انبار و خرید؛ فروشندهٔ واقعی نیست.',
        ]);

        $kilnWarehouse = Warehouse::create(['factory_id' => $factory->id, 'code' => 'DEMO-KILN', 'name' => 'انبار قطعات یدکی سالن پخت']);
        Warehouse::create(['factory_id' => $factory->id, 'code' => 'DEMO-PRESS', 'name' => 'انبار جانبی سالن پرس']);

        foreach ([
            ['MILL', 'بالمیل پیوسته تهیه بدنه', 'سالن تهیه بدنه', 'بازرسی یاتاقان ورودی بالمیل', 'افزایش لرزش یاتاقان ورودی', 'یاتاقان ورودی بالمیل', 4, 2],
            ['DRYER', 'اسپری‌درایر تولید گرانول', 'سالن تولید گرانول', 'بازرسی نازل پاشش دوغاب', 'گرفتگی نازل پاشش دوغاب', 'نازل پاشش دوغاب', 8, 3],
            ['PRESS', 'پرس هیدرولیک کاشی کف', 'سالن پرس و شکل‌دهی', 'کنترل نشتی مدار هیدرولیک', 'افت فشار مدار هیدرولیک', 'کیت آب‌بندی سیلندر پرس', 6, 2],
            ['GLAZE', 'خط اعمال لعاب کاشی دیوار', 'سالن لعاب‌کاری', 'کنترل کشش تسمه نوار انتقال', 'انحراف تسمه نوار نقاله', 'تسمه نقاله خط لعاب', 2, 4],
            ['PRINT', 'چاپگر دیجیتال کاشی', 'سالن چاپ دیجیتال', 'بازرسی فیلتر مدار جوهر', 'افت جریان جوهر چاپگر', 'فیلتر جوهر چاپگر کاشی', 12, 4],
            ['KILN', 'کوره رولری پخت سریع', 'سالن کوره و پخت', 'بازرسی رولر خروجی کوره', 'صدای غیرعادی رولر خروجی', 'رولر سرامیکی کوره', 15, 5],
            ['PACK', 'خط سورت و بسته‌بندی', 'سالن درجه‌بندی و بسته‌بندی', 'بازرسی حسگر شمارش کاشی', 'خطا در شمارش کاشی خروجی', 'حسگر نوری سورتینگ', 5, 2],
            ['AIR', 'کمپرسور هوای ابزار دقیق', 'سالن تأسیسات', 'بازرسی فیلتر ورودی کمپرسور', 'کاهش فشار هوای ابزار دقیق', 'فیلتر ورودی کمپرسور', 7, 3],
        ] as $i => [$code, $name, $hall, $inspection, $fault, $partName, $quantity, $minimum]) {
            $family = EquipmentFamily::create(['code' => "DEMO-$code", 'name' => $name.' (آزمایشی)', 'group_name' => 'تجهیزات تولید کاشی']);
            $location = Location::create(['factory_id' => $factory->id, 'parent_id' => $site->id, 'name' => $hall, 'code' => "DEMO-$code"]);
            $equipment = $factory->equipment()->create(['name' => $name, 'code' => "DEMO-$code-01", 'equipment_family_id' => $family->id, 'location_id' => $location->id]);
            $failure = $family->failureModes()->create(['title' => $fault, 'code' => "DEMO-$code-F", 'severity' => $code === 'KILN' ? 'critical' : 'medium']);
            $equipment->criticality()->create(['criticality_rank' => $code === 'KILN' ? 'A' : 'B', 'score_safety' => 15, 'score_operations' => 20, 'score_quality' => 15, 'score_maintainability' => 15, 'total_score' => 65, 'assessed_by' => $manager->id, 'assessed_at' => $now->utc(), 'notes' => 'ارزیابی تمرینی تأثیر توقف بر تولید']);
            $equipment->documents()->create(['document_type' => 'datasheet', 'title' => 'شناسنامهٔ آزمایشی '.$name, 'notes' => 'مدرک واقعی بارگذاری نشده است.']);
            $checklist = PmChecklistItem::create([
                'equipment_family_id' => $family->id, 'pm_level' => 'PM3', 'inspection_group' => 'mechanical',
                'item_title' => $inspection, 'description' => 'وضعیت تجهیز را ثبت کنید و موارد غیرعادی را توضیح دهید.',
            ]);
            MaintenanceTask::create(['equipment_family_id' => $family->id, 'title' => $inspection, 'estimated_minutes' => 35, 'pm_level' => 'PM3', 'inspection_group' => 'mechanical']);
            $due = $now->startOfDay()->addHours(8)->addDays($i - 1)->utc();
            $equipment->pmSchedules()->create([
                'factory_id' => $factory->id, 'equipment_family_id' => $family->id, 'section_id' => $section->id,
                'title' => $inspection, 'pm_level' => 'PM3', 'frequency_type' => $i % 2 ? 'weekly' : 'monthly',
                'frequency_value' => 1, 'next_due_at' => $due,
            ]);

            if ($code === 'PRESS') {
                $meter = EquipmentMeter::create([
                    'factory_id' => $factory->id, 'equipment_id' => $equipment->id,
                    'name' => 'شمارنده سیکل پرس آزمایشی', 'unit' => 'سیکل',
                ]);
                app(RecordEquipmentMeterReading::class)->handle($factory, $meter->id, $manager, 980, $now->subHours(6));
                $equipment->pmSchedules()->create([
                    'factory_id' => $factory->id, 'equipment_family_id' => $family->id, 'section_id' => $section->id,
                    'equipment_meter_id' => $meter->id, 'title' => 'سرویس کنتوری مدار هیدرولیک پرس',
                    'pm_level' => 'PM3', 'frequency_type' => 'meter_based', 'frequency_value' => 250, 'meter_due_value' => 1000,
                ]);
            }

            $part = SparePart::create([
                'factory_id' => $factory->id, 'supplier_id' => $supplier->id, 'code' => "DEMO-SP-$code",
                'name' => $partName, 'unit' => $code === 'PRESS' ? 'دست' : 'عدد', 'minimum_quantity' => $minimum,
                'unit_cost' => 850000 + $i * 170000, 'description' => 'قطعهٔ یدکی فرضی برای '.$name,
            ]);
            $part->recordMovement($quantity, $manager, 'رسید موجودی اولیهٔ انبار آزمایشی.');
            if ($code === 'KILN') {
                $part->transfer(4, null, $kilnWarehouse->id, $manager, 'آماده‌سازی رولرها در انبار سالن پخت.');
            }

            if (! in_array($code, ['MILL', 'PRESS', 'GLAZE', 'KILN', 'PACK'], true)) {
                continue;
            }

            $pm = $code === 'PACK';
            $approved = $code === 'MILL';
            $awaiting = $code === 'KILN';
            $request = $factory->workRequests()->create([
                'equipment_id' => $equipment->id, 'failure_mode_id' => $pm ? null : $failure->id,
                'reported_section_id' => $section->id, 'requested_by' => $operator->id, 'description' => $pm ? $inspection : $fault,
                'request_type' => $pm ? 'service' : 'breakdown', 'action_type' => $pm ? 'pm' : 'em',
                'priority' => $awaiting ? 'emergency' : 'medium', 'work_priority' => $awaiting ? 'critical' : 'normal',
                'work_type' => 'mechanical',
            ]);
            if ($code === 'GLAZE') {
                continue;
            }

            $order = $request->workOrder()->create([
                'assigned_to' => $technician->id, 'shift_id' => $shift->id, 'planned_start' => $pm ? $now->subHours(26)->utc() : $due,
                'status' => $approved ? 'completed' : ($awaiting || $pm ? 'in_progress' : 'pending'),
                'start_time' => $approved ? $now->subDays(2)->utc() : ($awaiting || $pm ? $now->subHours(2)->utc() : null),
                'end_time' => $approved ? $now->subDays(2)->addHours(2)->utc() : null,
                'pm_level' => $pm ? 'PM3' : null,
                'work_description' => $approved ? 'یاتاقان تعویض و خط پس از آزمون تحویل تولید شد.' : null,
            ]);
            if ($pm) {
                $order->pmResults()->create(['pm_checklist_item_id' => $checklist->id, 'result' => 'ok', 'notes' => 'حسگر پس از تمیزکاری، کاشی نمونه را درست شمرد.']);

                continue;
            }

            $request->update(['status' => $approved ? 'completed' : ($awaiting ? 'in_progress' : 'reviewed'), 'has_problem' => true]);
            $request->technicalReview()->create([
                'source_request_id' => $request->id, 'factory_id' => $factory->id, 'section_id' => $section->id,
                'reviewer_id' => $supervisor->id, 'reviewer_name' => $supervisor->name, 'confirmed' => true,
                'reason' => 'عیب در بازدید اولیه تأیید شد.', 'reviewed_at' => ($approved ? $now->subDays(2)->subHour() : $now->subHours(3))->utc(),
            ]);

            $reserved = $code === 'PRESS';
            if ($approved) {
                $part->recordMovement(-1, $manager, 'تحویل یک یاتاقان برای دستور کار بالمیل.');
                $order->parts()->create(['part_name' => $partName, 'quantity' => 1, 'cost_amount' => $part->unit_cost]);
                $order->labors()->create(['user_id' => $technician->id, 'duration_minutes' => 120, 'cost_amount' => 1500000]);
            }
            $order->partRequests()->create([
                'section_id' => $section->id, 'requested_by' => $supervisor->id, 'part_name' => $partName, 'part_code' => $part->code,
                'spare_part_id' => $part->id, 'quantity' => $reserved ? 2 : 1,
                'status' => $approved ? 'fulfilled' : ($reserved ? 'approved' : 'pending'),
                'received_at' => $approved ? $now->subDays(2)->utc() : null,
                'justification' => 'تأمین قطعه برای رفع عیب گزارش‌شده در خط کاشی.',
            ]);
            if ($awaiting || $approved) {
                $report = [
                    'attributes' => [
                        'work_description' => $approved ? $order->work_description : 'بازرسی رولر خروجی انجام شد؛ گزارش آمادهٔ بررسی است.',
                        'start_time' => $order->start_time,
                        'end_time' => $order->end_time ?? $now->subHours(1)->utc()->toDateTimeString(),
                        'completed_tasks' => [],
                        'handover_receiver' => $operator->name,
                        'handover_unit' => 'تولید',
                    ],
                    'labors' => $approved ? [['user_id' => $technician->id, 'duration_minutes' => 120, 'cost_amount' => 1500000]] : [],
                    'parts' => $approved ? [['part_name' => $partName, 'quantity' => 1, 'cost_amount' => $part->unit_cost]] : [],
                    'attachments' => [],
                ];
                $closeout = $order->closeouts()->create([
                    'section_id' => $section->id, 'submitted_by' => $technician->id, 'submitter_name' => $technician->name,
                    'manager_required' => $awaiting, 'state' => $approved ? WorkOrderCloseout::APPROVED : WorkOrderCloseout::MANAGER, 'report' => $report,
                ]);
                $closeout->decisions()->create([
                    'reviewer_id' => $supervisor->id, 'reviewer_name' => $supervisor->name, 'step' => WorkOrderCloseout::SUPERVISOR, 'decision' => 'approved',
                    'reason' => 'گزارش فنی و تحویل تجهیز بررسی شد.', 'created_at' => ($approved ? $now->subDays(2)->addHours(2) : $now->subHour())->utc(),
                ]);
            }
            if ($awaiting) {
                $order->permits()->create([
                    'permit_type' => 'general', 'permit_number' => 'DEMO-PTW-KILN-01',
                    'work_description' => 'بازرسی فنی بخش خروجی کوره رولری',
                    'hazards_identified' => 'سطح داغ و تجهیزات متحرک',
                    'precautions' => 'نمونهٔ آموزشی؛ جایگزین مجوز واقعی یا دستورالعمل ایمنی نیست.',
                    'status' => 'closed', 'issued_by' => $supervisor->id, 'approved_by' => $manager->id,
                    'valid_from' => $now->subHours(3)->utc(), 'valid_until' => $now->utc(), 'closed_at' => $now->subHour()->utc(),
                ]);
            }
        }
    }

    private function office(Factory $factory, array $people, CarbonImmutable $now): void
    {
        $author = $people['clerk']['user'];
        $first = $people['supervisor']['user'];
        $manager = $people['manager']['user'];

        foreach ([
            ['هماهنگی توقف برنامه‌ای کوره رولری', 'زمان پیشنهادی برای بازرسی رولرهای خروجی با واحد تولید هماهنگ شود.', 'internal', AutomationLetter::REGISTERED],
            ['درخواست پیش‌فاکتور رولر سرامیکی', 'مشخصات قطعهٔ آزمایشی جهت استعلام آماده شده است؛ این نامه واقعاً ارسال نمی‌شود.', 'outgoing', AutomationLetter::DRAFT],
            ['پاسخ فرضی تأمین‌کنندهٔ کیت آب‌بندی پرس', 'پاسخ نمونه بررسی و در دبیرخانه بایگانی شد.', 'incoming', AutomationLetter::ARCHIVED],
            ['پیگیری افت فشار مدار پرس', 'نتیجهٔ بازدید اولیه به مدیر نگهداری ارجاع شود.', 'internal', AutomationLetter::REGISTERED],
        ] as $i => [$subject, $body, $direction, $status]) {
            $draft = $status === AutomationLetter::DRAFT;
            $archived = $status === AutomationLetter::ARCHIVED;
            $letter = (new AutomationLetter([
                'subject' => $subject, 'body' => $body, 'direction' => $direction, 'confidentiality' => $i === 3 ? 'confidential' : 'internal',
                'priority' => $i === 0 ? 'urgent' : 'normal', 'due_on' => $now->addDays($i === 0 ? -1 : 3)->toDateString(),
                'external_party' => $direction !== 'internal' ? 'تأمین قطعات خطوط کاشی شرق (فرضی)' : null,
            ]))->forceFill([
                'factory_id' => $factory->id, 'author_id' => $author->id,
                'status' => $status, 'registry_serial' => $draft ? null : $i + 1,
                'assignee_id' => $draft ? null : ($i === 3 ? $manager->id : $first->id),
                'registered_at' => $draft ? null : $now->subHours(4)->utc(),
                'read_at' => $archived ? $now->subHours(3)->utc() : null,
                'archived_at' => $archived ? $now->subHours(2)->utc() : null,
            ]);
            $letter->save();

            $events = [['draft_created', $author, null, null, 5]];
            if (! $draft) {
                $events[] = ['registered', $author, $first, 'برای بررسی واحد تعمیرات.', 4];
            }
            if ($archived || $i === 3) {
                $events[] = ['read', $first, null, null, 3];
                $events[] = $archived ? ['archived', $first, null, 'پیگیری نامه تکمیل شد.', 2] : ['forwarded', $first, $manager, 'جهت تصمیم‌گیری مدیر نت.', 2];
            }
            foreach ($events as [$type, $actor, $recipient, $note, $hoursAgo]) {
                $letter->events()->create(['type' => $type, 'actor_id' => $actor->id, 'recipient_id' => $recipient?->id, 'note' => $note, 'created_at' => $now->subHours($hoursAgo)->utc()]);
            }
        }
    }

    private function humanResources(Factory $factory, array $people, CarbonImmutable $now): void
    {
        $device = AttendanceDevice::create(['factory_id' => $factory->id, 'code' => 'DEMO-GATE', 'name' => 'دستگاه شبیه‌سازی‌شدهٔ ورودی سالن تولید', 'timezone' => 'Asia/Tehran', 'is_active' => true]);
        foreach (['operator', 'technician', 'supervisor'] as $i => $key) {
            $employee = $people[$key]['employee'];
            $externalId = "DEMO-P-$i";
            $device->mappings()->create(['factory_id' => $factory->id, 'employee_id' => $employee->id, 'external_employee_id' => $externalId, 'is_active' => true]);
            foreach (['in' => 6, 'out' => 14] as $direction => $hour) {
                app(RecordAttendanceEvent::class)->handle($factory, $device->id, "DEMO-EVENT-$i-$direction", $externalId, $now->subDay()->setTime($hour, $i * 3), $direction);
            }
        }

        $decider = $people['hr']['user'];
        foreach ([
            ['operator', 'annual', 'pending', 3, 'مرخصی روزانه پس از تحویل شیفت پرس.'],
            ['technician', 'annual', 'approved', 6, 'مرخصی پس از پایان نوبت سرویس بالمیل.'],
            ['clerk', 'other', 'rejected', 9, 'درخواست مرخصی روزانهٔ دبیرخانه.'],
        ] as [$key, $kind, $status, $days, $reason]) {
            $employee = $people[$key]['employee'];
            $day = $now->addDays($days)->toDateString();
            $decided = $status !== 'pending';
            (new LeaveRequest)->forceFill([
                'factory_id' => $factory->id, 'employee_id' => $employee->id, 'requested_by' => $employee->user_id,
                'kind' => $kind, 'status' => $status, 'starts_on' => $day, 'ends_on' => $day, 'reason' => $reason,
                'decided_by' => $decided ? $decider->id : null, 'decider_name' => $decided ? $decider->name : null,
                'decided_at' => $decided ? $now->utc() : null, 'decision_reason' => $status === 'rejected' ? 'برای همان روز پوشش دبیرخانه فراهم نیست.' : null,
            ])->save();
        }
    }
}
