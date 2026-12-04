# Spec: Roles, Sections, Breakdown Review Flow & Shift Management

## Purpose

Covers the people and time layer of the CMMS: who can do what (roles/permissions), which department a breakdown belongs to (sections), how the section manager reviews and closes or escalates a report (breakdown review flow), and the three-shift system with admin-assigned shift records.

---

## Database Schema

### Table: sections

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| factory_id | FK to factories | tenant scope |
| name | string | e.g. تأسیسات برق, مکانیک |
| code | string nullable | |
| manager_id | FK to users nullable | responsible manager |
| created_at / updated_at | timestamps | |

### Alter: users table

| Column | Type | Notes |
|--------|------|-------|
| section_id | FK to sections nullable | department the user belongs to |

### Alter: work_requests table (extend existing)

| Column | Type | Notes |
|--------|------|-------|
| reported_section_id | FK to sections nullable | section where breakdown occurred (selected by reporter) |
| section_id | FK to sections nullable | section routed to (auto-set from reported_section_id) |
| has_problem | boolean nullable | set by section manager during review |
| close_note | text nullable | explanation if no problem found |
| technical_notes | text nullable | manager's technical findings |
| root_cause | string nullable | |
| work_priority | enum: normal/sensitive/critical nullable | manager's technical severity |

### Alter: work_orders table (extend existing)

| Column | Type | Notes |
|--------|------|-------|
| shift_id | FK to shifts nullable | active shift at order creation time |
| deferred_to_shift_id | FK to shifts nullable | target shift when deferred |
| repair_requires_manpower | boolean default false | |
| estimated_repair_hours | unsignedInteger nullable | stored, not shown in form yet |

### Table: part_requests

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| work_order_id | FK to work_orders | |
| section_id | FK to sections | requesting section (must match work order's section) |
| requested_by | FK to users | |
| part_name | string | |
| quantity | unsignedInteger default 1 | |
| justification | text nullable | |
| status | enum: pending/approved/rejected/fulfilled default pending | |
| created_at / updated_at | timestamps | |

### Table: shifts

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| factory_id | FK to factories | |
| name | string | شیفت صبح / عصر / شب |
| start_time | time | |
| end_time | time | |
| crosses_midnight | boolean default false | true for night shift |
| created_at / updated_at | timestamps | |

### Table: user_shifts

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| user_id | FK to users | |
| shift_id | FK to shifts | |
| section_id | FK to sections | |
| shift_type | enum: fixed/rotating default fixed | |
| effective_from | date | |
| effective_until | date nullable | |
| created_by | FK to users | admin who made the assignment |
| created_at / updated_at | timestamps | |

---

## Roles & Permissions (Spatie — already installed)

| Role | Key Permissions |
|------|----------------|
| reporter | create_work_request |
| section_manager | create_work_request, review_work_request (own section), close_work_request (own section), create_part_request (own section), defer_work_order (own section) |
| maintenance_planner | all of the above + manage_pm_schedules, view_kpi_dashboard |
| maintenance_admin | all permissions + manage_equipment_families, manage_shifts, manage_sections |

Section ownership rule: `section_manager` can only act on work requests/orders where `section_id = auth()->user()->section_id`.

---

## Breakdown Review Flow

1. **Any user** submits a WorkRequest → selects `reported_section_id`, describes issue
2. System auto-sets `section_id = reported_section_id`, `status = assigned` (if section has manager)
3. Section manager receives a database notification
4. Section manager opens ReviewWorkRequestAction:
   - **No problem**: enters `close_note`, status → `closed_no_issue`
   - **Problem found**: fills `technical_notes`, `root_cause`, `work_priority`, status → `reviewed`
5. If problem: planner/admin creates WorkOrder (or auto-created) → section manager completes it
6. If parts needed: section manager creates PartRequest (own section only)
7. If cannot finish in shift: section manager defers via DeferWorkOrderAction → status → `deferred`

---

## Shift System

Three standard shifts seeded per factory:
- **شیفت صبح**: 06:00–14:00
- **شیفت عصر**: 14:00–22:00
- **شیفت شب**: 22:00–06:00 (crosses_midnight = true)

Admin assigns shifts to users via UserShiftResource. No attendance system integration yet.

ShiftResolver determines current active shift by comparing `now()` with shift start/end times, handling midnight crossover.

Work orders auto-stamp `shift_id` at creation time via ShiftResolver.

---

## Filament Resources

### SectionResource
- Path: App\Filament\Maintenance\Resources\Section\
- Visible to: maintenance_admin only
- Form: name, code, manager_id Select (tenant users)
- Table: name, manager.name, users count

### ShiftResource
- Path: App\Filament\Maintenance\Resources\Shift\
- Visible to: maintenance_admin only
- Form: name, start_time TimePicker, end_time TimePicker, crosses_midnight Toggle
- Table: name, start_time, end_time, crosses_midnight badge

### UserShiftResource
- Path: App\Filament\Maintenance\Resources\UserShift\
- Visible to: maintenance_admin only
- Form: user_id Select, section_id Select, shift_id Select, shift_type Select, effective_from DatePicker, effective_until DatePicker

### WorkRequestResource additions
- reported_section_id: Select (tenant sections) — required, label: بخش مربوطه به خرابی
- ReviewWorkRequestAction: visible when auth user section_id = record section_id AND status = assigned

### WorkOrderResource additions
- DeferWorkOrderAction: visible to section_manager of matching section, status = pending or in_progress
- Waiting list page: filtered view of deferred work orders, section-scoped for section_managers

---

## Services

### App\Services\Cmms\ShiftResolver
- `currentShiftFor(Factory $factory): ?Shift` — returns active shift based on now()
- `activeShiftForUser(User $user, ?Carbon $at = null): ?UserShift` — returns user's shift assignment at given time

---

## Correctness Properties (PBT)

- P1: A section manager can only review work requests where section_id = their own section_id.
- P2: A part request's section_id always matches the work_order's work_request's section_id.
- P3: ShiftResolver never returns a shift that doesn't belong to the given factory.
- P4: A deferred work order always has deferred_to_shift_id set (not null) when status = deferred.
- P5: estimated_repair_hours is stored in the DB but its absence from the form does not prevent work order completion.
- P6: User can only belong to one active shift assignment per section at any given date (enforced by effective_from/effective_until overlap check).
