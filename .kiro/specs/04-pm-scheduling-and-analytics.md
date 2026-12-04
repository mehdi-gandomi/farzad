# Spec: PM Scheduling and Reliability Analytics

## Purpose

Defines preventive-maintenance schedules (periodic task plans per equipment), their auto-generation of work orders when due, and the reliability KPI widgets (MTBF, MTTR, Availability, Pareto) that surface maintenance performance on the Maintenance panel dashboard.

## Database Schema

### Table: maintenance_tasks

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| equipment_family_id | FK to equipment_families | |
| title | string | task description in Persian |
| estimated_minutes | unsignedInteger nullable | |
| created_at / updated_at | timestamps | |

### Table: pm_schedules

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| factory_id | FK to factories | tenant scope |
| equipment_id | FK to equipment | specific asset |
| equipment_family_id | FK to equipment_families | for checklist lookup |
| title | string | plan name |
| frequency_type | enum: daily/weekly/monthly/hours_based | |
| frequency_value | unsignedInteger | e.g. 7 for every 7 days |
| last_generated_at | datetime nullable | |
| next_due_at | datetime nullable | computed after each generation |
| is_active | boolean default true | |
| created_at / updated_at | timestamps | |

## Models

App\Models\MaintenanceTask:
- equipmentFamily(): BelongsTo EquipmentFamily

App\Models\PmSchedule:
- factory(): BelongsTo Factory
- equipment(): BelongsTo Equipment
- equipmentFamily(): BelongsTo EquipmentFamily

## PM Auto-Generation Logic

### App\Console\Commands\GenerateDuePmWorkOrders

Scheduled: dailyAt(06:00) in app/Console/Kernel.php

Algorithm:
1. Query PmSchedule where is_active = true AND next_due_at <= now()
2. For each due schedule:
   a. Create WorkRequest (request_type=service, priority=medium, requested_by=system/super_admin)
   b. Create WorkOrder linked to that request (status=pending)
   c. Update pm_schedules.last_generated_at = now()
   d. Compute next_due_at based on frequency_type and frequency_value
3. Idempotency guard: last_generated_at is updated immediately after generation,    so a second run on the same day finds next_due_at > now() and skips the schedule.

## Filament Resources

### MaintenanceTaskResource

Path: App\Filament\Maintenance\Resources\MaintenanceTask\
Navigation icon: heroicon-o-list-bullet
Navigation label (Persian): وظایف نگهداری
Form: equipment_family_id (Select), title (TextInput), estimated_minutes (TextInput numeric)
Table: title, equipmentFamily.name, estimated_minutes

### PmScheduleResource

Path: App\Filament\Maintenance\Resources\PmSchedule\
Navigation icon: heroicon-o-calendar-days
Navigation label (Persian): برنامه‌های PM
Tenant-scoped: filter by factory_id
Form: equipment_id (Select, tenant-scoped), title (TextInput), frequency_type (Select), frequency_value (TextInput numeric), is_active (Toggle)
Table: title, equipment.name, frequency_type, next_due_at, is_active badge

## Reliability KPI Service

### App\Services\Cmms\ReliabilityCalculatorService

All methods accept optional Carbon / (default: last 30 days).
All calculations use only completed WorkOrders linked to request_type=breakdown.

calculateMtbf(int , ...): float
- Formula: (totalPeriodHours - totalDowntimeHours) / failureCount
- Returns totalPeriodHours when failureCount == 0
- totalDowntimeHours = sum of (end_time - start_time) for completed breakdown orders

calculateMttr(int , ...): float
- Formula: totalRepairHours / repairCount
- Returns 0.0 when repairCount == 0

calculateAvailability(int , ...): float
- Formula: (MTBF / (MTBF + MTTR)) * 100
- Returns 100.0 when both MTBF and MTTR are 0

getParetoTopEquipment(int  = 10, ...): Collection
- Returns top  equipment by total_downtime_hours
- Columns: id, code, total_failures, total_downtime_hours
- Ordered descending by total_downtime_hours

## Filament Widgets

### App\Filament\Maintenance\Widgets\ReliabilityKpiOverviewWidget

Extends: Filament\Widgets\StatsOverviewWidget
Registered on Maintenance panel dashboard.

Stats (last 30 days, factory-scoped):
- میانگین MTBF کارخانه (ساعت) - color success
- میانگین MTTR (ساعت تعمیر) - color warning
- آمادگی خطوط تولید (Availability %) - color success

### App\Filament\Maintenance\Widgets\EquipmentParetoChartWidget

Extends: Filament\Widgets\ChartWidget
Chart type: bar
Heading (Persian): پارتو تجهیزات پرخرابی (90 روز اخیر)
Shows: top-10 equipment by total downtime hours in last 90 days
Tenant-scoped to active factory.
Registered on Maintenance panel dashboard.

## Correctness Properties (PBT)

- P1: calculateMtbf never returns a negative number.
- P2: calculateAvailability always returns a value in [0, 100].
- P3: getParetoTopEquipment returns at most  rows, ordered descending by total_downtime_hours.
- P4: A PmSchedule with is_active = false never generates a new work order during the daily command run.
- P5: Running GenerateDuePmWorkOrders twice in one day for the same schedule produces exactly one work order (idempotency via last_generated_at guard).
