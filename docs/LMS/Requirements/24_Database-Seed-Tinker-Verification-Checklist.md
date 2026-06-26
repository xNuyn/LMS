# 24_Database-Seed-Tinker-Verification-Checklist.md - LMS Database, Seed, and Tinker Verification Checklist

Project: LMS Rebuild
Document Type: Database Verification Checklist
Version: v0.1
Status: Draft for Review
Created: 2026-05-21

---

## 1. Purpose

This checklist defines how to verify LMS database correctness before and during backend implementation.

It covers:

- seed dataset completeness;
- table, foreign key, unique, nullable, and lifecycle correctness;
- CRUD flow smoke checks;
- cross-table logic where one LMS workflow affects another;
- exploratory Tinker checks that should later become Pest tests.

Use this document together with:

- `06_ERD.md`
- `17_Permission-Policy-Spec.md`
- `18_Lifecycle-State-Design.md`
- `19_Data-Dictionary-Migration-Plan.md`
- `22_Test-Matrix.md`
- `tests/Feature/LMS/LmsSeedDatasetTest.php`

## 2. Verification Rules

- Prefer Pest tests for repeatable checks.
- Use Tinker only for manual exploration, debugging, or pre-test discovery.
- Wrap any Tinker mutation check in a transaction and roll it back.
- Do not run destructive commands against shared, staging, or production databases.
- Every manual check that catches a bug must become a Pest test before the task is considered done.
- PostgreSQL is the target database for LMS schema validation.

## 3. Baseline Commands

Run after migration or seed changes:

```bash
php artisan migrate --no-interaction
php artisan db:seed --class=RolePermissionSeeder --no-interaction
php artisan db:seed --class=LmsMasterDataSeeder --no-interaction
php artisan db:seed --class=LmsJapaneseClassSeeder --no-interaction
php artisan lms:verify-database-workflows --no-interaction
php artisan test --compact tests/Feature/LMS/LmsMasterDataTest.php
php artisan test --compact tests/Feature/LMS/LmsSeedDatasetTest.php
php artisan test --compact tests/Feature/LMS
vendor/bin/pint --dirty --format agent
```

For full handoff:

```bash
php artisan test --compact
git diff --check -- database/migrations database/seeders tests docs/LMS
```

## 4. Master Data Checklist

Master data is mandatory foundation data. It must remain safe to run in non-demo environments and must not create learner workflow/demo records.

| Check | Method | Pass criteria |
|---|---|---|
| Core roles exist | Run `RolePermissionSeeder` | `super_admin`, `company_admin`, `manager`, `staff`, `guest` exist |
| LMS permissions exist | Run `RolePermissionSeeder` | 17 `lms.*` permissions exist |
| Default company exists | Run `LmsMasterDataSeeder` | `companies.slug = opendev` exists |
| Japanese subject exists | Query `lms_question_subjects` | `JPN` exists |
| Japanese levels exist | Query `lms_question_levels` | `JLPT_N5`, `JLPT_N4`, `JLPT_N3`, `JLPT_N2`, `JLPT_N1` exist |
| Japanese topics exist | Query `lms_question_topics` | 11 core Japanese topics exist |
| Master seed does not create demo users | Query `users` after master-only seed | `0` demo users |
| Master seed does not create workflow records | Query content/classroom/runtime tables after master-only seed | no courses, quizzes, classrooms, enrollments, submissions, or reports |
| Master seed is idempotent | Run `LmsMasterDataSeeder` twice | row counts for master records do not increase |

## 5. Demo Seed Dataset Checklist

