# LMS ADR Documents

Project: LMS Rebuild  
Document Type: ADR Index  
Version: v1.2 Accepted Baseline
Status: Accepted
Updated: 2026-05-21

## Purpose

This folder contains Architecture Decision Records for the LMS rebuild.

The ADR set has been curated for pre-code readiness:

- Keep ADRs that define an implementation-relevant architecture or product-scope decision.
- Merge ADRs that were only detail slices of a larger decision.
- Delete placeholder ADRs for future scope.
- Add missing ADRs where the requirements had a real unresolved decision.

The implementation-relevant ADRs are accepted as the LMS MVP 1.0 baseline. Deferred ADRs remain outside MVP unless Product / Engineering explicitly promotes them.

## Status Meanings

| Status | Meaning |
|---|---|
| Proposed | Draft decision; not ready to implement |
| Ready for Acceptance | Reviewed and decision-complete; awaiting Product / Engineering approval |
| Accepted | Approved implementation baseline |
| Deferred | Not part of current MVP unless scope changes |

## Current ADR Set

### Boundary and Ownership

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-001 | LMS Module Scope and Boundary | Must | Accepted | `ADR-001.md` |
| ADR-002 | LMS Company Scope Usage | Must | Accepted | `ADR-002.md` |
| ADR-003 | Organization Role vs Classroom Position | Must | Accepted | `ADR-003.md` |
| ADR-004 | Course and Classroom Separation | Must | Accepted | `ADR-004.md` |
| ADR-005 | LMS Naming, Table Prefix, and Record Convention | Must | Accepted | `ADR-005.md` |

### Content Authoring

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-006 | Course, Module, Lesson Model | Must | Accepted | `ADR-006.md` |
| ADR-007 | Lesson Type Strategy | Must | Accepted | `ADR-007.md` |
| ADR-008 | Course Publish Revision and Snapshot Strategy | Must | Accepted | `ADR-008.md` |
| ADR-009 | Quiz and Question Bank Relationship | Must | Accepted | `ADR-009.md` |
| ADR-010 | Question Bank Taxonomy | Must | Accepted | `ADR-010.md` |
| ADR-011 | Media Library and Attachment Model | Must | Accepted | `ADR-011.md` |
| ADR-012 | Content Status and Publishing Lifecycle | Must | Accepted | `ADR-012.md` |

### Classroom Operation

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-013 | Classroom Model | Must | Accepted | `ADR-013.md` |
| ADR-014 | Classroom Member and Position Model | Must | Accepted | `ADR-014.md` |
| ADR-015 | Classroom Invitation and Join Flow | Must | Accepted | `ADR-015.md` |
| ADR-016 | Classroom Course Attachment | Must | Accepted | `ADR-016.md` |
| ADR-017 | Assignment Source Model | Must | Accepted | `ADR-017.md` |
| ADR-018 | Submission Lifecycle | Must | Accepted | `ADR-018.md` |
| ADR-019 | Gradebook and Feedback Ownership | Must | Accepted | `ADR-019.md` |
| ADR-020 | Rubric Scope and Grade Detail Policy | Should | Accepted | `ADR-020.md` |

### Learner Runtime

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-021 | Learner Runtime Context | Must | Accepted | `ADR-021.md` |
| ADR-022 | Progress Tracking Model | Must | Accepted | `ADR-022.md` |

### Engagement and Learning Support

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-023 | Engagement and Learning Support Scope | Must | Accepted | `ADR-023.md` |

### Dashboard and Reporting

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-024 | Teacher Dashboard Scope | Must | Accepted | `ADR-024.md` |
| ADR-025 | Organization Dashboard Scope | Must | Accepted | `ADR-025.md` |
| ADR-026 | Reporting Read Model and Metrics Refresh Strategy | Should | Accepted | `ADR-026.md` |

### Security and Operations

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-027 | LMS Authorization Policy Strategy | Must | Accepted | `ADR-027.md` |
| ADR-028 | Resource Visibility and Access Control | Must | Accepted | `ADR-028.md` |
| ADR-029 | Invite Token and Email Acceptance Security | Must | Accepted | `ADR-029.md` |
| ADR-030 | Audit Logging for LMS Operations | Should | Accepted | `ADR-030.md` |

### Deferred Future Scope

| ADR | Title | Priority | Status | File |
|---|---|---|---|---|
| ADR-031 | Deferred Future Scope | Later | Deferred | `ADR-031.md` |

## Merged / Removed ADRs

| Legacy ADR | Resolution |
|---|---|
| Legacy ADR-020 Metrics Ownership and Refresh Policy | Merged into ADR-026; ADR-020 is now Rubric Scope and Grade Detail Policy |
| Legacy ADR-022 Learner Dashboard and Learning Journey | Merged into ADR-021 |
| Legacy ADR-023 Learner Feedback Visibility | Merged into ADR-019 |
| Legacy ADR-025 Check-in and Participation Tracking | Merged into ADR-023 |
| Legacy ADR-026 Reminder and Notification Trigger Strategy | Merged into ADR-023 |
| Legacy ADR-027 Feedback Template and Quick Feedback Strategy | Merged into ADR-023 |
| Legacy ADR-028 Learning Recommendation and Next Action | Merged into ADR-023 |
| Legacy ADR-037 Feature Flag Strategy for LMS Phases | Removed; WBS/readiness checklist owns phase gating |
| Legacy ADR-039 to ADR-045 | Consolidated into ADR-031 Deferred Future Scope |

## Review Rule

Implementation can start from the accepted ADR baseline. Any deferred ADR requires explicit Product / Engineering promotion before implementation.
