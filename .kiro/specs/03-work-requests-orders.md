# Spec: Work Requests and Work Orders

## Purpose

Covers the full corrective-maintenance lifecycle: an operator submits a work request (zero-typing), a planner converts it to a work order, technicians complete it via a multi-tab modal recording checklist items, labor hours, spare parts, and photo evidence.

## Database Schema

### Table: work_requests

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| factory_id | FK to factories | tenant scope |
| equipment_id | FK to equipment | |
| failure_mode_id | FK to failure_modes nullable | from family catalog |
| request_type | enum: breakdown/service/improvement | default breakdown |
| priority | enum: low/medium/high/emergency | default medium |
| description | text nullable | optional free text |
| status | enum: open/assigned/in_progress/completed/cancelled | default open |
| requested_by | FK to users | |
| created_at / updated_at | timestamps | |

### Table: work_orders

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| work_request_id | FK to work_requests | |
| assigned_to | FK to users nullable | lead technician |
| status | enum: pending/in_progress/completed/cancelled | default pending |
| planned_start | datetime nullable | |
| start_time | datetime nullable | actual start |
| end_time | datetime nullable | actual end |
| delay_reason | enum: lack_of_parts/line_operating/manpower_busy/contractor_wait nullable | |
| notes | text nullable | |
| created_at / updated_at | timestamps | |

### Table: work_order_labors

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| work_order_id | FK to work_orders | |
| user_id | FK to users | technician |
| duration_minutes | unsignedInteger | must be > 0 |
| created_at / updated_at | timestamps | |

### Table: work_order_parts

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| work_order_id | FK to work_orders | |
| part_name | string | |
| quantity | unsignedInteger | default 1 |
| created_at / updated_at | timestamps | |

### Table: work_order_attachments

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| work_order_id | FK to work_orders | |
| path | string | storage path |
| created_at / updated_at | timestamps | |

## Models

App\Models\WorkRequest: fillable factory_id, equipment_id, failure_mode_id, request_type, priority, description, status, requested_by
- equipment(): BelongsTo, failureMode(): BelongsTo, workOrder(): HasOne, requester(): BelongsTo User

App\Models\WorkOrder: fillable work_request_id, assigned_to, status, planned_start, start_time, end_time, delay_reason, notes
- workRequest(): BelongsTo, assignee(): BelongsTo User
- labors(): HasMany WorkOrderLabor, parts(): HasMany WorkOrderPart, attachments(): HasMany WorkOrderAttachment

App\Models\WorkOrderLabor, WorkOrderPart, WorkOrderAttachment - standard fillable + belongsTo WorkOrder

## Filament Resources

### WorkRequestResource

Path: App\Filament\Maintenance\Resources\WorkRequest\
Navigation icon: heroicon-o-wrench-screwdriver
Navigation label (Persian): درخواست‌های تعمیر
Tenant-scoped: filter by factory_id

Form (zero-typing design):
- equipment_id: Select (searchable, options from factory equipment, reactive)
  afterStateUpdated: reset failure_mode_id
- failure_mode_id: Select (reactive, options filtered to equipment family failure_modes)
  Selecting equipment auto-filters this dropdown - no manual typing required
- request_type: Select (breakdown/service/improvement)
- priority: Select (low/medium/high/emergency)
- description: Textarea (optional, rows=2)

Table columns: equipment.code, equipment.name, failureMode.title, priority badge, status badge, created_at

Table action: CreateWorkOrderAction - converts an open request into a work order

### WorkOrderResource

Path: App\Filament\Maintenance\Resources\WorkOrder\
Navigation icon: heroicon-o-clipboard-document-check
Navigation label (Persian): دستور کارها
Tenant-scoped via workRequest.factory_id

Table columns: id, equipment name (via workRequest), priority badge, status badge, assigned_to name, planned_start

Table row action - CompleteWorkOrderAction (multi-tab modal):

Tab 1 (Persian: چک‌لیست کارهای انجام‌شده):
- CheckboxList: completed_tasks (from equipment family MaintenanceTasks)

Tab 2 (Persian: نیروی انسانی - نفر-ساعت):
- Repeater: labors
  - user_id: Select (users)
  - duration_minutes: TextInput (numeric)

Tab 3 (Persian: قطعات یدکی مصرف‌شده):
- Repeater: parts
  - part_name: TextInput
  - quantity: TextInput (numeric, default 1)

Tab 4 (Persian: تأخیر و مستندات):
- delay_reason: Select (nullable)
- attachments: FileUpload (multiple, directory: work-orders/attachments)

On submit:
1. Set work_orders.status = completed, end_time = now()
2. Insert rows into work_order_labors
3. Insert rows into work_order_parts
4. Store uploaded files, insert rows into work_order_attachments
5. Set parent work_requests.status = completed

## Correctness Properties (PBT)

- P1: A WorkRequest has at most one WorkOrder (HasOne, not HasMany).
- P2: failure_mode_id on a WorkRequest always belongs to the same equipment_family_id as the equipment, or is null.
- P3: work_order_labors.duration_minutes is always > 0.
- P4: Completing a work order always results in end_time >= start_time when both are present.
- P5: All child records (labors, parts, attachments) cascade-delete when their work order is deleted.
