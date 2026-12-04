## Context

UpKeep showed request conversion, saved views, dispatch, inspection history, warranty filtering, meter and device records, file and CSV management, and purchasing. Click Maint showed request review notes, PM occurrence controls, floor plan uploads, inventory minimums, and backlog reports. The enterprise link in Click Maint displayed the requests screen during the review. The Farzad panel already provides factory-scoped requests, equipment, work orders, shifts, the maintenance calendar, family-level checklists, reliability reports and part requests.

## Goals / Non-Goals

Implement observations as capabilities within the existing Persian panel. Demo account, subscription and support features concern the reference products. Chat, custom apps, device ingestion and automation execution require runtime evidence and integration requirements before implementation.

## Decisions

- The signed-in Click Maint workspace showed its Enterprise Dashboard and XLS output for work orders and PM. The signed-in UpKeep workspace showed persisted view controls and a separate purchase-order listing. Treat the demo's Enterprise redirect and CSV label as demo-specific behavior. Validate form submissions with synthetic data or in the local app.
- Localize all visible additions in Persian, using existing right-to-left and Jalali conventions. Demo titles, names, locations, roles, and descriptions use Persian. Keep stable machine identifiers.

- Use the existing PM recurrence calculation for automatic generation and explicit occurrence controls. For advancing a selected occurrence, calculate from its stored due date. Use a compare-and-set write to reject a stale due date.
- Reuse the maintenance panel's factory context and permissions for every query, action, export and attachment.
- Use the current part-request and stock lifecycle as the starting point for supplier procurement. Persist status transitions and apply stock receipts once.
- Implement remaining capabilities as small vertical slices, with tests for state transitions, failed validation and factory isolation.
