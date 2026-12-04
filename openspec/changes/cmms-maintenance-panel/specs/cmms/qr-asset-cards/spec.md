# Spec Delta

## Purpose

Printable QR code cards generated per equipment asset that deep-link to the work-request creation form, enabling zero-typing mobile breakdown reporting via camera scan.

## ADDED Requirements

### Requirement: Equipment generates a printable QR card
The system SHALL generate a QR code for each equipment record that encodes a URL to the work-request creation form pre-filled with that equipment.

#### Scenario: QR card opens in modal
- **WHEN** a user clicks the Print QR Card action on an equipment row
- **THEN** a modal displays the QR SVG and equipment details

### Requirement: Scanning a QR code redirects to work-request form
Scanning the QR code with a mobile device SHALL redirect to the Filament work-request create page with equipment_id pre-filled.

#### Scenario: Valid code redirects correctly
- **WHEN** a device scans a valid equipment QR code
- **THEN** the browser navigates to the work-request form with the correct equipment pre-selected

### Requirement: Scanning an unknown code returns 404
If the scanned code does not match any equipment record, the system SHALL return HTTP 404.

#### Scenario: Unknown code handled gracefully
- **WHEN** a device scans a QR code with an unrecognised equipment code
- **THEN** the server returns HTTP 404, not a 500 error
