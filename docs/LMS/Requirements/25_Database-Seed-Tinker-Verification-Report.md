# 25_Database-Seed-Tinker-Verification-Report.md - LMS Database, Seed, and Tinker Verification Report

Project: LMS Rebuild
Document Type: Verification Report
Version: v0.1
Status: Awaiting Review
Created: 2026-05-21
Executed At: 2026-05-21 08:36 +07
Fix Pass: 2026-05-21

---

## 1. Scope

This report records the execution of `24_Database-Seed-Tinker-Verification-Checklist.md`.

The goal was to verify the current database design, LMS seed dataset, PostgreSQL constraints, and cross-table logic before starting the next fix pass.

No fixes were applied during this verification pass.

## 2. Environment

| Item | Result |
|---|---|
| Database default | `pgsql` |
| Target DB engine | PostgreSQL |
| Migration status | All current migrations ran |
| LMS routes | Not available yet |
| LMS backend implementation | Not started; only migrations, seed, and test skeletons exist |

## 3. Commands Executed

```bash
php artisan config:show database.default
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
php artisan db:seed --class=LmsJapaneseClassSeeder --no-interaction
php artisan lms:verify-database-workflows --no-interaction
php artisan test --compact tests/Feature/LMS/LmsSeedDatasetTest.php
php artisan test --compact tests/Feature/LMS
php artisan route:list --path=lms --except-vendor --no-interaction
```

Additional Tinker checks were run for:

- master data separation;
- LMS table counts;
- empty LMS table detection;
- foreign key and unique constraint counts;
- PostgreSQL partial unique index presence;
- rollback mutation checks for duplicate records;
- company-scope mismatch checks;
- orphan relationship checks;
- lesson/content binding consistency;
- quiz/question version binding consistency;
- direct learner access data shape;
- LMS permission and classroom position seed alignment.

## 4. Summary

| Area | Status | Notes |
|---|---|---|
| PostgreSQL migration status | Pass | Nothing pending |
| Required master seed execution | Pass | `RolePermissionSeeder` and `LmsMasterDataSeeder` provide mandatory foundation data |
| LMS seed execution | Pass | Seeder ran successfully |
| LMS seed coverage | Pass | 50 `lms_*` tables, none empty |
| LMS seed idempotency | Pass | Covered by existing Pest test |
| LMS master seed contract | Pass | Master-only seed creates roles, permissions, default company, and Japanese taxonomy without demo records |
| LMS Pest seed contract | Pass | Seed tests include master/demo separation and assessment seed coverage assertions |
| LMS skeleton test suite | Pass with Todo | 137 LMS tests total; 18 passed, 119 skipped/todo |
| DB constraints | Pass | Duplicate mutation checks failed as expected |
| Cross-table consistency | Pass | No sampled orphan or company mismatch issues |
| Database workflow simulation | Pass | Created 47 rows across 43 tables, verified 10 workflow checks, then rolled back |
| Fresh PostgreSQL schema with check constraints | Pass | Database migrated, seeded, and verified with 65 named LMS check constraints |
| CRUD route checks | Not Run | No `/lms` routes exist yet |
| LMS permission seed alignment | Fixed | 17 expected LMS permissions are seeded |
| Classroom position seed alignment | Fixed | Seed now covers all accepted classroom position codes |

## 5. Seed Coverage Results

| Metric | Result |
|---|---:|
| LMS tables | 50 |
| Empty LMS tables | 0 |
| LMS rows | 133 |
| LMS foreign keys | 163 |
| LMS unique constraints | 24 |
| PostgreSQL partial unique indexes checked | 7 / 7 |

Partial unique indexes found:

- `lms_classroom_invitations_pending_unique`
- `lms_classroom_members_active_unique`
- `lms_enrollments_classroom_unique`
- `lms_enrollments_direct_unique`
- `lms_progress_classroom_unique`
- `lms_progress_direct_unique`
- `lms_submissions_current_unique`

## 5.1 Master Data Separation

Required master data now runs independently from demo/workflow data:

| Seeder | Classification | Data owned |
|---|---|---|
| `RolePermissionSeeder` | Required master | Core roles and permissions, including 17 LMS permissions |
| `LmsMasterDataSeeder` | Required master | Default company and Japanese question taxonomy |
| `InitialDemoDataSeeder` | Demo/local-testing | Demo users for UI and policy smoke checks |
| `LmsJapaneseClassSeeder` | Demo/local-testing | Japanese classroom workflow data across LMS tables |

Master-only seed creates:

| Master area | Result |
|---|---:|
| Default companies | 1 |
| Demo users | 0 |
| LMS question subjects | 1 |
| LMS question levels | 5 |
| LMS question topics | 11 |
| LMS courses/quizzes/classrooms | 0 |

## 6. Seed State Coverage

