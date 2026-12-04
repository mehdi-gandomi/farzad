# Spec Delta

## Purpose

Operator-facing form for submitting breakdown and service requests against a specific equipment asset, designed for zero manual typing via reactive dropdowns.

## ADDED Requirements

### Requirement: Work request links equipment to a failure mode
A work request SHALL reference an equipment and optionally a failure mode from that equipment family catalog.

#### Scenario: Failure mode options are reactive
- **WHEN** an operator selects equipment on the work-request form
- **THEN** the failure-mode dropdown immediately shows only modes from that equipment family

### Requirement: Work request has a priority
A work request SHALL have a priority (low, medium, high, emergency) defaulting to medium.

#### Scenario: Emergency triggers immediate visibility
- **WHEN** a work request is saved with priority=emergency
- **THEN** it appears at the top of the work-request list sorted by priority

### Requirement: Work request is tenant-scoped
Every work request SHALL be associated with the factory-tenant active at submission time.

#### Scenario: Cross-tenant isolation
- **WHEN** a user of Factory A views the work-request list
- **THEN** no work requests from Factory B are visible
