# Spec: Equipment Family and Failure-Mode Catalog

## Purpose

Defines the classification layer above individual equipment. Equipment families group machines of the same type, carry a failure-mode catalog, and are referenced by work requests and PM checklists to enable zero-typing forms.

## Database Schema

### Table: equipment_families

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| name | string | e.g. BalMill, Tunnel Kiln |
| code | string unique | short identifier |
| description | text nullable | |
| created_at / updated_at | timestamps | |

### Table: failure_modes

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| equipment_family_id | FK to equipment_families | |
| title | string | Persian label shown in dropdown |
| code | string nullable | optional internal code |
| severity | enum: low/medium/high/critical | default medium |
| created_at / updated_at | timestamps | |

### Alter: equipment table (extend existing)

Add columns (nullable or with defaults to avoid breaking existing rows):

| Column | Type | Notes |
|--------|------|-------|
| code | string unique nullable | asset tag / QR identifier |
| equipment_family_id | FK to equipment_families nullable | |
| serial_number | string nullable | |
| installation_date | date nullable | |

Note: factory_id already exists from migration 2026_11_30_185617.

## Models

### App\Models\EquipmentFamily

Relationships:
- failureModes(): HasMany to FailureMode
- equipment(): HasMany to Equipment
- maintenanceTasks(): HasMany to MaintenanceTask
- pmSchedules(): HasMany to PmSchedule (via equipment)

### App\Models\FailureMode

Fillable: equipment_family_id, title, code, severity

Relationships:
- equipmentFamily(): BelongsTo EquipmentFamily
- workRequests(): HasMany WorkRequest

### App\Models\Equipment (extend existing)

New fillable: code, equipment_family_id, serial_number, installation_date, location_id

New relationships:
- equipmentFamily(): BelongsTo EquipmentFamily
- location(): BelongsTo Location
- workRequests(): HasMany WorkRequest

## Filament Resources

### EquipmentFamilyResource

Path: App\Filament\Maintenance\Resources\EquipmentFamily\
Navigation icon: heroicon-o-rectangle-group
Navigation label (Persian): خانواده تجهیزات

Form fields:
- name: TextInput (required)
- code: TextInput (required, unique)
- description: Textarea (optional)

Table columns: name, code, failure modes count badge

Relation manager: FailureModesRelationManager
- Inline CRUD for failure_modes on the family edit page
- Columns: title, severity badge
- Form: title (TextInput), code (TextInput nullable), severity (Select)

### Extended EquipmentResource (existing, extend only)

Add to form:
- code: TextInput (unique)
- equipment_family_id: Select (EquipmentFamily options)
  - afterStateUpdated: not needed here (affects WorkRequestResource reactive dropdown)
- serial_number: TextInput
- installation_date: DatePicker
- location_id: Select (Location, tenant-scoped, see spec 02)

Add to table:
- code column (sortable, searchable)
- equipmentFamily.name column

Add to table row actions:
- PrintAssetQrCardAction (see spec 02)

## Seeder: Farzad Tile Factory Failure-Mode Catalog

Seed the following families with their standard failure modes:

| Family (Persian) | Sample Failure Modes (Persian) |
|-----------------|-------------------------------|
| بالمیل (Ball Mill) | شکستگی آستر, نشتی دوغاب, خرابی موتور, خرابی گیربکس |
| کوره تونلی (Tunnel Kiln) | خرابی مشعل, انسداد رولیک, خرابی فن, خرابی ترموکوپل |
| پرس (Press) | خرابی پمپ هیدرولیک, خرابی قالب, خرابی سیلندر |
| اسپری درایر (Spray Dryer) | انسداد نازل, خرابی پمپ, خرابی فیلتر |
| خط لعاب (Glazing Line) | انسداد لوله, خرابی موتور نوار, خرابی پمپ لعاب |

## Correctness Properties (PBT)

- P1: Every FailureMode belongs to exactly one EquipmentFamily. Querying FailureMode::where(equipment_family_id, ) returns only modes for that family.
- P2: The code column on equipment is unique across all rows (enforced by DB unique index).
- P3: Deleting an EquipmentFamily sets equipment.equipment_family_id to null rather than cascade-deleting equipment rows.
- P4: The failure_mode_id on a WorkRequest always belongs to the same equipment_family_id as the selected equipment, or is null.
