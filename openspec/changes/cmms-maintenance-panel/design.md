# Design

## Context

See proposal.md for motivation. The existing project is Laravel 11 + Filament v3 with a multi-tenant Maintenance panel (App\Filament\Maintenance) scoped per Factory. An Equipment model and equipment table already exist with factory_id. The panel uses auto-discovery for resources and widgets under App\Filament\Maintenance\. No existing CMMS tables or models exist.

## Goals / Non-Goals

**Goals:**
- Additive schema changes only - extend equipment table, add new tables, no destructive migrations
- All new Filament resources and widgets live under App\Filament\Maintenance and are auto-discovered
- Tenant isolation enforced at the query layer on every new resource
- Zero-typing work-request form via reactive Filament Select components
- Multi-tab CompleteWorkOrderAction captures labour, parts, checklist, and attachments atomically
- Reliability KPIs derived purely from existing work-order data, no separate stats table

**Non-Goals:**
- Inventory management or spare-parts stock levels (tracked by name only, no stock counts)
- Mobile-native app - mobile access is via QR scan redirecting to the existing Filament web panel
- ERP integration or external system sync
- Real-time push notifications

## Decisions

### D1: Extend equipment table via alter migrations, not a new table
New columns (code, equipment_family_id, location_id, serial_number, installation_date) are added to the existing equipment table as nullable columns. This keeps the Equipment model as the single source of truth and avoids a joining table. Alternative of a separate equipment_details table was rejected: unnecessary complexity for a 1-to-1 extension.

### D2: Reactive dropdowns via Filament ->reactive() and afterStateUpdated, not a Livewire component
The zero-typing form uses Filament native reactive Select: equipment_id is reactive, its afterStateUpdated resets failure_mode_id, and failure_mode_id options closure reads get(equipment_id) to filter by family. No custom Livewire component needed. Alternative of a custom component was rejected: more code, harder to maintain.

### D3: CompleteWorkOrderAction as a Filament Tables Action with Tabs form, not a dedicated page
The multi-tab completion form is a Filament Action modal with Tabs. This keeps the work-order list page as the primary UX and avoids a separate edit page for completion. Alternative of a full edit page was rejected: too much navigation friction for a form used in the field.

### D4: ReliabilityCalculatorService computes KPIs on-the-fly from work_orders, no materialized cache
MTBF/MTTR/Availability are computed with Eloquent queries at widget render time, filtered to last 30/90 days. No dedicated stats or cache table. This is acceptable because the dataset is bounded per factory and the calculations are simple aggregations. Alternative of a nightly-computed stats table was deferred: can be added later if query performance becomes an issue.

### D5: MobileAssetScannerController is an unauthenticated redirect, auth delegated to Filament
The /cmms/scan/{code} route does not require auth. It looks up the equipment code and redirects to the Filament work-request create URL. Filament then enforces authentication. This avoids session complications when the scan originates from a cold browser. The redirect target URL carries equipment_id as a query param which the WorkRequestResource form reads via request()->query().

### D6: QR code generation via simplesoftwareio/simple-qrcode, rendered as inline SVG in a modal
QR SVG is generated server-side in the modal content closure and injected as raw HTML. No image storage needed. Print is triggered via window.print() on a print-scoped Blade view. Alternative of a PNG stored in storage was rejected: adds file management overhead with no benefit.

### D7: PM work-order generation via an Artisan command scheduled daily at 06:00
GenerateDuePmWorkOrders queries PmSchedule where is_active=true AND next_due_at <= now(), creates WorkRequest + WorkOrder per schedule, then updates last_generated_at and next_due_at. Idempotency is guaranteed by updating next_due_at before the transaction closes. Alternative of event-driven generation (queue job per schedule) was rejected: overkill for a daily PM frequency.

## Risks / Trade-offs

- **On-the-fly KPI queries may be slow with large datasets** => Mitigation: add DB indexes on work_orders.created_at and work_requests.equipment_id; defer caching until measured.
- **Reactive dropdowns require Livewire page wrapper** => Filament v3 resources already use Livewire; no additional setup needed.
- **QR scan route is unauthenticated** => The route only redirects; it exposes no data. Equipment codes are not secret (they appear on physical asset tags).
- **alter migrations on equipment table** => All new columns are nullable or have defaults so existing rows are unaffected and the migration is reversible.

## Migration Plan

1. Run migrations in order: equipment_families, failure_modes, locations, alter equipment, work_requests, work_orders, work_order_labors, work_order_parts, work_order_attachments, maintenance_tasks, pm_schedules.
2. Run seeder for Farzad Tile Factory equipment families and failure-mode catalog.
3. Deploy new Filament resources and widgets (auto-discovered, no provider changes).
4. Register the cmms.mobile.scan route in routes/web.php.
5. Register GenerateDuePmWorkOrders in the scheduler.
6. Rollback: all new tables can be dropped; the equipment table alter can be reversed by dropping the four added columns.