| Check | Method | Pass criteria |
|---|---|---|
| All LMS-owned tables have seed rows | Pest: `LmsSeedDatasetTest` or Tinker table count | 50 `lms_*` tables exist and none are empty |
| Seeder is idempotent | Run seeder twice | Row counts for key records do not increase |
| Japanese N5 course exists | Query `lms_courses.slug` | `japanese-n5-foundation` exists and is `published` |
| Draft content state exists | Query `lms_courses.status` | `japanese-n4-bridge` exists and is `draft` |
| Active classroom exists | Query `lms_classrooms.code` | `JPN-N5-MORNING` exists and is `active` |
| Archived classroom exists | Query `lms_classrooms.status` | At least one archived classroom exists |
| All lesson types are represented | Query `lms_lessons.lesson_type` | `text`, `embed`, `flashcard`, `slideshow`, `quiz` exist |
| Japanese master taxonomy remains available | Query taxonomy tables | 1 subject, 5 levels, and 11 topics exist |
| Common question types are represented | Query `lms_question_bank_questions.question_type` | 12 accepted question types exist |
| Common quiz types are represented | Query `lms_quizzes.quiz_type` | `practice`, `graded_quiz`, `exam`, `placement_test`, `checkpoint`, `survey`, and `homework` exist |
| Quiz versioning exists | Query `lms_quiz_versions` and binding table | Quiz lesson references a quiz version |
| Question versioning exists | Query `lms_question_versions` and quiz items | Fixed quiz items can reference question versions |
| Question pool item exists | Query `lms_quiz_question_items.item_type` | At least one `question_pool` item has `pool_filter_json` and `draw_count` |
| Media attachment exists | Query `lms_media_attachments` | Course cover and submission file attachments exist |
| Classroom membership positions exist | Query `lms_classroom_members.position_code` | `teacher`, `assistant_teacher`, `supervisor`, `class_monitor`, `student`, and `observer` are represented |
| Pending and accepted invitations exist | Query `lms_classroom_invitations.status` | `pending` and `accepted` states exist |
| Submission states exist | Query `lms_submissions.status` | `submitted` and `returned` exist |
| Grade states exist | Query `lms_assignment_grades.status` | Pending and returned grade cases exist |
| Direct learner exists | Query `users.company_id IS NULL` | Direct learner has enrollment/progress without company |
| At-risk learner exists | Query engagement summary | `risk_level = high` exists |
| Reporting snapshot exists | Query `lms_report_snapshots` | `classroom_progress` snapshot exists |

Useful Tinker summary:

```bash
php artisan tinker --execute '$tables = collect(DB::select("select tablename from pg_tables where schemaname = current_schema() and tablename like ? order by tablename", ["lms_%"])); $empty = []; $rows = 0; foreach ($tables as $row) { $count = DB::table($row->tablename)->count(); $rows += $count; if ($count === 0) { $empty[] = $row->tablename; } } dump(["tables" => $tables->count(), "empty" => $empty, "lms_rows" => $rows]);'
```

## 6. Structural Database Checklist

| Check | Method | Pass criteria |
|---|---|---|
| Migration order is valid | Fresh migration on disposable DB | All migrations run without FK errors |
| Core `users.company_id` supports direct learners | Schema inspection | Column is nullable |
| LMS foreign keys exist | PostgreSQL catalog query | Every intended FK exists |
| Delete behavior is intentional | FK inspection + rollback mutation | `cascade`, `restrict`, and `nullOnDelete` match docs |
| Unique company course slug works | Duplicate insert attempt in rollback transaction | Duplicate `company_id, slug` is rejected |
| Unique classroom code works | Duplicate insert attempt | Duplicate `company_id, code` is rejected |
| Active membership uniqueness works | Duplicate active member attempt | Duplicate active member is rejected |
| Pending invitation uniqueness works | Duplicate pending invitation email case-insensitive attempt | Duplicate pending invitation is rejected |
| Current submission uniqueness works | Duplicate current submission attempt | Duplicate current non-cancelled submission is rejected |
| Direct/classroom enrollment uniqueness works | Duplicate enrollment attempts | Duplicate direct or classroom enrollment is rejected |
| Direct/classroom progress uniqueness works | Duplicate progress attempts | Duplicate direct or classroom progress is rejected |
| JSON/JSONB payloads are valid | Query JSON fields | Seeded payloads are valid arrays/objects |
| Soft delete columns exist where required | Schema inspection | Soft-delete tables match lifecycle docs |
| Indexes cover policy filters | PostgreSQL index query | Company/status/user/classroom filters have indexes |

PostgreSQL FK/index summary:

```bash
php artisan tinker --execute 'dump(["lms_tables" => DB::table("information_schema.tables")->where("table_schema", "public")->where("table_name", "like", "lms_%")->count(), "foreign_keys" => DB::selectOne("select count(*) as count from information_schema.table_constraints where constraint_type = ? and table_schema = current_schema() and table_name like ?", ["FOREIGN KEY", "lms_%"])->count, "unique_constraints" => DB::selectOne("select count(*) as count from information_schema.table_constraints where constraint_type = ? and table_schema = current_schema() and table_name like ?", ["UNIQUE", "lms_%"])->count]);'
```

## 7. Safe Tinker Mutation Pattern

Use this pattern for manual mutation checks:

