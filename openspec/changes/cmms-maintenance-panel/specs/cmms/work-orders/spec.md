# Spec Delta

## Purpose

Planner-facing work-order lifecycle covering creation from a work request, technician assignment, and multi-tab completion recording labour, spare parts, and photo evidence.

## ADDED Requirements

### Requirement: One work order per work request
A WorkRequest SHALL produce at most one WorkOrder.

#### Scenario: Duplicate order rejected
- **WHEN** a planner tries to create a second work order for a request that already has one
- **THEN** the system prevents it and shows an error

### Requirement: Work order completion captures labour and parts
Completing a work order SHALL record technician labour hours and spare parts consumed via a multi-tab modal.

#### Scenario: Completion sets end time
- **WHEN** a work order is completed
- **THEN** end_time is set to the current timestamp and end_time >= start_time

### Requirement: Delay reason is recorded when applicable
If a work order was delayed, the technician SHALL select a standard delay reason from a predefined list.

#### Scenario: Delay reason is optional
- **WHEN** a work order is completed without selecting a delay reason
- **THEN** delay_reason is stored as null and completion succeeds

### Requirement: Child records cascade-delete with work order
All labour, part, and attachment records SHALL be deleted when their parent work order is deleted.

#### Scenario: Cascade delete
- **WHEN** a work order is deleted
- **THEN** all its labours, parts, and attachments are also removed from the database
