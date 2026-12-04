# Spec Delta

## Purpose

Reusable maintenance-task checklists attached to equipment families, presented to technicians during work-order completion to standardise and record what was done.

## ADDED Requirements

### Requirement: Maintenance tasks are defined per equipment family
The system SHALL allow defining MaintenanceTask records per EquipmentFamily representing standard PM steps.

#### Scenario: Checklist loads from family
- **WHEN** a technician opens the work-order completion modal
- **THEN** the checklist tab shows all MaintenanceTasks for the equipment family

### Requirement: Completed tasks are recorded per work order
The system SHALL record which checklist tasks were ticked during each work-order completion.

#### Scenario: Partial completion recorded
- **WHEN** a technician ticks only some tasks and submits
- **THEN** only the ticked task IDs are stored against the work order
