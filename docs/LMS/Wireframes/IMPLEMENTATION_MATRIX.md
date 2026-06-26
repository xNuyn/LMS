# LMS Wireframe Implementation Matrix

Project: LMS Rebuild  
Document Type: Curated Wireframe Implementation Matrix  
Version: v0.4 Accepted Baseline
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document curates the detailed wireframe batches into implementation decisions.

Use this file with `../Requirements/08_UI-Sitemap-Screen-List.md`, `../Requirements/15_WBS.md`, and `../Requirements/20_Route-Controller-Page-Inventory.md` before creating tasks.

The detailed `Batch*.md` files remain reference specifications. If a batch file conflicts with this matrix or Requirements, this matrix and Requirements win.

## 2. Implementation Rules

- A `page` is a routable Inertia page under `resources/js/modules/lms/pages`.
- A `component` is a reusable panel, dialog, table, card, empty state, locked state, or confirmation used inside a page.
- A `flow` is a scenario/test path, not a routable page.
- `Must` rows are baseline MVP task candidates.
- `Should` rows are conditional and must not become implementation tasks unless Product / Engineering promotes them.
- Batch files may contain broad behavior text; task creation must use the route/page/component split in this matrix and Requirements.
- Raw `Route` and `Page component` fields inside `Batch*.md` are descriptive and may be outdated after design review; use this matrix plus `../Requirements/20_Route-Controller-Page-Inventory.md` when creating tasks.
- Master-data-backed controls are baseline when the underlying schema/master seed is baseline. Management/import screens for the same data can still be conditional.
- Management, organization, content, and teacher pages use the existing shadcn-based management shell.
- Student-facing pages use a dedicated student shell and may reuse Tailwind CSS tokens/utilities and suitable shadcn primitives only where they fit the learner experience.

## 3. Batch Implementation Matrix

| Batch | Scope | Baseline priority | Implementation decision |
|---|---|---|---|
| Batch0-1 | Foundation / Common LMS Patterns | Must | Implement as shared layout/components/patterns, not separate product pages. |
| Batch2 | LMS Dashboard / Entry Points | Must | Implement role-aware landing/dashboard pages and reusable entry cards. |
| Batch3 | Course / Module / Lesson Authoring | Must | Implement course/lesson routable pages plus builder components/dialogs. |
| Batch4 | Quiz / Question Bank / Media Library | Mixed | Quiz CRUD, publishing/version confirmation, question CRUD/detail/version history, taxonomy selection/filtering from master data, and media upload/select are Must; taxonomy management/import and advanced media detail are Should. |
| Batch5 | Classroom Management | Must | Implement classroom list/create/show/settings pages plus lifecycle dialogs. |
| Batch6 | Classroom Members / Positions / Invitation | Must | Implement member pages and public invitation landing; register/login continuation is a flow. |
| Batch7 | Classroom Curriculum / Attach Course | Must | Attach/order/list/detail and classroom-course availability window are Must; advanced scheduling rules are Should. |
| Batch8 | Assignment Management / Teacher Operation | Mixed | Assignment, submission review, simple grading are Must; advanced rubric setup is Should. |
| Batch9 | Student Portal / Onboarding | Must | Implement student home/classes/invitation states; onboarding prompts are components. |
| Batch10 | Student Learning Runtime | Mixed | Runtime, lesson viewer, progress, and simple learner-owned notes/bookmarks are Must; advanced note sharing/search is Should. |
| Batch11 | Student Assignment / Feedback / Progress | Mixed | Assignment, submission, feedback are Must; rubric result view is Should. |
| Batch12 | Engagement & Learning Support | Should | Conditional scope; no baseline MVP task unless promoted. |
| Batch13 | Teacher Dashboard / Class Analytics | Mixed | Core teacher dashboard, class/progress/submission metrics are Must; engagement/reminder widgets are Should. |
| Batch14 | Organization Dashboard / Reporting | Should | Conditional scope; no baseline MVP task unless promoted. |
| Batch15 | Error / Edge States / Functional Flows | Mixed | Error/empty/locked states are components; flows are test scenarios and docs, not pages. |

## 4. Key Merge / Skip Decisions

| Wireframe(s) | Decision |
|---|---|
| `WF-LMS-TPL-*`, `WF-LMS-COM-*` | Merge into shared component/layout tasks under WBS-01 and WBS-15. |
| Confirmation screens such as archive/close/remove/publish | Implement as dialogs/components inside owning pages. |
| `WF-LMS-FLOW-*` | Implement as acceptance/test scenarios, not Inertia pages. |
| `WF-LMS-ERR-*` | Implement as shared state components or framework error pages depending on route context. |
| `WF-LMS-QBANK-003` | Baseline Must because question version history is part of the assessment schema/runtime contract. |
| `WF-LMS-QBANK-004` | Baseline must consume taxonomy master data for selectors/filters; taxonomy CRUD/admin screen remains Should. |
| `WF-LMS-QBANK-005` | Defer import unless advanced question-bank operations are promoted. |
| `WF-LMS-MEDIA-003` | Defer unless advanced media management is promoted. |
| `WF-LMS-LEARN-015` | Simple learner-owned notes/bookmarks are baseline because runtime tables exist; advanced sharing/search remains deferred. |
| `WF-LMS-STUDENT-FEEDBACK-003` | Defer unless rubric scoring is promoted. |
| `WF-LMS-ENGAGE-*` | Defer unless engagement scope is promoted. |
| `WF-LMS-TEACHER-DASH-009..011` | Defer unless engagement scope is promoted. |
| `WF-LMS-ORG-REPORT-*` | Defer unless organization reporting is promoted. |

## 5. Route / Page Overrides From Review

| Batch / Wireframe | Correct implementation rule |
|---|---|
| Batch0-1 `WF-LMS-TPL-*` | Documentation templates are not product pages. Treat as documentation standards only. |
| Batch0-1 `WF-LMS-COM-*` | Shared UI patterns/components only, not routable pages. |
| Batch4 page paths | Normalize to route inventory page roots: `lms/quizzes/*`, `lms/question-bank/*`, and `lms/media/*`. |
| Batch9 invitation screens | Public invitation landing/error/success use `/lms/invitations/{token}`; after accept redirects to `/lms/student`. Register-then-accept is a flow. |
| Batch10 learning runtime | Runtime pages use `/lms/student/classes/{classroom}/courses/{course}` and page root `lms/student/learning/*`, not `/lms/student/learn`. |
| Batch15 `WF-LMS-ERR-*` | Error/empty/locked states are reusable states or framework error pages depending on owning route. |
| Batch15 `WF-LMS-FLOW-*` | Flows become test scenarios/acceptance paths, not page files. |

## 6. Required Before Task Creation

- Confirm row priority from `../Requirements/08_UI-Sitemap-Screen-List.md`.
- Confirm WBS package and dependency from `../Requirements/15_WBS.md`.
- Confirm route/page/controller from `../Requirements/20_Route-Controller-Page-Inventory.md`.
- Confirm validation for write flows from `../Requirements/21_Validation-Form-Contract.md`.
- Confirm test coverage from `../Requirements/22_Test-Matrix.md`.

Do not create implementation tasks directly from a `Batch*.md` section without this cross-check.
