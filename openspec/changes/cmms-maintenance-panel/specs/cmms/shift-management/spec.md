# Spec Delta

## Purpose

Three-shift system (06:00–14:00, 14:00–22:00, 22:00–06:00) with admin-assignable user-shift records per section, shift stamping on work orders, and the ability for a section manager to defer a work order to the next shift's waiting list.

## ADDED Requirements

### Requirement: Factory has three standard shifts
The system SHALL define three shifts per factory corresponding to morning, afternoon, and night periods, with the night shift crossing midnight.

#### Scenario: Night shift crosses midnight
- **WHEN** a shift has start_time=22:00 and end_time=06:00
- **THEN** crosses_midnight is true and ShiftResolver accounts for this when determining the current shift

### Requirement: Admin assigns shifts to users per section
An admin SHALL be able to assign a shift type (fixed or rotating) to a user for a given section, with effective date range.

#### Scenario: Shift assignment recorded
- **WHEN** an admin assigns user X to the morning shift in section "مکانیک" from 2026-12-01
- **THEN** a UserShift record is saved and ShiftResolver returns that shift for user X from that date

### Requirement: Work orders are stamped with the active shift at creation time
When a work order is created, the system SHALL record the currently active shift_id based on the factory's shift schedule.

#### Scenario: Shift stamped on creation
- **WHEN** a work order is created at 09:30
- **THEN** its shift_id is set to the morning shift (06:00–14:00)

### Requirement: Section managers can defer a work order to the next shift
A section manager SHALL be able to defer a work order they cannot complete in their current shift; the deferred order SHALL appear in a waiting list.

#### Scenario: Deferred order enters waiting list
- **WHEN** a section manager defers a work order
- **THEN** its status changes to deferred, deferred_to_shift_id is set, and it appears in the waiting list view

#### Scenario: Deferred order is not visible to other sections
- **WHEN** a section manager from section A views the waiting list
- **THEN** only deferred work orders belonging to section A are shown