| Check | Result |
|---|---|
| `users.company_id` nullable | Pass |
| Lesson types | `embed`, `flashcard`, `quiz`, `slideshow`, `text` |
| Japanese taxonomy | `1` subject, `5` levels, `11` topics |
| Question types | `audio_response`, `essay`, `file_upload`, `fill_blank`, `listening`, `matching`, `multiple_choice`, `numeric`, `ordering`, `short_answer`, `single_choice`, `true_false` |
| Quiz types | `checkpoint`, `exam`, `graded_quiz`, `homework`, `placement_test`, `practice`, `survey` |
| Quiz item types | `fixed_question: 2`, `question_pool: 1` |
| Course statuses | `draft: 1`, `published: 1` |
| Classroom statuses | `active: 1`, `archived: 1` |
| Submission statuses | `returned: 1`, `submitted: 1` |
| Engagement risk levels | `high: 1`, `normal: 1`, `watch: 1` |
| Direct learner without company | Pass |
| Direct learner enrollment/progress without company | Pass |
| Open high-risk alert | Pass |
| Grade score greater than max score | 0 issues |
| Grade pass flag mismatch | 0 issues |

## 7. Constraint Mutation Checks

All mutation checks were wrapped in transactions and rolled back.

| Check | Expected result | Actual result |
|---|---|---|
| Duplicate course slug within company | Reject | `UniqueConstraintViolationException` |
| Duplicate classroom code within company | Reject | `UniqueConstraintViolationException` |
| Duplicate active classroom member | Reject | `UniqueConstraintViolationException` |
| Duplicate pending invitation with different email case | Reject | `UniqueConstraintViolationException` |
| Duplicate current submission | Reject | `UniqueConstraintViolationException` |
| Duplicate classroom enrollment | Reject | `UniqueConstraintViolationException` |
| Duplicate direct enrollment | Reject | `UniqueConstraintViolationException` |
| Duplicate classroom progress | Reject | `UniqueConstraintViolationException` |
| Duplicate direct progress | Reject | `UniqueConstraintViolationException` |

## 8. Cross-Table Logic Checks

| Check | Result |
|---|---:|
| Classroom course references matching course revision | 1 |
| Lesson quiz binding references matching quiz version | 1 |
| Fixed quiz items reference matching question version | 2 |
| Question pool quiz items with filter and draw count | 1 |
| Text lessons with text content | 1 |
| Embed lessons with embed content | 1 |
| Flashcard lessons with cards | 1 |
| Slideshow lessons with slides | 1 |
| Quiz lessons with quiz binding | 1 |

Company-scope mismatch checks:

| Check | Issues |
|---|---:|
| Course module vs course company mismatch | 0 |
| Lesson vs course company mismatch | 0 |
| Classroom course vs classroom/course company mismatch | 0 |
| Assignment vs classroom company mismatch | 0 |
| Submission vs assignment company mismatch | 0 |
| Grade vs assignment company mismatch | 0 |

Sampled orphan checks:

| Relationship | Orphans |
|---|---:|
| `lms_course_modules.course_id` | 0 |
| `lms_lessons.module_id` | 0 |
| `lms_course_revisions.course_id` | 0 |
| `lms_classroom_courses.course_revision_id` | 0 |
| `lms_submissions.assignment_id` | 0 |
| `lms_assignment_grades.submission_id` | 0 |
| `lms_lesson_attempts.lesson_id` | 0 |
| `lms_progress.course_id` | 0 |
| `lms_engagement_alerts.rule_id` | 0 |

## 9. Database Workflow Simulation Results

Command:

```bash
php artisan lms:verify-database-workflows --no-interaction
```

Result:

| Metric | Value |
|---|---:|
| Checks passed | 10 |
| Tables touched | 43 |
| Rows created then rolled back | 47 |
| Database connection | `pgsql` |

Workflow checks passed:

- Course draft -> publish -> course revision snapshot remains unchanged after course edit.
- Question -> question version -> quiz item freezes matching question version.
- Quiz -> quiz version -> lesson quiz binding is structurally valid.
- Classroom -> invitation accept -> active learner membership created.
- Classroom course attaches immutable course revision.
- Assignment -> submission -> grade return -> returned feedback joins to returned submission.
- Enrollment -> lesson attempt completion -> progress row has expected runtime shape.
- Engagement event/check-in/reminder/summary/recommendation/alert rows can be created consistently.
- Reporting stats and report snapshot can be created from the workflow context.
- Negative unique checks reject duplicate active member, duplicate current submission, duplicate classroom enrollment, and duplicate classroom progress.

Rollback verification:

| Verification row type | Rows remaining after rollback |
|---|---:|
| Verification courses | 0 |
| Verification classrooms | 0 |
| Verification reports | 0 |

Interpretation:

- The current table design can support representative LMS data creation across content, assessment, classroom, assignment, learner runtime, engagement, and reporting.
- This still does not replace route/service-level business tests. It verifies database operability and cross-table compatibility before application logic exists.

## 10. Findings

