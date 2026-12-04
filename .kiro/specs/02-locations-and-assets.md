# Spec: Location Hierarchy and Asset Registry (QR Codes)

## Purpose

Provides a physical location tree for the factory floor so equipment can be placed at a specific hall/line/station, and generates printable QR asset cards that deep-link operators directly to the work-request form for that machine.

## Database Schema

### Table: locations

| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| factory_id | FK to factories | tenant scope |
| parent_id | FK to locations nullable | self-referencing tree |
| name | string | e.g. سالن کوره, خط 3 |
| code | string nullable | short code |
| created_at / updated_at | timestamps | |

### Alter: equipment table

| Column | Type | Notes |
|--------|------|-------|
| location_id | FK to locations nullable | where the asset lives |

## Models

### App\Models\Location

Fillable: factory_id, parent_id, name, code

Relationships:
- factory(): BelongsTo Factory
- parent(): BelongsTo Location (self)
- children(): HasMany Location (self)
- equipment(): HasMany Equipment

## Filament Resources

### LocationResource

Path: App\Filament\Maintenance\Resources\Location\
Navigation icon: heroicon-o-map-pin
Navigation label (Persian): مکان‌ها
Tenant-scoped: filter by factory_id = Filament::getTenant()->id

Form fields:
- name: TextInput (required)
- code: TextInput (optional)
- parent_id: Select (Location options filtered to same factory, nullable)

Table columns: name, code, parent.name (nullable), equipment count badge

## QR Code Plugin

Use **`lara-zeus/qr`** (not `simplesoftwareio/simple-qrcode`).

This project runs **Filament v5**. `lara-zeus/qr` is a native Filament form field that generates styled QR codes directly inside a Filament modal — no raw SVG injection or Blade view needed. It supports v3/v4/v5, scores 100/100 on package health, and was last committed 0 days ago.

```
composer require lara-zeus/qr
```

Usage in `PrintAssetQrCardAction`:
```php
use LaraZeus\Qr\Forms\Components\QrCode;

->form([
    QrCode::make('qr')
        ->value(fn () => route('cmms.mobile.scan', ['code' => $record->code]))
        ->size(200),
])
```

`jeffersongoncalves/filament-qrcode-field` was considered but rejected — it scans QR codes via camera into a form input, not generates printable ones.

### PrintAssetQrCardAction

Class: App\Filament\Maintenance\Resources\Equipment\Actions\PrintAssetQrCardAction
Registered on: EquipmentResource table row actions

Behavior:
- Generates a QR SVG pointing to route cmms.mobile.scan with ?code={equipment.code}
- Opens a Filament modal with the SVG, equipment name/code, and a browser print button
- Blade view: resources/views/filament/maintenance/components/qr-card-modal.blade.php

### MobileAssetScannerController

Class: App\Http\Controllers\Cmms\MobileAssetScannerController
Route: GET /cmms/scan/{code} named cmms.mobile.scan

Logic:
1. Look up Equipment::where(code, )->firstOrFail() - returns 404 if not found
2. Redirect to Filament work-request create URL with equipment_id query param pre-filled
3. No auth required on this route (the Filament page it redirects to enforces auth)

Route registration in routes/web.php:
Route::get(/cmms/scan/{code}, [MobileAssetScannerController::class, handleScan])->name(cmms.mobile.scan);

## Correctness Properties (PBT)

- P1: Location parent chain never forms a cycle - a location cannot be its own ancestor.
- P2: Scanning a valid equipment code always redirects to the correct factory-scoped work-request URL.
- P3: Scanning an unknown code returns HTTP 404, not 500.
- P4: location_id on equipment is always either null or a Location belonging to the same factory_id as the equipment.
