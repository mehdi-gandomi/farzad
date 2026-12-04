# Spec Delta

## Purpose

Role and permission layer (via Spatie Laravel Permission) that controls who can submit breakdown reports, who reviews them, who requests parts, and who manages schedules — with section-ownership enforcement on sensitive actions.

## ADDED Requirements

### Requirement: Any authenticated user can submit a breakdown report
The system SHALL allow any user with panel access (all roles) to create a WorkRequest.

#### Scenario: Reporter role submits breakdown
- **WHEN** a user with only the reporter role submits a work request
- **THEN** it is saved successfully and routed to the relevant section

### Requirement: Only the section's responsible user can review and close its work requests
A user SHALL only be able to review, approve, or close a work request whose section_id matches their own section_id.

#### Scenario: Wrong-section manager blocked
- **WHEN** a section manager from section "مکانیک" tries to review a work request routed to "تأسیسات برق"
- **THEN** the review action is hidden and the attempt is blocked by policy

### Requirement: Part requests are restricted to the work order's section manager
Only a user who has the `create_part_request` permission AND whose section_id matches the work order's section_id MAY create a part request.

#### Scenario: Cross-section part request blocked
- **WHEN** a section manager from section A tries to create a part request for a work order belonging to section B
- **THEN** the action is blocked at both the UI layer (button hidden) and the policy layer (403 if attempted directly)

### Requirement: Roles control navigation visibility
Each role SHALL only see the navigation items they are permitted to access.

#### Scenario: Reporter sees limited navigation
- **WHEN** a reporter logs into the Maintenance panel
- **THEN** they see only the work request submission form, not PM schedules, KPI widgets, or admin resources
