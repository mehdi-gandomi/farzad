# Tasks

Implementation tasks for the CMMS Maintenance Panel change.
All code lives under `App\Filament\Maintenance` (resources/widgets) and `App\Models` (Eloquent).

> **Namespace note**: The master spec doc (`kiro-cmms-complete-code-spec-v2.md`) uses `App\Filament\Pm` — this project uses `App\Filament\Maintenance` instead (confirmed from `MaintenancePanelProvider`).

---

## Phase 1: Data Foundation

### Task 1.1 — Migration: create equipment_families table
- [x] `php artisan make:migration create_equipment_families_table`
- Columns: `id`, `name` string, `code` string unique, `description` text nullable, timestamps

### Task 1.2 — Migration: create failure_modes table
- [x] `php artisan make:migration create_failure_modes_table`
- Columns: `id`, `equipment_family_id` FK→equipment_families (nullOnDelete), `title` string, `code` string nullable, `severity` enum(low/medium/high/critical) default medium, timestamps

### Task 1.3 — Migration: create locations table
- [x] `php artisan make:migration create_locations_table`
- Columns: `id`, `factory_id` FK→factories, `parent_id` FK→locations nullable (self-referencing), `name` string, `code` string nullable, timestamps

### Task 1.4 — Migration: extend equipment table
- [x] `php artisan make:migration add_cmms_columns_to_equipment_table`
- Add: `code` string unique nullable, `equipment_family_id` FK→equipment_families nullable, `location_id` FK→locations nullable, `serial_number` string nullable, `installation_date` date nullable
- All nullable — existing rows unaffected

### Task 1.5 — Model: EquipmentFamily
- [x] Create `App\Models\EquipmentFamily`
- Fillable: `name`, `code`, `description`
- Relationships: `failureModes()` HasMany FailureMode, `equipment()` HasMany Equipment, `maintenanceTasks()` HasMany MaintenanceTask

### Task 1.6 — Model: FailureMode
- [x] Create `App\Models\FailureMode`
- Fillable: `equipment_family_id`, `title`, `code`, `severity`
- Relationships: `equipmentFamily()` BelongsTo, `workRequests()` HasMany WorkRequest

### Task 1.7 — Model: Location
- [x] Create `App\Models\Location`
- Fillable: `factory_id`, `parent_id`, `name`, `code`
- Relationships: `factory()` BelongsTo Factory, `parent()` BelongsTo Location (self), `children()` HasMany Location (self), `equipment()` HasMany Equipment

### Task 1.8 — Model: Equipment (extend existing)
- [x] Add to `#[Fillable]` attribute: `code`, `equipment_family_id`, `location_id`, `serial_number`, `installation_date`
- [x] Add relationships: `equipmentFamily()` BelongsTo, `location()` BelongsTo, `workRequests()` HasMany WorkRequest

### Task 1.9 — Seeder: FarzadTileEquipmentFamiliesSeeder
- [x] Create seeder with 5 families and Persian failure modes:
  - بالمیل: شکستگی آستر, نشتی دوغاب, خرابی موتور, خرابی گیربکس
  - کوره تونلی: خرابی مشعل, انسداد رولیک, خرابی فن, خرابی ترموکوپل
  - پرس: خرابی پمپ هیدرولیک, خرابی قالب, خرابی سیلندر
  - اسپری درایر: انسداد نازل, خرابی پمپ, خرابی فیلتر
  - خط لعاب: انسداد لوله, خرابی موتور نوار, خرابی پمپ لعاب

---

## Phase 2: Work Requests & Work Orders

### Task 2.1 — Migration: create work_requests table
- [x] Columns: `id`, `factory_id` FK→factories, `equipment_id` FK→equipment, `failure_mode_id` FK→failure_modes nullable, `request_type` enum(breakdown/service/improvement) default breakdown, `priority` enum(low/medium/high/emergency) default medium, `description` text nullable, `status` enum(open/assigned/in_progress/completed/cancelled) default open, `requested_by` FK→users, timestamps