### F-01 - LMS permissions are not seeded yet

Severity: High

Status: Fixed in 2026-05-21 fix pass

`17_Permission-Policy-Spec.md` proposes 17 LMS permissions:

- `lms.dashboard.view`
- `lms.content.view`
- `lms.content.create`
- `lms.content.update`
- `lms.content.publish`
- `lms.content.archive`
- `lms.media.manage`
- `lms.classroom.view`
- `lms.classroom.create`
- `lms.classroom.update`
- `lms.classroom.archive`
- `lms.member.manage`
- `lms.assignment.manage`
- `lms.grade.manage`
- `lms.report.teacher.view`
- `lms.report.organization.view`
- `lms.audit.view`

Original database result:

| Metric | Result |
|---|---:|
| Expected LMS permissions | 17 |
| Seeded LMS permissions | 0 |
| Missing LMS permissions | 17 |

Impact:

- Role/permission policy tests cannot be converted from todo to real assertions yet.
- LMS management routes cannot safely rely on permission middleware until Core permission enum and seeder are updated.
- Inertia `can` props for LMS management surfaces cannot be verified.

Recommended fix after review:

- Add accepted LMS permission names to `Modules\Core\Enums\Permission`.
- Update `RolePermissionSeeder` role mapping.
- Add real assertions in `tests/Feature/LMS/RolePermissionMatrixTest.php`.

Fix applied:

- Added 17 LMS permission enum cases.
- Updated role permission seeder.
- `LmsJapaneseClassSeeder` now ensures role/permission seed is refreshed when LMS permissions are missing.
- Added real assertions in `RolePermissionMatrixTest.php`.
- Verified current DB has 17 `lms.*` permissions after seeding.

### F-02 - Classroom position seed values do not fully match permission spec

Severity: Medium

Status: Fixed in 2026-05-21 fix pass

`17_Permission-Policy-Spec.md` defines classroom positions:

- `teacher`
- `assistant_teacher`
- `supervisor`
- `class_monitor`
- `student`
- `observer`

Original seed result:

| Position code | Rows |
|---|---:|
| `assistant` | 1 |
| `learner` | 3 |
| `teacher` | 1 |

Impact:

- Seed data does not cover the full classroom capability matrix.
- `assistant` should likely become `assistant_teacher`.
- `learner` should likely become `student`.
- Missing `supervisor`, `class_monitor`, and `observer` prevents meaningful permission matrix checks.

Recommended fix after review:

- Normalize seed `position_code` values to the accepted spec.
- Add minimal users/members for `supervisor`, `class_monitor`, and `observer`.
- Update `LmsSeedDatasetTest` to assert accepted position coverage.
- Convert relevant todos in `RolePermissionMatrixTest.php` when capability code exists.

Fix applied:

- Replaced `assistant` with `assistant_teacher`.
- Replaced `learner` with `student`.
- Added seed users/members for `supervisor`, `class_monitor`, and `observer`.
- Updated verification command to use accepted position codes.
- Added real seed coverage assertion for accepted position codes.

Current verified position coverage:

| Position code | Rows |
|---|---:|
| `assistant_teacher` | 1 |
| `class_monitor` | 1 |
| `observer` | 1 |
| `student` | 3 |
| `supervisor` | 1 |
| `teacher` | 1 |

### F-03 - CRUD route-level checks cannot run yet

Severity: Informational

Command:

```bash
php artisan route:list --path=lms --except-vendor --no-interaction
```

Result:

```text
Your application doesn't have any routes matching the given criteria.
```

Impact:

- Route/controller/Inertia CRUD checks cannot run yet.
- Current verification is limited to migrations, seed data, constraints, and cross-table consistency.

Recommended follow-up:

- Keep current `todo()` skeletons.
- Convert the relevant todo to a real Pest test whenever each LMS route/service is implemented.

## 11. Not Run

The following checklist areas were not run because implementation does not exist yet:

- route-level course CRUD;
- route-level classroom CRUD;
- route-level invitation accept/revoke;
- route-level quiz/question bank CRUD;
- route-level assignment/submission/gradebook;
- policy checks using real LMS policies;
- Inertia `can` prop parity;
- reporting refresh jobs;
- scheduler/queue checks.

These are already represented by LMS `todo()` tests and should be converted during feature implementation.

## 12. Recommended Fix Order

The original fix recommendations have been applied for F-01 and F-02.

Remaining recommended follow-up:

1. Convert CRUD todo tests to real tests per implemented task.
2. Keep `php artisan lms:verify-database-workflows --no-interaction` in pre-handoff verification until route/service tests cover the same flows.
3. Apply a fresh migration on local development databases when check constraints need to exist locally; current already-migrated DBs will not receive edited design-time constraints without a fresh rebuild or explicit forward migration.

## 13. Current Decision

Status: Fix pass completed; awaiting user review.

No route/service-level LMS CRUD implementation exists yet, so route-level CRUD verification remains pending.
