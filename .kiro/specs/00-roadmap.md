# CMMS - Farzad Tile Factory: Implementation Roadmap

This is the master index for the CMMS built inside the **Maintenance** Filament panel (`App\Filament\Maintenance`). Multi-tenant (per Factory), Laravel 13, **Filament v5**.

## Project Goal

- Zero-typing breakdown reporting via QR scan
- Open breakdown reporting for all users, routed to the responsible section manager
- Work-order lifecycle with multi-tab completion, shift deferral, and waiting list
- Preventive-maintenance scheduling with auto-generated work orders
- Reliability KPI dashboards (MTBF, MTTR, Availability, Pareto)
- Role-based access (reporter / section_manager / maintenance_planner / maintenance_admin)
- Three-shift system with admin-assignable user-shift records

## Spec Files

| File | Covers |
|------|--------|
| `01-equipment-family.md` | Equipment families, failure-mode catalog, extended Equipment model |
| `02-locations-and-assets.md` | Location hierarchy, asset registry, QR code cards (lara-zeus/qr) |
| `03-work-requests-orders.md` | Work request submission, work-order lifecycle, multi-tab completion |
| `04-pm-scheduling-and-analytics.md` | PM checklists, PM schedules, reliability KPI widgets |
| `05-roles-sections-shifts.md` | Roles/permissions, sections, breakdown review flow, shift management |

## QR Plugin Decision

**Use `lara-zeus/qr`** — native Filament v5 form field that generates styled QR codes inside a modal. Replaces `simplesoftwareio/simple-qrcode`.
`jeffersongoncalves/filament-qrcode-field` was rejected — it scans QR codes into a form input, not generates printable cards.

## Implementation Phases

### Phase 1 - Data Foundation
- Migrations: equipment_families, failure_modes, locations, sections, extend equipment
- Models: EquipmentFamily, FailureMode, Location, Section, update Equipment and User
- Seed failure-mode catalog and 3 standard shifts for Farzad Tile Factory

### Phase 2 - Work Request and Work Order
- work_requests, work_orders, work_order_labors, work_order_parts, work_order_attachments, part_requests migrations and models
- WorkRequestResource: open to all roles, section picker, reactive failure-mode dropdown
- WorkOrderResource with multi-tab CompleteWorkOrderAction
- ReviewWorkRequestAction (section manager review flow)
- DeferWorkOrderAction + waiting list page

### Phase 3 - PM Scheduling
- maintenance_tasks, pm_schedules migrations and models
- MaintenanceTaskResource and PmScheduleResource
- Artisan command GenerateDuePmWorkOrders (scheduled daily at 06:00)

### Phase 4 - QR Codes and Mobile
- `composer require lara-zeus/qr`
- PrintAssetQrCardAction using QrCode field from lara-zeus/qr
- MobileAssetScannerController + route cmms.mobile.scan

### Phase 5 - KPI Widgets and Dashboard
- App\Services\Cmms\ReliabilityCalculatorService (MTBF, MTTR, Availability, Pareto)
- ReliabilityKpiOverviewWidget (StatsOverview)
- EquipmentParetoChartWidget (bar chart, top-10 downtime equipment)
- Visible to maintenance_planner and maintenance_admin only

### Phase 6 - Supporting Resources
- LocationResource, EquipmentFamilyResource, SectionResource

### Phase 7 - Roles, Permissions & Access Control
- CmmsRolesAndPermissionsSeeder (Spatie, already installed)
- 4 roles: reporter, section_manager, maintenance_planner, maintenance_admin
- Section ownership gate on part requests
- Navigation visibility per role

### Phase 8 - Shift Management
- shifts, user_shifts migrations and models
- ShiftResolver service
- ShiftResource and UserShiftResource (admin only)
- shift_id stamped on work orders at creation

## Namespace Conventions

| Layer | Namespace |
|-------|-----------|
| Filament Resources | `App\Filament\Maintenance\Resources\` |
| Filament Widgets | `App\Filament\Maintenance\Widgets\` |
| Eloquent Models | `App\Models\` |
| Services | `App\Services\Cmms\` |
| HTTP Controllers | `App\Http\Controllers\Cmms\` |

## Key Constraints

- All Filament components live under `App\Filament\Maintenance` and are auto-discovered by MaintenancePanelProvider.
- Every resource is tenant-scoped (`Filament::getTenant()`).
- Persian RTL labels used throughout.
- equipment table already exists; new columns added via alter migrations, nullable/with defaults.
- spatie/laravel-permission is already installed — only run new seeders.
- Filament v5 uses `->live()` not `->reactive()` for reactive form fields.
- estimated_repair_hours is stored in DB but not shown in the form in this iteration.
