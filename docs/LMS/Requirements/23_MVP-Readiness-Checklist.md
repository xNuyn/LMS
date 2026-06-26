# 23_MVP-Readiness-Checklist.md - LMS MVP Readiness Checklist

Project: LMS Rebuild
Document Type: Pre-Code Readiness Checklist
Version: v1.0
Status: Approved for MVP Implementation
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document is the final go/no-go checklist before LMS implementation starts.

Code should not start until all blocking items are completed or explicitly deferred by Product and Engineering.

## 2. Decision Readiness

| Item | Status |
|---|---|
| MVP scope is frozen | Done - baseline Must scope is frozen for LMS MVP 1.0 |
| Reporting MVP scope is decided | Done - teacher dashboard Must; organization reporting Should |
| Rubric MVP scope is decided | Done - simple gradebook Must; rubric scoring Should |
| Engagement MVP scope is decided | Done - engagement features Should unless promoted |
| Invitation route pattern is decided | Done - `/lms/invitations/{token}` |
| UUID/UUIDv7 table id convention is confirmed | Done - Laravel UUIDv7 runtime convention and deterministic seed UUID helper accepted |

### 2.1 Frozen MVP Scope

MVP 1.0 includes the documented `Must` scope for course authoring, lesson structure, quiz publishing/versioning, question bank baseline, media upload/select/access, classroom management, membership/invitations, classroom curriculum, assignment/submission/simple gradebook, student portal/runtime, learner-owned private notes/bookmarks, teacher dashboard, security/policies, edge states, seed/master data, and verification.

The following scopes are intentionally deferred unless Product / Engineering explicitly promotes them:

- Rubric scoring and advanced rubric setup remain `Should`.
- Engagement, reminders, check-ins, participation summaries, and attention lists remain `Should`.
- Organization-wide reporting remains `Should`.
- Advanced question import, advanced taxonomy management UI, advanced version comparison workflows, advanced notes/bookmarks sharing/search, and advanced media usage tracking remain `Should`.
- Flashcard/slideshow lesson bindings remain post-MVP unless promoted.

Scope references are aligned across SRS, WBS, traceability matrix, wireframe implementation matrix, and backlog import.

## 3. ADR Readiness

| Item | Status |
|---|---|
| ADR set curated to 31 files | Done |
| 30 ADRs are `Accepted` | Done |
| 1 ADR is explicitly `Deferred` | Done |
| Ready ADRs accepted or explicitly deferred | Done - no ADR remains `Ready for Acceptance` |

## 4. Requirements Readiness

| Item | Status |
|---|---|
| All `Must` SRS requirements reviewed | Done |
| Priority conflicts resolved across SRS, UI, WBS, ERD | Done |
| Traceability matrix completed for MVP | Done - accepted group matrix maps MVP scope to ADR/data/routes/UI/WBS/tests |
| Permission optional cells resolved | Done - policy spec accepted and enum/seeder alignment documented |
| Lifecycle state document accepted | Done - accepted transitions include content, classroom, assignment, submission, grade, enrollment, attempts, and progress |

## 5. Architecture Readiness

| Item | Status |
|---|---|
| LMS module backend path and namespace confirmed | Done - `modules/lms` with `Modules\LMS` namespace |
| LMS service provider registration approach confirmed | Done - `LmsServiceProvider` registered during WBS-01 scaffold |
| LMS route prefix and name prefix confirmed | Done - `/lms` and `lms.` |
| Inertia page resolver update required and documented | Done - LMS pages resolve from lowercase module `pages` |
| Frontend page paths normalized to lowercase `pages` | Done |
| Wayfinder generation requirement documented | Done - frontend endpoint calls use Wayfinder helpers |

## 6. Data Readiness

| Item | Status |
|---|---|
| Migration order accepted | Done - consolidated LMS migration order documented |
| Table columns finalized | Done - ERD and migration plan aligned to current PostgreSQL baseline |
| Foreign keys and delete rules finalized | Done - explicit FK/delete rule strategy documented in migrations and data plan |
| Indexes and unique constraints finalized | Done - partial unique indexes and check constraints documented |
| Factories required for MVP models listed | Done - factory requirement documented before feature-test dependency |
| Seeder requirements listed | Done - master data and removable demo seed boundaries documented |