### Task 2.2 — Migration: create work_orders table
- [x] Columns: `id`, `work_request_id` FK→work_requests unique (enforces one-to-one), `assigned_to` FK→users nullable, `status` enum(pending/in_progress/completed/cancelled) default pending, `planned_start` datetime nullable, `start_time` datetime nullable, `end_time` datetime nullable, `delay_reason` enum(lack_of_parts/line_operating/manpower_busy/contractor_wait) nullable, `notes` text nullable, timestamps

### Task 2.3 — Migration: create work_order_labors table
- [x] Columns: `id`, `work_order_id` FK→work_orders cascadeDelete, `user_id` FK→users, `duration_minutes` unsignedInteger, timestamps

### Task 2.4 — Migration: create work_order_parts table
- [x] Columns: `id`, `work_order_id` FK→work_orders cascadeDelete, `part_name` string, `quantity` unsignedInteger default 1, timestamps

### Task 2.5 — Migration: create work_order_attachments table
- [x] Columns: `id`, `work_order_id` FK→work_orders cascadeDelete, `path` string, timestamps

### Task 2.6 — Models: WorkRequest, WorkOrder, WorkOrderLabor, WorkOrderPart, WorkOrderAttachment
- [x] `WorkRequest`: fillable all columns; relationships: `equipment()`, `failureMode()`, `workOrder()` HasOne, `requester()` BelongsTo User
- [x] `WorkOrder`: fillable all columns; relationships: `workRequest()`, `assignee()`, `labors()` HasMany, `parts()` HasMany, `attachments()` HasMany
- [x] `WorkOrderLabor`, `WorkOrderPart`, `WorkOrderAttachment`: fillable + `workOrder()` BelongsTo

### Task 2.7 — Filament Resource: WorkRequestResource
- [x] Create `App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource`
- Navigation: icon `heroicon-o-wrench-screwdriver`, label `درخواست‌های تعمیر`
- Tenant scope: filter `factory_id = Filament::getTenant()->id` via `getEloquentQuery()`
- **Form (zero-typing)**:
  - `equipment_id`: Select, options from tenant equipment (`code` label), searchable, `->live()`, `afterStateUpdated` resets `failure_mode_id`
  - `failure_mode_id`: Select, options closure: `FailureMode::where('equipment_family_id', Equipment::find($get('equipment_id'))?->equipment_family_id)->pluck('title','id')`
  - `request_type`: Select (breakdown/service/improvement)
  - `priority`: Select (low/medium/high/emergency) default medium
  - `description`: Textarea optional rows=2
- Read `request()->query('equipment_id')` as default for `equipment_id` (supports QR scan redirect)
- **Table**: equipment.code, equipment.name, failureMode.title, priority badge, status badge, created_at
- **Table action**: `CreateWorkOrderAction` — creates a WorkOrder from an open WorkRequest

### Task 2.8 — Filament Resource: WorkOrderResource
- [x] Create `App\Filament\Maintenance\Resources\WorkOrder\WorkOrderResource`
- Navigation: icon `heroicon-o-clipboard-document-check`, label `دستور کارها`
- Tenant scope via `workRequest.factory_id`
- **Table**: id, equipment name (via `workRequest.equipment.name`), priority badge, status badge, `assigned_to` name, `planned_start`
- **Table row action**: `CompleteWorkOrderAction` (see Task 2.9)

### Task 2.9 — CompleteWorkOrderAction (multi-tab modal)
- [x] Create `App\Filament\Maintenance\Resources\WorkOrder\Actions\CompleteWorkOrderAction`
- `Action::make('completeWorkOrder')`, label `ثبت گزارش پایان کار`, icon `heroicon-o-check-badge`, color success
- Form: `Tabs::make()->tabs([...])`
  - **Tab 1** `چک‌لیست کارهای انجام‌شده`: `CheckboxList::make('completed_tasks')`, options from `MaintenanceTask::where('equipment_family_id', $record->workRequest->equipment->equipment_family_id)->pluck('title','id')`
  - **Tab 2** `نیروی انسانی (نفر-ساعت)`: `Repeater::make('labors')` → `user_id` Select (User options), `duration_minutes` TextInput numeric
  - **Tab 3** `قطعات یدکی مصرف‌شده`: `Repeater::make('parts')` → `part_name` TextInput, `quantity` TextInput numeric default 1
  - **Tab 4** `تأخیر و مستندات`: `delay_reason` Select nullable, `attachments` FileUpload multiple directory `work-orders/attachments`
