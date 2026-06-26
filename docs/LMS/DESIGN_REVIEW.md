# LMS Design Documentation Review

Project: LMS Rebuild
Document Type: Design Review / Pre-Code Readiness Gate
Version: v1.0
Status: Approved for MVP Implementation
Reviewed: 2026-05-21

---

## 1. Purpose

This document reviews the current `docs/**` set before LMS implementation starts.

The goal is to decide whether the existing documentation is ready to become an implementation baseline and to list the exact documentation work required before code starts.

## 2. Review Scope

Reviewed document groups:

| Area | Files |
|---|---|
| Core architecture baseline | `docs/Core/**` |
| LMS source-of-truth index | `docs/LMS/Requirements/README.md` |
| LMS requirements and design | `docs/LMS/Requirements/**` |
| LMS ADRs | `docs/LMS/ADR/**` |
| LMS wireframes | `docs/LMS/Wireframes/**` |
| Setup / storage | `docs/Setup/**` |

## 3. Executive Verdict

Current status: **ready for LMS MVP implementation tasks**.

Update on 2026-05-21: the ADR set has been curated to 31 files. 30 ADRs are `Accepted`, 1 ADR is explicitly `Deferred`, and redundant ADRs were merged or removed. Scope, permission policy, lifecycle, data dictionary, route/page inventory, validation contracts, traceability, test matrix, and go/no-go checklist are accepted for MVP implementation.

The current documents are useful as a broad product and architecture draft. They cover the major LMS areas: course authoring, classroom operation, student portal, assignments, gradebook, engagement, reporting, security, deployment, operations, and tests.

Deferred operations items remain release blockers under WBS-17, not blockers for starting feature implementation.

## 4. Strengths

- The LMS boundary is clear: LMS owns learning-domain behavior and reuses Core for users, companies, auth, roles, permissions, shared layout, and infrastructure.
- Major functional areas are covered in `Requirements/02_SRS.md`, `Requirements/08_UI-Sitemap-Screen-List.md`, `Requirements/15_WBS.md`, and wireframe batches.
- Student portal and multi-organization learner membership are treated as first-class product surfaces.
- Course and classroom separation is consistently repeated across planning, architecture, ERD, and ADRs.
- Security-sensitive themes are visible: backend policies, invitation tokens, company scope, classroom membership, learner ownership, and audit.
- Core module conventions already define the implementation style this LMS should follow.

## 5. Critical Blockers

All pre-code blockers are resolved for MVP feature implementation. The notes below are retained as historical review findings and now point to the accepted baseline documents.

### 5.1 ADRs Need Acceptance

Resolved on 2026-05-21: the curated ADR set contains 30 `Accepted` ADRs and 1 `Deferred` ADR.

Before the 2026-05-20 ADR review, every ADR still had repeated placeholder text for option analysis, consequences, impact areas, and open questions. That issue is now resolved in the curated ADR set.

Remaining gap: none for MVP implementation.

Impact:

- Engineering cannot safely infer schema, policy, route, lifecycle, or event decisions from the ADRs.
- QA cannot derive stable test expectations.
- Product must approve documented trade-offs before implementation treats them as final.

Required action:

- Use accepted ADRs as implementation baseline.
- Keep deferred/future scope blocked unless Product / Engineering promotes it.

### 5.2 Traceability Is Declared But Not Implemented

Resolved on 2026-05-21: `Requirements/16_Traceability-Matrix.md` is accepted and maps MVP areas to ADRs, data, routes, UI, WBS, and tests.

Impact:

- A developer cannot pick `FR-ASSIGN-001` and see the exact ADR, tables, routes, pages, WBS task, and tests.
- Missing or duplicate scope is hard to detect.
- Test coverage cannot be reviewed against requirements.

Required action:

- Maintain row-level traceability when breaking WBS packages into implementation tickets.

### 5.3 Permission Model Needs Acceptance