```bash
php artisan tinker --execute 'DB::beginTransaction(); try { /* insert/update/delete check here */ dump("check passed or expected exception observed"); } finally { DB::rollBack(); }'
```

For checks that should throw, catch the exception explicitly:

```bash
php artisan tinker --execute 'DB::beginTransaction(); try { DB::table("lms_courses")->insert(["id" => Modules\Core\Support\Uuid\Uuid7::new(), "company_id" => DB::table("companies")->value("id"), "title" => "Duplicate", "slug" => "japanese-n5-foundation", "status" => "draft", "created_at" => now(), "updated_at" => now()]); dump("unexpected success"); } catch (Throwable $e) { dump(class_basename($e)); } finally { DB::rollBack(); }'
```

## 8. CRUD Flow Checklist

These checks start as Tinker/service-level exploration and must become Pest tests when the relevant route/service exists.

Before route/service implementation exists, run:

```bash
php artisan lms:verify-database-workflows --no-interaction
```

This command creates representative workflow data directly against PostgreSQL, checks the database effects, validates negative unique constraints, and rolls back all inserted rows.

### 8.1 Course and Content

- [ ] Create course draft with unique slug.
- [ ] Update course metadata without changing published revision.
- [ ] Attach cover media to course.
- [ ] Create module under course.
- [ ] Reorder modules.
- [ ] Create text lesson.
- [ ] Create embed lesson.
- [ ] Create flashcard lesson.
- [ ] Create slideshow lesson.
- [ ] Create quiz lesson binding.
- [ ] Publish course revision snapshot.
- [ ] Archive course and confirm existing classroom snapshot still points to revision.
- [ ] Soft-delete draft lesson and confirm it is hidden from normal queries.

### 8.2 Quiz and Question Bank

- [ ] Create subject, level, and topic.
- [ ] Create accepted question types: single choice, multiple choice, true/false, short answer, essay, fill blank, matching, ordering, numeric, listening, audio response, and file upload.
- [ ] Create question version snapshot.
- [ ] Create accepted quiz types: practice, graded quiz, exam, placement test, checkpoint, survey, and homework.
- [ ] Add quiz section.
- [ ] Add quiz settings.
- [ ] Attach question version to fixed quiz item.
- [ ] Add question pool item with pool filter and draw count.
- [ ] Publish quiz version snapshot.
- [ ] Bind quiz version to lesson.
- [ ] Update question after quiz publication and confirm quiz item remains on old version.

### 8.3 Media

- [ ] Create media asset with file metadata.
- [ ] Attach asset to course cover.
- [ ] Attach asset to submission.
- [ ] Replace course cover and confirm old asset remains available.
- [ ] Soft-delete media asset and confirm protected access behavior is defined.
- [ ] Deny cross-company media attachment.

### 8.4 Classroom and Members

- [ ] Create classroom with active lifecycle state.
- [ ] Update classroom schedule.
- [ ] Archive classroom.
- [ ] Add teacher membership.
- [ ] Add assistant membership.
- [ ] Add learner membership.
- [ ] Reject duplicate active membership.
- [ ] Mark member as left/suspended and confirm active uniqueness allows a new active row only if intended.
- [ ] Create pending invitation.
- [ ] Reject duplicate pending invitation with case-insensitive email.
- [ ] Accept invitation and create or activate membership.
- [ ] Reject expired invitation.
- [ ] Attach published course revision to classroom.
- [ ] Reject draft course attachment.

### 8.5 Assignment, Submission, Gradebook

- [ ] Create manual assignment.
- [ ] Create quiz-backed assignment from quiz version.
- [ ] Publish assignment.
- [ ] Close assignment.
- [ ] Learner saves draft submission.
- [ ] Learner submits current attempt.
- [ ] Reject duplicate current non-cancelled submission.
- [ ] Learner attaches submission file.
- [ ] Teacher grades submission.
- [ ] Teacher returns feedback.
- [ ] Pending grade appears for submitted but ungraded work.
- [ ] Rubric criteria scores sum to grade total when rubric is used.
- [ ] Learner can view own returned feedback only.
- [ ] Another learner cannot view the feedback.

### 8.6 Learner Runtime

- [ ] Enroll learner through classroom course.
- [ ] Enroll direct learner without company.
- [ ] Reject duplicate classroom enrollment.
- [ ] Reject duplicate direct enrollment.
- [ ] Start lesson attempt.
- [ ] Complete lesson attempt.
- [ ] Update progress after completion.
- [ ] Mark course complete when all required lessons are complete.
- [ ] Create bookmark.
- [ ] Create private note.
- [ ] Confirm learner cannot access another learner note/bookmark.