- Action handler:
  1. `$record->update(['status'=>'completed','end_time'=>now(),'delay_reason'=>$data['delay_reason']??null])`
  2. `foreach($data['labors']??[] as $l) $record->labors()->create($l)`
  3. `foreach($data['parts']??[] as $p) $record->parts()->create($p)`
  4. Store uploaded files → `foreach attachments: $record->attachments()->create(['path'=>$path])`
  5. `$record->workRequest->update(['status'=>'completed'])`

---

## Phase 3: PM Scheduling

### Task 3.1 — Migration: create maintenance_tasks table
- [x] Columns: `id`, `equipment_family_id` FK→equipment_families, `title` string, `estimated_minutes` unsignedInteger nullable, timestamps

### Task 3.2 — Migration: create pm_schedules table
- [x] Columns: `id`, `factory_id` FK→factories, `equipment_id` FK→equipment, `equipment_family_id` FK→equipment_families, `title` string, `frequency_type` enum(daily/weekly/monthly/hours_based), `frequency_value` unsignedInteger, `last_generated_at` datetime nullable, `next_due_at` datetime nullable, `is_active` boolean default true, timestamps

### Task 3.3 — Models: MaintenanceTask, PmSchedule
- [x] `MaintenanceTask`: fillable `equipment_family_id`, `title`, `estimated_minutes`; `equipmentFamily()` BelongsTo
- [x] `PmSchedule`: fillable all columns; `factory()`, `equipment()`, `equipmentFamily()` BelongsTo

### Task 3.4 — Filament Resource: MaintenanceTaskResource
- [x] Create `App\Filament\Maintenance\Resources\MaintenanceTask\MaintenanceTaskResource`
- Navigation: icon `heroicon-o-list-bullet`, label `وظایف نگهداری`
- Form: `equipment_family_id` Select, `title` TextInput, `estimated_minutes` TextInput numeric
- Table: `title`, `equipmentFamily.name`, `estimated_minutes`

### Task 3.5 — Filament Resource: PmScheduleResource
- [x] Create `App\Filament\Maintenance\Resources\PmSchedule\PmScheduleResource`
- Navigation: icon `heroicon-o-calendar-days`, label `برنامه‌های PM`
- Tenant-scoped by `factory_id`
- Form: `equipment_id` Select (tenant-scoped), `title` TextInput, `frequency_type` Select, `frequency_value` TextInput numeric, `is_active` Toggle
- Table: `title`, `equipment.name`, `frequency_type`, `next_due_at`, `is_active` badge

### Task 3.6 — Artisan Command: GenerateDuePmWorkOrders
- [x] Create `App\Console\Commands\GenerateDuePmWorkOrders`
- Logic:
  1. `PmSchedule::where('is_active',true)->where('next_due_at','<=',now())->get()`
  2. For each: create `WorkRequest` (request_type=service, priority=medium, factory_id from schedule), create `WorkOrder` (status=pending)
  3. Update `last_generated_at = now()`, compute `next_due_at` from frequency_type + frequency_value
- Register in `routes/console.php`: `Schedule::command(GenerateDuePmWorkOrders::class)->dailyAt('06:00')`

---

## Phase 4: QR Codes & Mobile

### Task 4.1 — Install composer dependency
- [x] `composer require lara-zeus/qr`
- **Why lara-zeus/qr over simplesoftwareio/simple-qrcode**: This project uses Filament v5. `lara-zeus/qr` is a native Filament form field that generates styled QR codes (color, gradient, eye shape) with full v5 support (100/100 package health, actively maintained). It replaces the need to inject raw SVG into a Blade view — the QR is rendered directly in a Filament modal field.
- **jeffersongoncalves/filament-qrcode-field** was evaluated but rejected — it scans QR codes via camera into a text input, not generates printable ones.

