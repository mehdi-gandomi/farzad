# Spec Delta

## Purpose

Extended equipment catalogue that adds asset identification (code, serial number, installation date), family classification, and physical location to each equipment record, scoped per factory-tenant.

## ADDED Requirements

### Requirement: Equipment has a unique asset code
Each equipment record SHALL have a unique code field used as its asset tag and QR identifier.

#### Scenario: Code uniqueness enforced
- **WHEN** a second equipment record is saved with an already-used code
- **THEN** the system rejects the save with a validation error

### Requirement: Equipment belongs to a family
An equipment record MAY be assigned to an EquipmentFamily to inherit its failure-mode catalog and PM checklists.

#### Scenario: Family assignment
- **WHEN** an equipment record has equipment_family_id set
- **THEN** the work-request form filters failure modes to that family only

### Requirement: Equipment has a physical location
An equipment record MAY be assigned to a Location within the same factory.

#### Scenario: Location scoped to same factory
- **WHEN** a location_id is assigned to equipment
- **THEN** that location must belong to the same factory_id as the equipment
