# 22_Test-Matrix.md - LMS Test Matrix

Project: LMS Rebuild
Document Type: Test Matrix
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document maps LMS requirements and risk areas to automated tests.

It complements `13_Test-Plan.md` with implementation-ready coverage expectations.

## 2. Required Test Types

| Test type | Purpose |
|---|---|
| Feature | Route, controller, Inertia response, redirects, flash, main workflows |
| Policy | Authorization for every user-facing LMS model |
| Validation | Form Request rules and authorization |
| Unit | Domain services, lifecycle transitions, value objects, enums |
| Architecture | Module structure, forbidden app-domain placement, route/page conventions |
| Frontend type/build | TypeScript, lint, Vite build |

## 3. MVP Coverage Matrix

| Area | Required tests |
|---|---|
| Course authoring | create/update/archive course, publish revision, list company scope, deny cross-company access |
| Lessons | create module/lesson, validate lesson type content, reorder, preview authorization |
| Quiz/question bank | create quiz, attach question, validate settings, publish/version snapshot, basic question CRUD, question detail/version history |
| Media | upload validation, select/attach media, protected access, cross-company denial; usage references only if promoted |
| Classroom | create/update/close/archive, status transitions, company scope |
| Members | invite, accept, revoke, expire, duplicate active membership, suspend/reactivate |
| Curriculum | attach published revision only, preserve snapshot, ordering, availability window |
| Assignment | create/publish/close, source validation, recipient scope, due date policy |
| Submission | save draft, submit, late/resubmit rules, learner ownership |
| Gradebook | review submission, grade, return feedback, prevent learner grading |
| Student portal | company-null user access, active class list, no org admin menu data in props |
| Learning runtime | access only through active membership, complete lesson, update progress, learner-owned notes/bookmarks |
| Feedback/progress | learner sees own returned feedback, cannot see another learner's data |
| Teacher dashboard | teacher sees only allowed class data |
| Organization reporting | conditional company-scoped metrics and permission denial when promoted |
| Security | policy parity with `can` props, safe 403/404 behavior, invitation token security |
| Operations | queue/scheduler smoke checks once LMS jobs exist |

## 4. Minimum Test File Plan

| File | Scope |
|---|---|
| `tests/Feature/LMS/ContentManagementTest.php` | Courses, modules, lessons, media cover, publish revision |
| `tests/Feature/LMS/AssessmentManagementTest.php` | Quiz, question bank, question types, quiz types, versioning |
| `tests/Feature/LMS/ClassroomManagementTest.php` | Classroom lifecycle, invitations, members, curriculum attachment |
| `tests/Feature/LMS/AssignmentGradebookTest.php` | Assignment, learner submission, grading, feedback visibility |
| `tests/Feature/LMS/LearnerRuntimeTest.php` | Student portal/runtime, enrollment, attempts, progress, notes/bookmarks |
| `tests/Feature/LMS/ReportingWorkflowTest.php` | Teacher dashboard and conditional organization reporting |
| `tests/Feature/LMS/EngagementWorkflowTest.php` | Conditional engagement behavior when promoted |
| `tests/Feature/LMS/AuthorizationPolicyTest.php` | Cross-cutting policy matrix |
| `tests/Feature/LMS/InertiaContractTest.php` | Required props and `can` props |
| `tests/Feature/LMS/ValidationContractTest.php` | Form Request validation/authorization matrix |
| `tests/Feature/LMS/RolePermissionMatrixTest.php` | Core permission enum/seeder and classroom position matrix |
| `tests/Feature/LMS/LmsMasterDataTest.php` | Required LMS master data idempotency |
| `tests/Feature/LMS/LmsSeedDatasetTest.php` | Japanese classroom seed data coverage |
| `tests/Unit/Architecture/BackendStructureTest.php` | Module path, namespace, provider, backend conventions |
| `tests/Unit/Architecture/FrontendStructureTest.php` | Frontend module/page path and shadcn convention checks |

## 4.1 Skeleton Coverage Status

The baseline test skeleton exists before feature implementation starts. TODO tests are intentional task placeholders; each implementation task must convert the relevant TODOs into executable assertions before completion.

## 5. Verification Commands

During development, run targeted tests:

```bash
php artisan test --compact --filter=ContentManagementTest
php artisan test --compact --filter=AuthorizationPolicyTest
```

Before handoff, run:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact
pnpm lint:check
pnpm types:check
pnpm build
```

## 6. Acceptance Criteria

- Every `Must` SRS requirement maps to at least one automated test.
- Every policy-sensitive route has a denial test.
- Every Inertia page has required prop and `can` prop assertions.
- Every lifecycle transition has an allowed and denied test.
- Deferred scope is not tested as MVP unless promoted.
