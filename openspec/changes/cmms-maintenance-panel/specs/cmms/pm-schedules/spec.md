# Spec Delta

## Purpose

Preventive-maintenance schedule definitions per equipment asset that automatically generate pending work orders when due, reducing reliance on manual reminders.

## ADDED Requirements

### Requirement: PM schedule generates a work order when due
The system SHALL create a WorkRequest and WorkOrder for each active PmSchedule whose next_due_at is in the past, via a daily scheduled command.

#### Scenario: Due schedule generates exactly one order
- **WHEN** the daily command runs and a schedule has next_due_at <= now()
- **THEN** exactly one new WorkOrder is created for that schedule

### Requirement: Inactive schedules are skipped
A PmSchedule with is_active = false SHALL NOT generate work orders during the daily run.

#### Scenario: Inactive schedule ignored
- **WHEN** the daily command runs
- **THEN** schedules with is_active = false produce no new work orders

### Requirement: Generation is idempotent within one day
Running the generation command twice on the same day SHALL produce only one work order per due schedule.

#### Scenario: Idempotency guard
- **WHEN** the command runs a second time on the same day for the same schedule
- **THEN** no additional work order is created because next_due_at was updated after the first run

### Requirement: next_due_at is recomputed after each generation
After generating a work order, the system SHALL update last_generated_at and compute next_due_at from frequency_type and frequency_value.

#### Scenario: Next due date advances
- **WHEN** a weekly schedule generates a work order
- **THEN** next_due_at is set to last_generated_at plus 7 days
