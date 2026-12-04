# Spec Delta

## Purpose

Records spare parts consumed and technician labour time against each completed work order, providing a material and effort audit trail per repair.

## ADDED Requirements

### Requirement: Labour time is recorded per technician per work order
The system SHALL allow recording multiple labour entries (technician + duration in minutes) per work order.

#### Scenario: Multiple technicians on one order
- **WHEN** a work order completion includes two labour entries
- **THEN** both are stored and the total duration is the sum of both entries

### Requirement: Labour duration must be positive
Each labour entry SHALL have a duration_minutes value greater than zero.

#### Scenario: Zero duration rejected
- **WHEN** a labour entry with duration_minutes = 0 is submitted
- **THEN** validation rejects it with an error

### Requirement: Spare parts are recorded per work order
The system SHALL allow recording multiple spare-part entries (name + quantity) per work order.

#### Scenario: Part name required
- **WHEN** a spare-part entry is submitted without a part_name
- **THEN** validation rejects it with an error