### 8.7 Engagement and Reporting

- [ ] Create lesson completion engagement event.
- [ ] Create overdue assignment engagement event.
- [ ] Create check-in.
- [ ] Submit check-in response once.
- [ ] Reject duplicate check-in response.
- [ ] Reject response after close date.
- [ ] Create reminder for at-risk learner.
- [ ] Refresh learner engagement summary.
- [ ] Create recommendation from at-risk signals.
- [ ] Trigger engagement rule and open alert.
- [ ] Resolve engagement alert.
- [ ] Refresh classroom stats from source tables.
- [ ] Refresh course stats from source tables.
- [ ] Refresh learner stats from source tables.
- [ ] Create report snapshot from filters.
- [ ] Expire report snapshot after retention window.

## 9. Cross-Domain Interaction Checklist

| Flow | Verify |
|---|---|
| Course publish -> classroom curriculum | Classroom attaches immutable course revision, not mutable draft |
| Quiz publish -> lesson binding | Lesson uses quiz version snapshot |
| Classroom membership -> learner runtime | Only active members can access classroom course |
| Invitation accept -> member/enrollment | Accepted invite results in active membership and expected learning access |
| Lesson completion -> progress | Completed attempts update progress counters and status |
| Assignment due -> engagement | Overdue assignment creates event/summary signal/reminder candidate |
| Submission return -> feedback | Returned grade changes learner feedback visibility |
| Grade return -> report | Grade status affects gradebook/report aggregates |
| Member removal -> access | Removed/suspended member loses runtime access but history remains |
| Archived classroom -> mutation denial | Existing data remains readable but new mutations are denied |
| Direct learner -> company-null access | Direct learner can access own direct enrollment but not company management |
| Cross-company content -> denial | Matching permissions do not bypass company scope |

## 10. Negative Case Checklist

- [ ] Invalid foreign key insert fails.
- [ ] Duplicate course slug in same company fails.
- [ ] Same course slug in different company succeeds if companies exist.
- [ ] Duplicate classroom code in same company fails.
- [ ] Duplicate active classroom member fails.
- [ ] Pending invitation duplicate by different email case fails.
- [ ] Accepted invitation does not block new pending invite unless policy says so.
- [ ] Duplicate current submission fails.
- [ ] Cancelled old submission does not block new current attempt if policy says so.
- [ ] Direct enrollment duplicate fails.
- [ ] Classroom enrollment duplicate fails.
- [ ] Progress duplicate fails.
- [ ] Student cannot read another learner submission.
- [ ] Teacher cannot operate classroom without membership or organization permission.
- [ ] Archived content/classroom rejects mutation.
- [ ] Deleted media cannot be attached to new records.

## 11. Promotion to Automated Tests

Each checklist item should be converted into a Pest test when the relevant implementation exists.

Suggested target files:

| Checklist area | Test file |
|---|---|
| Seed and schema smoke | `tests/Feature/LMS/LmsSeedDatasetTest.php` |
| Course/content | `tests/Feature/LMS/ContentManagementTest.php` |
| Classroom/member/invitation | `tests/Feature/LMS/ClassroomManagementTest.php` |
| Quiz/question bank | `tests/Feature/LMS/AssessmentManagementTest.php` |
| Assignment/submission/grade | `tests/Feature/LMS/AssignmentGradebookTest.php` |
| Learner runtime | `tests/Feature/LMS/LearnerRuntimeTest.php` |
| Engagement | `tests/Feature/LMS/EngagementWorkflowTest.php` |
| Reporting | `tests/Feature/LMS/ReportingWorkflowTest.php` |
| Role/permission/policy | `tests/Feature/LMS/RolePermissionMatrixTest.php`, `tests/Feature/LMS/AuthorizationPolicyTest.php` |
| Validation | `tests/Feature/LMS/ValidationContractTest.php` |

## 12. Completion Criteria

Database verification is complete when:

- all seed checklist items pass;
- all structural database checklist items pass on PostgreSQL;
- all CRUD flow checklist items are either covered by Pest tests or explicitly deferred;
- all cross-domain interaction checks are covered by Pest tests before the affected feature ships;
- all negative cases tied to constraints or authorization are automated;
- no manual Tinker-only check remains as the only protection for shipped logic.
