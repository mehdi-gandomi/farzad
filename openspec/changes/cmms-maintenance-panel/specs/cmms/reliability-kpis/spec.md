# Spec Delta

## Purpose

MTBF, MTTR, Availability percentage, and Pareto top-downtime-equipment computed from historical completed work orders and displayed as Filament dashboard widgets scoped to the active factory-tenant.

## ADDED Requirements

### Requirement: MTBF is computed from completed breakdown orders
The system SHALL calculate MTBF as (total period hours minus total downtime hours) divided by failure count, using only completed work orders with request_type=breakdown.

#### Scenario: No failures returns full period as MTBF
- **WHEN** an equipment has no completed breakdown orders in the period
- **THEN** calculateMtbf returns the total period hours

### Requirement: MTTR is computed from completed breakdown orders
The system SHALL calculate MTTR as total repair hours divided by repair count.

#### Scenario: No repairs returns zero MTTR
- **WHEN** an equipment has no completed breakdown orders
- **THEN** calculateMttr returns 0.0

### Requirement: Availability is always between 0 and 100
The system SHALL calculate Availability as (MTBF / (MTBF + MTTR)) * 100 and the result SHALL always be in [0, 100].

#### Scenario: Both zero returns 100
- **WHEN** both MTBF and MTTR are 0
- **THEN** calculateAvailability returns 100.0

### Requirement: Pareto returns top equipment by downtime
The system SHALL return the top N equipment ordered descending by total downtime hours over a given period.

#### Scenario: Result count capped at limit
- **WHEN** getParetoTopEquipment is called with limit=10
- **THEN** the returned collection has at most 10 items

### Requirement: KPI widgets are scoped to the active factory-tenant
All KPI computations SHALL filter work orders to the active factory-tenant so data from other factories is never shown.

#### Scenario: Tenant isolation
- **WHEN** a user of Factory A views the KPI dashboard
- **THEN** no work-order data from Factory B affects the displayed metrics
