# Spec Delta

## Purpose

Department/section registry per factory-tenant, each with an assigned manager, used to route breakdown reports to the correct responsible person and to enforce section-scoped access on part requests.

## ADDED Requirements

### Requirement: Each factory has named sections with a responsible manager
The system SHALL allow defining Section records per factory, each optionally linked to a manager user.

#### Scenario: Section created for a factory
- **WHEN** an admin creates a section with name "تأسیسات برق" for a factory
- **THEN** the section is saved and associated with that factory only

#### Scenario: Section has an optional manager
- **WHEN** a section is saved without a manager_id
- **THEN** it is valid and breakdown reports can still be routed to it

### Requirement: Users belong to a section
Each user MAY be assigned to a section, linking them to the department they are responsible for.

#### Scenario: User section drives part-request gate
- **WHEN** a user whose section_id = 3 attempts to create a part request for a work order whose section_id = 5
- **THEN** the system blocks the action with a permission error

### Requirement: Sections are tenant-scoped
A section SHALL belong to exactly one factory and SHALL NOT be visible to users of other factories.

#### Scenario: Cross-tenant isolation
- **WHEN** a user of Factory A views the section list
- **THEN** no sections from Factory B appear
