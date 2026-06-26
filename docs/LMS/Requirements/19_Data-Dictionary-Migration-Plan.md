# 19_Data-Dictionary-Migration-Plan.md - LMS Data Dictionary and Migration Plan

Project: LMS Rebuild
Document Type: Data Dictionary / Migration Plan
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document turns the ERD into a migration-ready plan.

`06_ERD.md` remains the conceptual model. This document owns implementation order, constraints, indexes, and scope-gated schema decisions.

## 2. Migration Principles

- Use `lms_` prefix for every LMS-owned table.
- Reference Core `users.id` and `companies.id`; do not duplicate those tables.
- Add `company_id` to company-owned records used by policy checks or filters.
- Add indexes in the first migration for common filters and policy scope.
- Prefer explicit foreign keys unless the target relation is polymorphic or intentionally loose.
- Use soft deletes only where restore/audit value exists.
- Add PostgreSQL check constraints for accepted lifecycle values, numeric ranges, and date ordering rules.

## 3. Accepted Migration Order

| Order | Tables | Notes |
|---:|---|---|
| 01 | `lms_media_assets`, `lms_media_attachments` | Media upload/select and protected access |
| 02 | `lms_courses`, `lms_course_modules`, `lms_lessons`, `lms_course_revisions`, lesson content tables | Base content authoring and immutable published snapshots |
| 03 | question taxonomy, `lms_question_bank_questions`, `lms_question_versions`, `lms_quizzes`, `lms_quiz_versions`, quiz settings/items/bindings | Assessment baseline, common question types, quiz publishing/versioning |
| 04 | `lms_classrooms`, `lms_classroom_members`, `lms_classroom_invitations`, `lms_classroom_courses` | Class operation, invitations, and curriculum attachment to revisions |
| 05 | assignment, submission, grade, submission file tables, rubric extension tables | Assignment and simple gradebook; rubric workflow remains conditional by ADR-020 |
| 06 | enrollment, lesson attempt, progress, notes/bookmarks tables | Learner runtime and private learner-owned support data |
| 07 | engagement tables | Present as schema extension; feature workflows remain Should unless promoted |
| 08 | reporting read models | Present for accepted expensive reports and smoke verification per ADR-026 |

## 4. Required Constraints

| Table | Constraint |
|---|---|
| `lms_courses` | unique `company_id, slug`; index `company_id, status` |
| `lms_course_revisions` | unique `course_id, revision_no`; immutable snapshot |
| `lms_lessons` | index `course_id, module_id, display_order`; validate lesson type content |
| `lms_classrooms` | unique `company_id, code`; index `company_id, status` |
| `lms_classroom_members` | unique active membership policy for `classroom_id, user_id`; index `user_id, company_id` |
| `lms_classroom_invitations` | unique active invitation policy for `classroom_id, email, status`; index `token_hash` |
| `lms_classroom_courses` | unique `classroom_id, course_revision_id`; index `classroom_id, display_order`; status values `active`, `closed`, `archived` |
| `lms_classroom_assignments` | index `classroom_id, status, due_at` |
| `lms_submissions` | unique `assignment_id, learner_id, attempt_no`; index `assignment_id, learner_id, is_current, status`; only one current non-cancelled submission per assignment/learner enforced by policy/test |
| `lms_assignment_grades` | unique `assignment_id, learner_id` unless multiple grade attempts are accepted |
| `lms_enrollments` | unique classroom enrollment `user_id, course_id, classroom_id`; unique direct enrollment `user_id, course_id` where `classroom_id` is null |
| `lms_lesson_attempts` | status values `started`, `completed`, `cancelled`; completed attempts require `completed_at >= started_at` |
| `lms_progress` | PostgreSQL partial unique indexes for classroom and direct progress; percentage/check constraints enforced |
| `lms_question_bank_questions` | accepted `question_type`; status/visibility checks; non-negative points |
| `lms_quizzes` | accepted `quiz_type`; status/visibility checks |
| `lms_quiz_settings` | accepted grading/result/selection modes; valid availability window; positive time/attempt/question counts |
| `lms_quiz_question_items` | fixed question items must reference a question; pool items must use pool filter and draw count |

## 4.1 Required Check Constraints

PostgreSQL migrations should enforce stable invariants that are not optional business policy:

- accepted lifecycle `status` values for core LMS tables;
- accepted `position_code` values for classroom membership and invitations;
- accepted `lesson_type`, enrollment `source_type`, and assignment `source_type`;
- accepted `question_type`, `quiz_type`, quiz grading mode, quiz result policy, and quiz question item source type;
- `starts_at <= ends_at` and `opens_at <= closes_at` when both values are present;
- quiz availability window `available_from <= available_until` when both values are present;
- percentage values stay between `0` and `100`;
- completed lesson count does not exceed total lesson count;
- score values are non-negative and do not exceed max score;
- assignment pass score does not exceed max score.

Do not use database checks for rules that are expected to be configurable by Product or tenant policy.

## 5. Scope-Gated Schema Decisions

| Decision | Baseline | Required before |
|---|---|---|
| UUID/UUIDv7 convention for LMS tables | Accepted: runtime UUIDs use Laravel UUIDv7 convention; deterministic required seeds use the approved seed helper | Done |
| Rubric workflow | Simple gradebook is MVP; rubric extension tables may exist but rubric UI/scoring stays conditional by ADR-020 | Rubric promotion |
| Direct enrollment outside classroom | Schema supports `source_type = direct`; MVP student runtime remains classroom-first unless Product enables direct enrollment flows | Direct enrollment UI/API promotion |
| Notes/bookmarks table columns | Baseline private learner-owned notes/bookmarks are MVP | Done |
| Engagement event payload shape | Engagement tables exist as extension schema; workflows remain `Should` unless promoted | Engagement promotion |
| Reporting read model storage vs computed metrics | Teacher dashboard can compute from source tables; read snapshots exist only for accepted expensive reports | Reporting promotion or performance issue |
| Audit persistence table ownership | Use existing Core audit facility; no LMS-specific audit table in MVP | Audit implementation |

Version snapshot tables such as `lms_question_versions` and `lms_quiz_versions` intentionally store only `created_at`. They do not use `updated_at` because snapshot rows are immutable after creation.

## 6. Factory and Seeder Requirements

- Factories are required for every model used in tests.
- Required master seeders must be safe for non-demo environments.
- `RolePermissionSeeder` owns default LMS permissions.
- `LmsMasterDataSeeder` owns required LMS foundation data such as Japanese question taxonomy.
- Demo/workflow seeders must remain removable and must not own required master data.
- Classroom position defaults should be enforced by constraints/enums and represented in demo data.
- Demo data must not depend on hardcoded local ids.

## 7. Acceptance Criteria

- Migration order is approved and matches the current consolidated LMS migration files.
- Every table has primary key, foreign keys, indexes, timestamps, and nullable rules in the migration baseline.
- Every enum/check-constrained status maps to `18_Lifecycle-State-Design.md`.
- Every model has a factory before feature tests depend on it.
- Rollback risk is documented for destructive schema changes.