## 7. UI / Contract Readiness

| Item | Status |
|---|---|
| Routable pages separated from dialogs/states/flows | Done - implementation matrix and route inventory own page/component/flow split |
| API/Inertia contracts completed for MVP pages | Done - accepted baseline covers route inventory, student/teacher contracts, shell boundary, and management page prop rules |
| Form validation contracts completed for MVP writes | Done - write route to Form Request mapping accepted |
| `can` prop shape defined for every page | Done - page-specific action booleans mirror backend policy outcomes |
| Empty/loading/forbidden/error states defined per page group | Done - state artifacts are components unless framework error page is required |

## 8. Test Readiness

| Item | Status |
|---|---|
| Test matrix maps all `Must` requirements | Done - accepted matrix maps each MVP area to test skeletons |
| Policy tests planned for every user-facing model | Done - `AuthorizationPolicyTest` and `RolePermissionMatrixTest` own policy matrix |
| Validation tests planned for every Form Request | Done - `ValidationContractTest` maps Form Request coverage |
| Inertia prop tests planned for every page | Done - `InertiaContractTest` skeleton created |
| Architecture tests planned for LMS module structure | Done - backend/frontend architecture tests cover module conventions |

## 9. Operations Readiness

| Item | Status |
|---|---|
| Queue jobs listed | Done - WBS-17.P03 documents current MVP has no LMS-specific queued jobs, default queue worker command, smoke command, and failure handling |
| Scheduler tasks listed | Done - WBS-17.P03 documents current MVP has no LMS-specific scheduled tasks and requires `php artisan schedule:list --no-interaction` verification |
| Storage disk usage listed | Done - LMS media uses configured application storage; protected media access remains WBS-04/WBS-16 implementation scope |
| Cache/read model refresh strategy accepted | Done - WBS-17.P03 defers report snapshot scheduler until promoted jobs exist and requires job idempotency documentation before release |
| Deployment smoke checklist accepted | Done - WBS-17.P02 documents automated and manual org, teacher, and student smoke checks |
| Rollback plan accepted | Done - WBS-17.P01 documents migration deployment and rollback command checklists |

## 10. Go / No-Go Rule

Implementation may start only when:

- every blocking item is `Done`, or
- the item is explicitly `Deferred` with owner, reason, and impact.

No readiness item remains `Pending`. Deferred operations items are release blockers, not feature-implementation blockers.

## 11. Go / No-Go Decision

Decision: **Go for LMS MVP implementation tasks**.

Approved baseline:

- Scope, ADRs, permission policy, lifecycle, data dictionary, routes, contracts, validation, traceability, and test matrix are accepted.
- Student UI is a dedicated product-facing shell; management/teacher UI uses the existing shadcn-based management shell.
- Post-MVP/conditional scopes remain blocked from MVP implementation unless explicitly promoted.
- Operations items deferred to WBS-17 must be completed before release handoff.

## 12. WBS-17.P04 Final Verification

Date: 2026-05-22

Release verification commands:

```bash
vendor/bin/pint --dirty --format agent
composer analyse:php
php artisan test --compact
pnpm lint:check
pnpm types:check
pnpm build
```

Result:

- PHP formatter passed.
- PHP static analysis passed with 0 errors.
- Backend test suite passed: 356 tests, 276 passed, 80 skipped, 4277 assertions.
- Frontend lint passed.
- Frontend type check passed.
- Production build passed.
- Vite reported large chunk warnings for existing `welcome`, `dashboard`, and `app` bundles; no build failure.

Finding fixed during verification:

- Core sample 404 errors were receiving LMS-specific copy because shared error props did not check the request path. `ErrorResponseFactory` now applies LMS 403/404 props only for `/lms/*` requests.

Go/no-go:

- MVP hardening and operations verification is **Go** for release handoff, pending any product-specific manual smoke sign-off outside this automated run.