### Task 4.2 — Extend existing EquipmentResource
- [x] Add to `EquipmentForm`: `code` TextInput (unique), `equipment_family_id` Select (EquipmentFamily options), `serial_number` TextInput, `installation_date` DatePicker, `location_id` Select (tenant-scoped Location options)
- [x] Add to `EquipmentTable`: `code` column (sortable/searchable), `equipmentFamily.name` column
- [x] Add `PrintAssetQrCardAction::make()` to table `->recordActions()`

### Task 4.3 — PrintAssetQrCardAction
- [x] Create `App\Filament\Maintenance\Resources\Equipment\Actions\PrintAssetQrCardAction`
- `Action::make('printQrCard')`, label `چاپ شناسنامه و QR Code`, icon `heroicon-o-qr-code`, color info
- `modalHeading`: `"کارت شناسنامه تجهیز: {$record->code}"`
- `modalContent`: use `lara-zeus/qr` `QrCode` form field inside the action's `->form([])`:
  ```php
  use LaraZeus\Qr\Forms\Components\QrCode;

  ->form([
      QrCode::make('qr')
          ->value(fn () => route('cmms.mobile.scan', ['code' => $record->code]))
          ->size(200),
  ])
  ```
- `->modalSubmitAction(false)`
- Remove the Blade view dependency — the QR is rendered by the Filament field directly in the modal

### Task 4.4 — Blade view: qr-card-modal
- [x] Create `resources/views/filament/maintenance/components/qr-card-modal.blade.php`
- Minimal view: show equipment name, code, location
- The QR itself is rendered by lara-zeus/qr inside the Filament modal form (see Task 4.3)
- Add a print button via a simple JS action for browser printing if needed

### Task 4.5 — MobileAssetScannerController
- [x] Create `App\Http\Controllers\Cmms\MobileAssetScannerController`
- `handleScan(string $code)`:
  ```php
  $equipment = Equipment::where('code', $code)->firstOrFail();
  $factory = $equipment->owningFactory;
  return redirect()->route('filament.maintenance.resources.work-requests.create', [
      'tenant' => $factory->slug,
      'equipment_id' => $equipment->id,
  ]);
  ```

### Task 4.6 — Register route
- [x] In `routes/web.php`:
  ```php
  Route::get('/cmms/scan/{code}', [\App\Http\Controllers\Cmms\MobileAssetScannerController::class, 'handleScan'])
      ->name('cmms.mobile.scan');
  ```

---

## Phase 5: Reliability KPI Widgets

### Task 5.1 — ReliabilityCalculatorService
- [x] Create `App\Services\Cmms\ReliabilityCalculatorService`
- Based on exact implementation in `kiro-cmms-complete-code-spec-v2.md` §1.1:
  - `calculateMtbf(int $equipmentId, ?Carbon $start, ?Carbon $end): float`
  - `calculateMttr(int $equipmentId, ?Carbon $start, ?Carbon $end): float`
  - `calculateAvailability(int $equipmentId, ?Carbon $start, ?Carbon $end): float`
  - `getParetoTopEquipment(int $limit=10, ?Carbon $start, ?Carbon $end): Collection`
- Table name: `equipment` (not `equipments`) — adjust the join in `getParetoTopEquipment`
- Add DB indexes: `work_requests.equipment_id`, `work_orders.created_at`, `work_requests.factory_id`

### Task 5.2 — Widget: ReliabilityKpiOverviewWidget
- [x] Create `App\Filament\Maintenance\Widgets\ReliabilityKpiOverviewWidget`
- Based on `kiro-cmms-complete-code-spec-v2.md` §1.2 — adapt namespace to `App\Filament\Maintenance\Widgets`
- `getStats()`: compute factory-wide averages across all tenant equipment for last 30 days
- Stats (Persian labels, colors as specified in spec doc)
- Widget is auto-discovered by `MaintenancePanelProvider` via `discoverWidgets`

### Task 5.3 — Widget: EquipmentParetoChartWidget
- [x] Create `App\Filament\Maintenance\Widgets\EquipmentParetoChartWidget`
- Extends `Filament\Widgets\ChartWidget`
- Heading: `پارتو تجهیزات پرخرابی (90 روز اخیر)`
- `getData()`: call `ReliabilityCalculatorService::getParetoTopEquipment(10, now()->subDays(90), now())`, scoped to `Filament::getTenant()`
- Chart type: bar; labels = equipment codes; dataset = `total_downtime_hours`

