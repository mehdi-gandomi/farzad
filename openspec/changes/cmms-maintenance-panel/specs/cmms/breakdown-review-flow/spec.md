# Spec Delta

## Purpose

The two-step breakdown lifecycle: any user reports a breakdown and selects the affected section; the responsible section manager receives a notification, reviews the report, and either closes it (no problem found) or escalates it with technical root cause, priority, and optional part request.

## ADDED Requirements

### Requirement: Breakdown report is open to all users
Any authenticated panel user SHALL be able to submit a breakdown report for any section by selecting the section and describing the issue.

#### Scenario: Any user can submit
- **WHEN** a user with the reporter role submits a breakdown for section "خط لعاب"
- **THEN** the work request is saved and the section manager of "خط لعاب" receives a notification

### Requirement: Report is auto-routed to the section manager
When a work request is created with a reported_section_id, the system SHALL set section_id and status=assigned if that section has a manager.

#### Scenario: Auto-routing sets status assigned
- **WHEN** a work request is submitted for a section that has a manager
- **THEN** work_requests.status becomes assigned and section_id is set to that section's id

#### Scenario: No manager leaves status open
- **WHEN** a work request is submitted for a section with no manager assigned
- **THEN** status remains open and no routing occurs

### Requirement: Section manager can close a report with no-problem note
If a section manager inspects the reported issue and finds no actual problem, they SHALL be able to close the report with an explanatory note.

#### Scenario: Close with no-problem note
- **WHEN** a section manager selects "no problem" and enters a close_note
- **THEN** work_requests.status becomes closed_no_issue and has_problem is set to false

### Requirement: Section manager records technical details when a problem exists
If a problem is confirmed, the section manager SHALL record technical_notes, root_cause, and work_priority (normal / sensitive / critical).

#### Scenario: Problem confirmed with priority
- **WHEN** a section manager selects "problem found", fills technical_notes and sets work_priority=critical
- **THEN** work_requests.has_problem = true, work_priority = critical, status = reviewed

### Requirement: Technical priority is distinct from reporter urgency
work_priority (set by section manager after review) is separate from priority (set by reporter at submission). Both SHALL coexist on the work request.

#### Scenario: Both priorities coexist
- **WHEN** a reporter sets priority=emergency and a section manager later sets work_priority=normal
- **THEN** both values are stored independently and both are visible in the work order

### Requirement: Part request requires confirmed problem
A part request SHALL only be creatable on a work request where has_problem = true and whose section_id matches the requesting user's section_id.

#### Scenario: Part request on no-problem report blocked
- **WHEN** a user tries to create a part request on a work request where has_problem = false
- **THEN** the action is blocked

### Requirement: Section manager records manpower need and estimated hours
When assigning repair work, the section manager MAY indicate that additional manpower is needed and set estimated_repair_hours. This field is stored but not shown in the standard form in this iteration.

#### Scenario: estimated_repair_hours stored not displayed
- **WHEN** a work order is completed via the API or future form
- **THEN** estimated_repair_hours is persisted correctly in the database
