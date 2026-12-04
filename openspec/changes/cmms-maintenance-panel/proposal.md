# Proposal

## Why

The Maintenance panel in this Laravel 11 / Filament v3 ERP already manages an Equipment model per factory-tenant, but lacks any CMMS capability. Maintenance teams at Farzad Tile Factory have no structured way to request repairs, issue work orders, track spare-part consumption, measure reliability KPIs, or run preventive-maintenance schedules - all needed to reduce unplanned downtime across the tile production lines.

## What Changes

- New CMMS data layer: migrations and Eloquent models for equipment families, failure-mode catalog, locations, sections, work requests, work orders, labor records, spare-part records, part requests, PM checklists, PM schedules, shifts, and user-shift assignments.
- Extended Equipment model: add code, location_id, equipment_family_id, serial_number, and installation_date to the existing equipment table and model.
- Open breakdown reporting: any authenticated user (all roles) can submit a breakdown report for any section; reporter selects the affected section and describes the issue.
- Section-based routing: on submission the report is routed to the manager of the selected section who reviews, closes (no problem), or escalates with technical notes and priority.
- Technical priority: section manager sets work_priority (normal / sensitive / critical) after review, distinct from the reporter's urgency priority.
- Part request with section ownership: only the section manager responsible for a work order's section may create part requests; cross-section requests are blocked at both UI and policy layers.
- Shift deferral and waiting list: section managers can defer a work order to the next shift; deferred orders appear in a waiting list.
- Three-shift system: 06:00-14:00, 14:00-22:00, 22:00-06:00 with admin-assignable user-shift records per section; shift_id stamped on work orders for future KPI slicing.
- Role/permission management: Spatie Laravel Permission roles (reporter, section_manager, maintenance_planner, maintenance_admin) with section-scoped gates.
- Work Order resource: Filament resource for planners to convert requests into work orders, assign technicians, set priority, and complete them via a multi-tab modal (checklist, labor hours, spare parts, delay reason, photo attachments).
- PM Schedule and Checklist resource: resources to define recurring preventive-maintenance tasks per equipment family and generate work orders on schedule.
- QR Code asset cards: generate printable QR cards per equipment; scanning redirects to the work-request creation form for that asset.
- Reliability KPI widgets: Stats overview widget (MTBF, MTTR, Availability) and a Pareto chart widget (top-10 downtime equipment) scoped to the active factory-tenant.
- ReliabilityCalculatorService: service class to compute MTBF, MTTR, Availability, and Pareto data from completed work orders.
- Mobile scan controller: MobileAssetScannerController to route QR scans to the correct Filament page.

## Capabilities

### New Capabilities

- cmms/equipment-registry: Extended equipment catalogue with code, family, location, and asset metadata per factory-tenant.
- cmms/failure-mode-catalog: Standardised failure-mode library keyed to equipment families, used as a zero-typing dropdown in work requests.
- cmms/work-requests: Operator-facing breakdown and service-request submission with reactive equipment-to-failure-mode selection and priority.
- cmms/work-orders: Planner-facing work-order lifecycle - creation from a work request, technician assignment, multi-tab completion (checklist / labor / parts / attachments), and status transitions.
- cmms/pm-schedules: Preventive-maintenance schedule definitions per equipment family with auto-generation of work orders.
- cmms/pm-checklists: Reusable maintenance-task checklists attached to equipment families, used inside work-order completion.
- cmms/spare-parts-tracking: Spare-part and labor consumption recorded against each completed work order.
- cmms/qr-asset-cards: Printable QR code cards per equipment asset that deep-link to work-request creation.
- cmms/reliability-kpis: MTBF, MTTR, Availability, and Pareto top-downtime-equipment computed from historical work orders and surfaced as Filament widgets.

### Modified Capabilities

- equipment-registry (existing equipment table and Equipment model): Adding code, equipment_family_id, location_id, serial_number, and installation_date columns - extends, does not break, existing behaviour.

## Impact

- Database: New migrations for 10+ tables; one alter migration extending equipment.
- Models: New Eloquent models under App\Models; extended Equipment model.
- Filament Maintenance panel (App\Filament\Maintenance): New resources, pages, and widgets under the existing panel; auto-discovery in MaintenancePanelProvider picks them up automatically.
- Services: New App\Services\Cmms\ReliabilityCalculatorService.
- HTTP: New App\Http\Controllers\Cmms\MobileAssetScannerController and a named route cmms.mobile.scan.
- Composer dependency: `lara-zeus/qr` for QR generation (native Filament v5 field, replaces simplesoftwareio/simple-qrcode).
- No breaking changes to existing Equipment resource UI - new columns are nullable or have defaults.