---

## Phase 6: Supporting Filament Resources

### Task 6.1 — Filament Resource: LocationResource
- [x] Create `App\Filament\Maintenance\Resources\Location\LocationResource`
- Navigation: icon `heroicon-o-map-pin`, label `مکان‌ها`
- Tenant-scoped by `factory_id`
- Form: `name` TextInput, `code` TextInput, `parent_id` Select (same-factory Locations, nullable)
- Table: `name`, `code`, `parent.name`, equipment count badge

### Task 6.2 — Filament Resource: EquipmentFamilyResource
- [x] Create `App\Filament\Maintenance\Resources\EquipmentFamily\EquipmentFamilyResource`
- Navigation: icon `heroicon-o-rectangle-group`, label `خانواده تجهیزات`
- Form: `name` TextInput, `code` TextInput, `description` Textarea
- Table: `name`, `code`, failure_modes count badge
- Relation manager: `FailureModesRelationManager` (inline CRUD on edit page)
  - Columns: `title`, `severity` badge
  - Form: `title` TextInput, `code` TextInput nullable, `severity` Select

---

---

## Phase 7: Roles, Permissions & Access Control

The project already has `spatie/laravel-permission` installed (confirmed from migrations). This phase maps the CMMS workflow to concrete roles and gates.

### Task 7.1 — Define CMMS roles and permissions seeder
- [x] Create `CmmsRolesAndPermissionsSeeder`
- **Roles** (scoped per factory-panel via `FactoryPanelAccess`):
  - `reporter` — any factory worker; can submit breakdown reports only
  - `section_manager` — responsible for a department/section; can review, complete, close, and request parts for their own section
  - `maintenance_planner` — creates/manages work orders, assigns technicians
  - `maintenance_admin` — full CMMS access within the factory tenant
- **Permissions**:
  - `create_work_request` — reporter, section_manager, maintenance_planner, maintenance_admin
  - `review_work_request` — section_manager (own section only), maintenance_planner, maintenance_admin
  - `close_work_request` — section_manager (own section only), maintenance_planner, maintenance_admin
  - `create_part_request` — section_manager (own section only), maintenance_admin
  - `defer_work_order` — section_manager (own section only), maintenance_planner, maintenance_admin
  - `manage_pm_schedules` — maintenance_planner, maintenance_admin
  - `manage_equipment_families` — maintenance_admin
  - `manage_shifts` — maintenance_admin
  - `view_kpi_dashboard` — maintenance_planner, maintenance_admin
- Register seeder in `DatabaseSeeder`

### Task 7.2 — Section model and department assignment
- [x] Add `section_id` FK→sections to `users` table (nullable) — links a user to their responsible section
- [x] Create `sections` table: `id`, `factory_id` FK→factories, `name` string (e.g. "تأسیسات برق", "مکانیک"), `code` string nullable, `manager_id` FK→users nullable, timestamps
- [x] Create `App\Models\Section`: fillable `factory_id`, `name`, `code`, `manager_id`; relationships: `factory()`, `manager()` BelongsTo User, `users()` HasMany User
- [x] Add `section_id` FK→sections nullable to `users` table via migration

### Task 7.3 — Extend work_requests with section routing
- [x] Add `section_id` FK→sections nullable to `work_requests` table (the section the report is routed to)
- [x] Add `reported_section_id` FK→sections nullable (the section where the breakdown occurred — selected by reporter)
- [x] Update `WorkRequest` model fillable and add `section()`, `reportedSection()` BelongsTo relationships
- **Routing logic**: when a work request is created, if `reported_section_id` is set and that section has a `manager_id`, auto-set `section_id = reported_section_id` and `status = assigned`

### Task 7.4 — WorkRequest form: open to all roles, section picker
- [x] Update `WorkRequestResource` form:
  - Remove role gate from create page — any authenticated panel user can submit
  - Add `reported_section_id`: Select (tenant sections), label `بخش مربوطه به خرابی`, required
  - `equipment_id` is required
  - Add `description`: Textarea required (reporter describes what they saw)