Resolved on 2026-05-21: `Requirements/04_Permission-Matrix.md` and `Requirements/17_Permission-Policy-Spec.md` are accepted and contain concrete MVP role and classroom capability decisions without optional cells.

`Content Manager` remains a product persona, not a required Core role. `Guest` is limited to public invitation landing before authentication.

Impact:

- Policies can be implemented deterministically after stakeholder acceptance.
- Seeded permissions must still be added to Core enum/seeder during implementation.
- UI `can` props must be tested against backend policy outcomes.

Required action:

- Implement policies from the accepted permission baseline.
- Keep student authorization independent from organization-management permissions.

### 5.4 ERD Is Not Migration-Ready

Resolved on 2026-05-21: `Requirements/06_ERD.md` and `Requirements/19_Data-Dictionary-Migration-Plan.md` are accepted and aligned to the current PostgreSQL migration baseline.

Open issues: none blocking MVP feature implementation.

Impact:

- Migration order, constraints, factories, policy tests, and rollback plans remain ambiguous.
- Reporting and engagement implementation could fork from the intended model.

Required action:

- Keep rubric workflow, engagement workflows, and organization-wide reporting conditional unless promoted.

### 5.5 API / Inertia Contract Is Incomplete

Resolved on 2026-05-21: `Requirements/07_API-Inertia-Contract.md`, `20_Route-Controller-Page-Inventory.md`, and `21_Validation-Form-Contract.md` are accepted as the implementation contract baseline.

The accepted baseline uses lowercase `resources/js/modules/lms/pages/...` and the implementation matrix overrides raw batch page/component hints.

Impact:

- Backend controller/resource/service boundaries are unclear.
- Frontend prop types cannot be implemented consistently.
- Page resolution will drift if wireframe paths are copied without normalizing them to the requirements inventory.

Required action:

- Use route inventory, validation contract, and API/Inertia contract together for each implementation ticket.
- Require Wayfinder helpers for frontend calls instead of hardcoded URLs.

### 5.6 Wireframes Need Matrix-Based Task Creation

The wireframe set is large: 15 batches and 212 raw wireframes/flows.

Update on 2026-05-20: `Wireframes/IMPLEMENTATION_MATRIX.md` now acts as the task-creation overlay. Batch2 placeholder rows were resolved, and wireframe page paths were normalized to lowercase `resources/js/modules/lms/pages/...`.

Remaining rule:

- Raw batch files still list page components for dialogs, state patterns, and flows; `IMPLEMENTATION_MATRIX.md` decides which become pages, components, states, or test scenarios.
- Student-facing screens must use the dedicated student shell, while management/teacher screens use the shadcn-based management shell.

Impact:

- Raw wireframes should not be used directly as implementation tickets.
- Developers may create too many pages if they ignore the curated implementation matrix.
- Route and page naming drift is likely if `Requirements/20_Route-Controller-Page-Inventory.md` is not used.

Required action:

- Use `Wireframes/IMPLEMENTATION_MATRIX.md` and `Requirements/20_Route-Controller-Page-Inventory.md` when creating implementation tasks.

### 5.7 Test Plan Needs a Requirement-Level Matrix

Resolved on 2026-05-21: `Requirements/22_Test-Matrix.md` maps MVP areas to executable or TODO test skeletons.

Impact:

- "Every change must be tested" cannot be enforced from docs alone.
- Policy and authorization coverage could be missed.

Required action:

- Convert relevant TODO skeletons into executable assertions during each feature task.

### 5.8 Deployment And Operations Are High-Level

Deferred to WBS-17: queue jobs, scheduler tasks, cache/read-model refresh policy, deployment smoke checklist, and rollback notes are release blockers, not feature-implementation blockers.

Impact:

- Release cannot proceed until WBS-17 completes smoke, rollback, queue/scheduler/cache decisions, and handoff notes.

Required action:

- Complete WBS-17 before release handoff.

## 6. Cross-Document Inconsistencies

