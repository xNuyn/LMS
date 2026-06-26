# 16_Traceability-Matrix.md - LMS MVP Traceability Matrix

Project: LMS Rebuild
Document Type: Traceability Matrix
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document links MVP requirements to design decisions, data model, routes, UI surfaces, work packages, and tests.

No implementation task should start unless its traceability row is complete.

## 2. Traceability Rules

Each MVP row must identify:

- SRS requirement ID.
- Relevant ADR.
- ERD table or read model.
- Route/action contract.
- Inertia page or UI component.
- Wireframe ID.
- WBS task.
- Required automated test.

## 3. MVP Group Matrix

| Scope | SRS IDs | ADRs | ERD | API / Routes | UI / Wireframes | WBS | Tests | Status |
|---|---|---|---|---|---|---|---|---|
| Course authoring | FR-COURSE-001..007, FR-LESSON-001..007 | ADR-004, ADR-006, ADR-007, ADR-008, ADR-012 | `lms_courses`, `lms_course_modules`, `lms_lessons`, `lms_course_revisions`, lesson content tables | `/lms/courses`, `/lms/courses/{course}/lessons` | Batch3 | WBS-03 | Feature, policy, validation, Inertia props | Task-ready; expand per WBS ticket |
| Quiz and question bank | FR-QUIZ-001..006, FR-QBANK-001..005 | ADR-009, ADR-010, ADR-012 | `lms_quizzes`, `lms_quiz_question_items`, `lms_quiz_settings`, `lms_question_bank_questions`, taxonomy/version tables | `/lms/quizzes`, `/lms/question-bank` | Batch4 | WBS-04 | Feature, policy, validation, versioning | Schema ready for common quiz/question types; advanced import/UI workflows remain WBS-scoped |
| Media library | FR-MEDIA-001..005 | ADR-011, ADR-028 | `lms_media_assets`, `lms_media_attachments` | `/lms/media` | Batch4 | WBS-04, WBS-16 | Upload, authorization, access protection | Basic upload/select ready; advanced usage detail deferred |
| Classroom management | FR-CLASS-001..006 | ADR-013, ADR-014, ADR-027 | `lms_classrooms`, `lms_classroom_members` | `/lms/classrooms` | Batch5 | WBS-05 | Feature, policy, lifecycle | Task-ready; permission policy resolved in 04/17 |
| Members and invitations | FR-MEMBER-001..006 | ADR-014, ADR-015, ADR-029 | `lms_classroom_members`, `lms_classroom_invitations` | `/lms/invitations/{token}` plus classroom member routes | Batch6, Batch9 | WBS-06, WBS-09, WBS-16 | Token, expiry, duplicate membership, guest/auth flow | Route resolved in 20 |
| Classroom curriculum | FR-CURR-001..004 | ADR-008, ADR-016 | `lms_classroom_courses`, `lms_course_revisions` | `/lms/classrooms/{classroom}/curriculum` | Batch7 | WBS-07 | Attach revision, visibility, ordering, availability window | Task-ready; availability window is baseline |
| Assignment and gradebook | FR-ASSIGN-001..005, FR-SUBMIT-001..003, FR-GRADE-001..005 | ADR-017, ADR-018, ADR-019, ADR-020 | assignment, submission, grade, file tables; rubric tables deferred | `/lms/classrooms/{classroom}/assignments`, `/gradebook`, student assignment routes | Batch8, Batch11 | WBS-08, WBS-11 | Policy, validation, lifecycle, learner ownership | Simple gradebook ready; rubric deferred |
| Student portal and runtime | FR-LEARN-001..007 | ADR-019, ADR-021, ADR-022 | `lms_enrollments`, `lms_lesson_attempts`, `lms_progress`, `lms_notes`, `lms_bookmarks` | `/lms/student`, `/lms/student/classes`, `/lms/student/classes/{classroom}/courses/{course}`, `/lms/student/assignments`, `/lms/student/feedback` | Batch9, Batch10, Batch11 | WBS-09, WBS-10, WBS-11 | Membership scope, company-null user, progress update, notes/bookmarks | Task-ready; simple notes/bookmarks are baseline |
| Engagement | FR-ENGAGE-001..005 | ADR-023 | engagement tables and summaries | `/lms/engagement` | Batch12 | WBS-12 | Check-in, reminder, attention list | Conditional Should unless promoted |
| Reporting | FR-REPORT-001..005 | ADR-024, ADR-025, ADR-026 | computed dashboard metrics first; read models only when needed | teacher dashboard and organization report routes | Batch13, Batch14 | WBS-13, WBS-14 | Scope, metrics, read model refresh | Teacher Must; organization reports Should |
| Security | NFR-SEC-001..003 | ADR-027..030 | all protected resources | all sensitive routes | all batches | WBS-16 | Policy matrix, forbidden responses, token security | Task-ready after ADR acceptance |
| Operations | NFR-OPS-001 | ADR-026, ADR-030 | jobs, read models, audit | queues/scheduler | operation docs | WBS-17 | smoke, queue, rollback | Jobs only for promoted features/read models |

## 3.1 Test File Mapping

| Traceability scope | Primary test skeleton |
|---|---|
| Course authoring | `ContentManagementTest` |
| Quiz and question bank | `AssessmentManagementTest` |
| Media library | `ContentManagementTest`, `AssessmentManagementTest` |
| Classroom management | `ClassroomManagementTest` |
| Members and invitations | `ClassroomManagementTest`, `AuthorizationPolicyTest` |
| Classroom curriculum | `ClassroomManagementTest` |
| Assignment and gradebook | `AssignmentGradebookTest` |
| Student portal and runtime | `LearnerRuntimeTest`, `InertiaContractTest` |
| Security | `AuthorizationPolicyTest`, `RolePermissionMatrixTest` |
| Validation | `ValidationContractTest` |
| Teacher dashboard and reporting | `ReportingWorkflowTest` |
| Master/seed data | `LmsMasterDataTest`, `LmsSeedDatasetTest` |
| Architecture | `BackendStructureTest`, `FrontendStructureTest` |

## 4. Row-Level Completion Requirement

Before a WBS task starts, create a row-level traceability entry with this format:

| Requirement | ADR | Tables | Route / Action | Page / Component | Wireframe | WBS | Test |
|---|---|---|---|---|---|---|---|
| FR-COURSE-001 | ADR-006 | `lms_courses` | `lms.courses.create`, `lms.courses.store` | `lms/courses/create` | WF-LMS-COURSE-002 | WBS-03.02 | `ContentManagementTest` |

## 5. Acceptance Criteria

- Every `Must` SRS requirement has at least one traceability row.
- Every sensitive route maps to a policy test.
- Every Inertia page maps to a prop contract test.
- Every migration table maps to at least one factory or feature test.
- Deferred scope is marked `Should`, `Could`, or `Later`, not silently omitted.