- [x] Gate `CreateWorkOrderAction` and `CompleteWorkOrderAction` behind `review_work_request` permission
- [x] Gate `create_part_request` behind permission AND policy: `auth()->user()->section_id === $workOrder->workRequest->section_id`

### Task 7.5 — SectionResource (admin only)
- [x] Create `App\Filament\Maintenance\Resources\Section\SectionResource`
- Navigation: icon `heroicon-o-building-office`, label `بخش‌ها و واحدها`
- Visible only to `maintenance_admin` role
- Form: `name` TextInput, `code` TextInput, `manager_id` Select (tenant users), `factory_id` hidden (auto from tenant)
- Table: `name`, `manager.name`, users count badge

### Task 7.6 — Section manager review flow
- [x] Add `ReviewWorkRequestAction` on WorkRequestResource table:
  - Visible only when `auth()->user()->section_id === $record->section_id` AND status is `assigned`
  - Modal form:
    - `has_problem`: Radio (بله / خیر)
    - If no problem: `close_note` Textarea required → sets status=`closed_no_issue`
    - If problem: `technical_notes` Textarea, `root_cause` TextInput, `priority` Select (normal=معمولی / sensitive=حساس / critical=فوق‌حساس)
  - On submit: update work_request `status = reviewed`, create or update linked work_order with priority and notes

### Task 7.7 — Part request with section ownership gate
- [x] Create `part_requests` table migration:
  - `id`, `work_order_id` FK→work_orders, `section_id` FK→sections (requesting section), `requested_by` FK→users, `part_name` string, `quantity` unsignedInteger default 1, `justification` text nullable, `status` enum(pending/approved/rejected/fulfilled) default pending, timestamps
- [x] Create `App\Models\PartRequest` model with relationships
- [x] Create `PartRequestResource` or inline `RelationManager` on WorkOrderResource
  - Gate create: `auth()->user()->can('create_part_request') && auth()->user()->section_id === $record->workRequest->section_id`
  - A section manager from section A cannot create a part request for a work order belonging to section B

### Task 7.8 — Shift deferral
- [x] Add `deferred_to_shift_id` FK→shifts nullable to `work_orders` table (see Phase 9 for shifts model)
- [x] Add `DeferWorkOrderAction` on WorkOrderResource:
  - Visible only to `section_manager` of the work order's section AND status is `in_progress` or `pending`
  - Modal: `shift_id` Select (upcoming shifts), `defer_note` Textarea optional
  - On submit: set `status = deferred`, `deferred_to_shift_id = $data['shift_id']`
  - Deferred work orders appear in a **Waiting List** view filtered by `status = deferred`

### Task 7.9 — Waiting List view
- [x] Add a custom Filament page or filtered table view `DeferredWorkOrdersPage` under `WorkOrderResource`
- Shows all `deferred` work orders for the current tenant
- Section managers see only their section's deferred orders
- `maintenance_admin` and `maintenance_planner` see all

---

## Phase 8: Breakdown Report Enhancements

### Task 8.1 — Extend work_requests with review fields
- [x] Add columns to `work_requests`:
  - `has_problem` boolean nullable
  - `close_note` text nullable
  - `technical_notes` text nullable
  - `root_cause` string nullable
  - `work_priority` enum(normal/sensitive/critical) nullable — distinct from existing `priority` (urgency); this is the technical severity after review

### Task 8.2 — Extend work_orders with repair fields
- [x] Add columns to `work_orders`:
  - `repair_requires_manpower` boolean default false
  - `estimated_repair_hours` unsignedInteger nullable (stored but not shown in form yet — per spec, 5-day window policy to be enforced later)
  - `deferred_to_shift_id` FK→shifts nullable (see Phase 9)

### Task 8.3 — Notifications: route report to section manager
- [x] On `WorkRequest` creation with a `section_id`, send a database notification to `section->manager`
- [x] Notification content: reporter name, section, breakdown description, timestamp
- [x] Display notifications in Filament top bar using the built-in notification bell

---

## Phase 9: Shift Management

