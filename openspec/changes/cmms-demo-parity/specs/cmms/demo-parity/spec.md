## ADDED Requirements

### Requirement: Private maintenance attachments
The equipment, spare part, and work order forms SHALL support private uploads of photos and PDF files. Work order creation, editing, and completion SHALL also offer a rear-camera capture control on supported mobile browsers. Previously attached work order files SHALL remain available when users append new files.

#### Scenario: Attach a photo taken on site
- **WHEN** an authorized technician captures a photo or selects a file and saves a work order
- **THEN** the attachment is associated with that order and can be retrieved from the authorized order form

### Requirement: Breakdown reporting and section responsibility
Any user with access to the active maintenance workspace SHALL be able to report a breakdown affecting any section in that factory. Technical service requests and part requests SHALL be permitted only to the designated manager of the relevant section with the workspace permission required for that action.

#### Scenario: An operator reports a breakdown in another section
- **WHEN** an operator selects another section within the active factory and submits a breakdown report
- **THEN** the report is accepted and assigned to that section if it has a designated manager

#### Scenario: A user attempts to submit a request for another section
- **WHEN** the user attempts to submit a technical service or part request for a section they do not manage
- **THEN** the system rejects the request

### Requirement: In-panel maintenance training
The maintenance panel SHALL include a Persian guide covering equipment and checklist setup, preventive maintenance recurrence, dispatch, execution and closeout, breakdown reporting, section review and inventory fulfillment.

#### Scenario: A maintenance user opens the guide
- **WHEN** a maintenance workspace user opens the guide
- **THEN** the user can read the workflow and reach the breakdown reporting form

### Requirement: Persian maintenance workspace defaults
The system SHALL display new maintenance navigation, forms, actions, validation, status labels, notifications, reports, and example records in Persian by default. Persisted identifiers SHALL remain stable across locale changes and repeated seeding.

#### Scenario: Open a newly introduced capability
- **WHEN** a user opens a capability delivered by this change with default workspace settings
- **THEN** its labels, messages, visible sample content and layout use Persian and the panel's right-to-left conventions

#### Scenario: Verify demo staffing
- **WHEN** the Farzad Tile maintenance demo seeder runs repeatedly
- **THEN** the factory has one demo employee for each of its six demo production lines and one for the demo maintenance section

### Requirement: Efficient mobile data entry
New CMMS forms SHALL offer a single-column mobile layout, visible field labels, inline validation, and practical defaults. Selectors with long lists SHALL be searchable. Fields derived from trusted workspace context SHALL be populated automatically.

#### Scenario: Register equipment on a phone
- **WHEN** a user selects the equipment type and unit in the active factory
- **THEN** the form previews the WIPM01 prefix and assigns a random unused number from 01 through 90 upon saving

### Requirement: Explicit preventive maintenance occurrence control
The system SHALL allow an authorized planner to advance an active occurrence by one recurrence interval without creating a work request or order. It SHALL also allow authorized on-demand generation and pausing or resuming automation.

#### Scenario: Advance a scheduled occurrence
- **WHEN** a planner confirms advancement of an active PM occurrence
- **THEN** its due date advances by one interval from the selected due date and the last-generated date and work records stay unchanged

#### Scenario: Refuse a stale occurrence
- **WHEN** the current due date or recurrence differs from the selected occurrence, or the schedule is inactive
- **THEN** the system rejects the advance

#### Scenario: Generate manually
- **WHEN** a planner confirms generation for the current active occurrence
- **THEN** the system creates a single linked PM request and order and advances the schedule atomically

### Requirement: Work list views and dispatch
The system SHALL allow users to persist personal filters, sorting and columns, export visible work records, and let authorized dispatchers assign unscheduled orders on the maintenance calendar.

#### Scenario: Reopen a work view
- **WHEN** a user opens a saved work list view
- **THEN** the stored preferences apply to records accessible in the selected factory

### Requirement: Persian maintenance calendar
The maintenance calendar SHALL use a Persian right-to-left interface, start weeks on Saturday, and use the Asia/Tehran time zone. Month views SHALL start and end at actual Jalali month boundaries, including leap-year Esfand. On narrow screens the calendar SHALL provide an agenda view with access to the same events and scheduling actions.

#### Scenario: Browse a Jalali month
- **WHEN** a planner opens the month view and moves to the next month
- **THEN** the grid changes at the first day of the next Jalali month and events appear on their Tehran dates

### Requirement: Maintenance resource records
The system SHALL provide equipment readings, meter-based PM thresholds, floor plans for locations, warranty filtering, reusable procedures, and inspection history.

#### Scenario: Read equipment maintenance history
- **WHEN** an authorized user opens an equipment record
- **THEN** the user can see its readings and recorded inspections and open the applicable floor plan when available

### Requirement: Procurement and exchange
The system SHALL provide supplier purchase orders, stock receiving, and CSV import previews and export history scoped to the factory.

#### Scenario: Receive a purchase order line
- **WHEN** an authorized user posts a valid receipt
- **THEN** stock and the purchase order update together and a repeated submission cannot post the same receipt twice

#### Scenario: Preview invalid data
- **WHEN** an import CSV contains invalid rows
- **THEN** preview identifies the affected rows before any records are written

### Requirement: Operational visibility
The system SHALL expose request review notes, inventory availability, and maintenance backlog grouped by status, priority, and assignee.

#### Scenario: Review backlog in an authorized factory
- **WHEN** a user views the backlog and selects a factory they can access
- **THEN** the backlog shows only that factory's records
