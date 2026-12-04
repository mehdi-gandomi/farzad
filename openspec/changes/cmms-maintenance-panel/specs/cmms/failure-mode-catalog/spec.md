# Spec Delta

## Purpose

Standardised library of failure modes keyed to equipment families, enabling operators to categorise breakdowns without free-text entry.

## ADDED Requirements

### Requirement: Failure modes are catalogued per equipment family
The system SHALL maintain a catalog of FailureMode records each belonging to exactly one EquipmentFamily.

#### Scenario: Catalog query is family-scoped
- **WHEN** the work-request form loads failure mode options for a selected equipment
- **THEN** only failure modes whose equipment_family_id matches the equipment family are shown

### Requirement: Failure mode has a severity level
Each FailureMode SHALL have a severity (low, medium, high, critical) defaulting to medium.

#### Scenario: Severity defaults to medium
- **WHEN** a failure mode is created without specifying severity
- **THEN** its severity is stored as medium

### Requirement: Deleting a family does not delete equipment
Deleting an EquipmentFamily SHALL set equipment.equipment_family_id to null rather than cascade-delete equipment rows.

#### Scenario: Equipment survives family deletion
- **WHEN** an EquipmentFamily is deleted
- **THEN** equipment previously belonging to it still exists with equipment_family_id = null