### Task 9.1 — Migration: create shifts table
- [x] `php artisan make:migration create_shifts_table`
- Columns: `id`, `factory_id` FK→factories, `name` string (e.g. "شیفت صبح"), `start_time` time, `end_time` time, `crosses_midnight` boolean default false, timestamps
- Seed 3 standard shifts for each factory:
  - شیفت صبح: 06:00–14:00
  - شیفت عصر: 14:00–22:00
  - شیفت شب: 22:00–06:00 (crosses_midnight = true)

### Task 9.2 — Migration: create user_shifts table (admin-assignable)
- [x] `php artisan make:migration create_user_shifts_table`
- Columns: `id`, `user_id` FK→users, `shift_id` FK→shifts, `section_id` FK→sections, `shift_type` enum(fixed/rotating) default fixed, `effective_from` date, `effective_until` date nullable, `created_by` FK→users, timestamps
- Purpose: admin manually records which shift a user is assigned to and from which date

### Task 9.3 — Model: Shift and UserShift
- [x] `App\Models\Shift`: fillable `factory_id`, `name`, `start_time`, `end_time`, `crosses_midnight`; `factory()` BelongsTo, `userShifts()` HasMany
- [x] `App\Models\UserShift`: fillable all columns; `user()`, `shift()`, `section()` BelongsTo, `assignedBy()` BelongsTo User

### Task 9.4 — Helper: ShiftResolver
- [x] Create `App\Services\Cmms\ShiftResolver`
- `currentShiftFor(Factory $factory): ?Shift` — determines which shift is currently active based on `now()` and the factory's shifts
- `activeShiftForUser(User $user, ?Carbon $at = null): ?UserShift` — returns the user's active shift assignment at a given time
- Used by work-order creation to auto-stamp `shift_id` on work orders (optional enrichment)

### Task 9.5 — Filament Resource: ShiftResource (admin)
- [x] Create `App\Filament\Maintenance\Resources\Shift\ShiftResource`
- Navigation: icon `heroicon-o-clock`, label `شیفت‌ها`
- Visible only to `maintenance_admin`
- Tenant-scoped by `factory_id`
- Form: `name` TextInput, `start_time` TimePicker, `end_time` TimePicker, `crosses_midnight` Toggle
- Table: `name`, `start_time`, `end_time`, `crosses_midnight` badge

### Task 9.6 — Filament Resource: UserShiftResource (admin)
- [x] Create `App\Filament\Maintenance\Resources\UserShift\UserShiftResource`
- Navigation: icon `heroicon-o-user-group`, label `تخصیص شیفت کارکنان`
- Visible only to `maintenance_admin`
- Form:
  - `user_id` Select (tenant users)
  - `section_id` Select (tenant sections)
  - `shift_id` Select (tenant shifts)
  - `shift_type` Select (fixed/rotating)
  - `effective_from` DatePicker
  - `effective_until` DatePicker (optional)
- Table: user.name, section.name, shift.name, shift_type, effective_from, effective_until
- Filter by section and shift

### Task 9.7 — Add shift_id to work_orders (enrichment)
- [x] Add `shift_id` FK→shifts nullable to `work_orders` table
- On `WorkOrder` creation, auto-populate `shift_id` by calling `ShiftResolver::currentShiftFor(Filament::getTenant())`
- This allows future reporting to filter KPIs by shift

---

## Implementation Notes

- Filament v3 uses `->live()` instead of `->reactive()` for reactive form fields
- DB table is `equipment` (not `equipments`) — confirmed from existing migrations
- QR scan redirect uses `filament.maintenance.resources.work-requests.create` with `tenant` = factory slug
- All Persian labels should use `__()` for future i18n compatibility
- Add DB indexes on `work_orders.created_at`, `work_requests.equipment_id`, `work_requests.factory_id`, `work_requests.section_id` to support KPI and routing queries
- `spatie/laravel-permission` is already installed — do not re-install; only run the new seeder
- Section ownership gate for part requests must be enforced at both the Filament UI layer (hide action) AND the policy layer (`PartRequestPolicy`)
- `estimated_repair_hours` is stored in the DB but intentionally hidden from the completion form for now; expose it in a later iteration once the 5-day SLA policy is confirmed