| Issue | Resolution status | Accepted resolution |
|---|---|---|
| Frontend page path casing | Resolved | Use lowercase `resources/js/modules/lms/pages`. |
| API route for invitation | Resolved | Use public `/lms/invitations/{token}` and `/lms/invitations/{token}/accept`. |
| Organization reports priority | Resolved | Teacher dashboard is MVP; organization-wide reporting is `Should` unless promoted. |
| Rubric priority | Resolved | Simple gradebook is MVP; rubric scoring/UI is `Should` unless promoted. |
| Permission roles | Resolved | Core roles plus explicit LMS permissions; `Content Manager` remains a persona. |
| Student access and company scope | Resolved | Student runtime uses active membership and learner ownership; no organization-management permission required. |
| Wireframe page model | Resolved | Implementation matrix separates pages, components, states, dialogs, and flows. |
| ADR status | Resolved | 30 ADRs accepted; 1 ADR deferred. |

## 7. Required Design Artifacts

The required pre-code artifacts now exist and are the accepted implementation baseline:

| Artifact | Purpose | Suggested location |
|---|---|---|
| MVP Traceability Matrix | Connect requirements to decisions, data, routes, screens, work, and tests | `docs/LMS/Requirements/16_Traceability-Matrix.md` |
| Permission Policy Specification | Code-ready organization permissions and classroom position rules | `docs/LMS/Requirements/17_Permission-Policy-Spec.md` |
| Lifecycle State Design | Final status values and allowed transitions for courses, classrooms, assignments, submissions, grades, invitations, and progress | `docs/LMS/Requirements/18_Lifecycle-State-Design.md` |
| Data Dictionary / Migration Plan | Migration-ready table definitions, constraints, indexes, and order | `docs/LMS/Requirements/19_Data-Dictionary-Migration-Plan.md` |
| Route / Controller / Page Inventory | Final web routes, route names, controllers, Inertia pages, and Wayfinder usage | `docs/LMS/Requirements/20_Route-Controller-Page-Inventory.md` |
| Validation and Form Contract | Form request rules and payload schemas for writes | `docs/LMS/Requirements/21_Validation-Form-Contract.md` |
| Test Matrix | Requirement-level automated test plan | `docs/LMS/Requirements/22_Test-Matrix.md` |
| MVP Readiness Checklist | Final go/no-go checklist before coding | `docs/LMS/Requirements/23_MVP-Readiness-Checklist.md` |

## 8. Pre-Code Readiness Gate

Implementation can start because these conditions are true for the selected MVP scope:

- All `Must` ADRs are either `Accepted` or explicitly `Deferred` with reason.
- All `Must` SRS requirements have traceability rows.
- Permission matrix has no `Optional` values for MVP actions.
- ERD has migration-ready columns, constraints, indexes, and table order.
- API/Inertia contract defines route names, controllers, props, forms, validation, redirects, and errors for MVP routes.
- Wireframes identify whether each artifact is a page, component, modal, state, or flow.
- Frontend paths use `resources/js/modules/lms/pages/...`.
- Route names are compatible with Wayfinder generation.
- Test matrix covers every `Must` requirement, every policy, and every sensitive route.
- Operations release checks are deferred to WBS-17 and must be completed before release handoff.

## 9. Completed Readiness Work Order

1. Freeze MVP scope and reporting/rubric/engagement boundaries.
2. Accept or explicitly defer the ready ADRs.
3. Finalize permission policy and lifecycle state design.
4. Finalize ERD into a migration-ready data dictionary.
5. Finalize route/controller/page inventory and API/Inertia contracts.
6. Normalize wireframes against the final route/page inventory.
7. Build traceability and test matrix.
8. Approve the MVP readiness checklist.

## 10. Review Conclusion

The documentation set is strong enough to start LMS MVP implementation tasks safely.

The highest-risk gaps identified in the original review have been closed or explicitly deferred to WBS-17 release readiness.

Treat `23_MVP-Readiness-Checklist.md` as the current go/no-go record. Feature implementation may start from the accepted MVP baseline.
