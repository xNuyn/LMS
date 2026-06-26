# 06_ERD.md - LMS Entity Relationship Design

Project: LMS Rebuild  
Document Type: ERD / Data Model Design  
Version: v1.1 Accepted Baseline
Status: Accepted
Created: 2026-05-19
Updated: 2026-05-21

---

## 1. Purpose

This document defines the proposed LMS data model.

This is a production draft and should be reviewed before migration implementation.

## 2. Data Modeling Principles

- All LMS-owned tables use `lms_` prefix.
- Use UUIDv7 primary keys for LMS-owned tables. Laravel `HasUuids` / `Str::uuid7()` is the runtime convention; deterministic seed UUIDs must use the approved seed helper.
- LMS references Core `users.id` through user-related fields.
- LMS references Core `companies.id` through `company_id`.
- Tenant-owned LMS records should have `company_id`.
- Course and classroom data must remain separated.
- Learner participation must be represented by classroom membership.
- Official grade and feedback must not be stored only on learner submission records.
- Use soft delete where business restoration/audit value exists.
- Use status enums for important lifecycle states.

## 3. Core References

LMS references but does not own:

```text
users
companies
roles / permissions
notifications
audit_logs
jobs / queues
```

## 4. Course Tables

### 4.1 lms_courses

Purpose: Course root entity.

Suggested columns:

```text
id uuid7 pk
company_id uuid7 not null
title varchar
slug varchar
subtitle varchar nullable
description text nullable
cover_media_id uuid7 nullable
language varchar nullable
difficulty varchar nullable
estimated_duration_minutes int nullable
status enum(draft,published,archived)
created_by uuid7
updated_by uuid7 nullable
published_at timestamp nullable
archived_at timestamp nullable
created_at timestamp
updated_at timestamp
deleted_at timestamp nullable
```

Indexes:

```text
index(company_id)
unique(company_id, slug)
index(company_id, status)
```

### 4.2 lms_course_modules

```text
id uuid7 pk
company_id uuid7
course_id uuid7
title varchar
description text nullable
display_order int
status enum(draft,published,archived)
created_at
updated_at
deleted_at nullable
```

### 4.3 lms_lessons

```text
id uuid7 pk
company_id uuid7
course_id uuid7
module_id uuid7
title varchar
slug varchar
lesson_type enum(text,embed,quiz,flashcard,slideshow)
display_order int
estimated_duration_minutes int nullable
is_free_preview boolean default false
status enum(draft,published,archived)
created_at
updated_at
deleted_at nullable
```

### 4.4 lms_course_revisions

```text
id uuid7 pk
company_id uuid7
course_id uuid7
revision_no int
title varchar
snapshot_json json
published_by uuid7
published_at timestamp
status enum(active,superseded,archived)
created_at
updated_at
```

Constraints:

```text
unique(course_id, revision_no)
```

## 5. Lesson Content Tables

### 5.1 lms_lesson_texts

```text
id uuid7 pk
company_id uuid7
lesson_id uuid7 unique
body_md longtext
created_at
updated_at
```

### 5.2 lms_lesson_embeds

```text
id uuid7 pk
company_id uuid7
lesson_id uuid7 unique
embed_type varchar
embed_url text
title varchar nullable
metadata_json json nullable
created_at
updated_at
```

### 5.3 lms_lesson_quiz_bindings

```text
id uuid7 pk
company_id uuid7
lesson_id uuid7 unique
quiz_id uuid7
quiz_version_id uuid7 nullable
quiz_snapshot_json json nullable
created_at
updated_at
```

Other future tables:

```text
lms_lesson_flashcard_bindings
lms_lesson_slideshow_bindings
```

## 6. Quiz and Question Bank Tables

### 6.1 lms_quizzes

```text
id uuid7 pk
company_id uuid7
title varchar
description text nullable
quiz_type enum(practice,graded_quiz,exam,placement_test,checkpoint,survey,homework)
status enum(draft,published,archived)
visibility enum(private,company,organization,public)
created_by uuid7
published_at timestamp nullable
created_at
updated_at
deleted_at nullable
```

### 6.2 lms_quiz_sections

```text
id uuid7 pk
company_id uuid7
quiz_id uuid7
title varchar
display_order int
created_at
updated_at
```

### 6.3 lms_quiz_question_items

```text
id uuid7 pk
company_id uuid7
quiz_id uuid7
section_id uuid7 nullable
item_type enum(fixed_question,question_pool)
question_id uuid7 nullable
question_version_id uuid7 nullable
pool_filter_json json nullable
draw_count int nullable
display_order int
points decimal nullable
is_required boolean default true
settings_json json nullable
created_at
updated_at
```

### 6.4 lms_quiz_settings

```text
id uuid7 pk
company_id uuid7
quiz_id uuid7 unique
time_limit_minutes int nullable
attempt_limit int nullable
available_from timestamp nullable
available_until timestamp nullable
shuffle_questions boolean default false
shuffle_choices boolean default false
randomize_sections boolean default false
pass_score decimal nullable
grading_mode enum(auto,manual,mixed) default auto
question_selection_mode enum(fixed,random_pool,hybrid) default fixed
question_count int nullable
show_result_policy enum(after_submit,after_close,manual_release,never)
review_policy_json json nullable
created_at
updated_at
```

### 6.5 lms_question_bank_questions

```text
id uuid7 pk
company_id uuid7
subject_id uuid7 nullable
level_id uuid7 nullable
topic_id uuid7 nullable
parent_question_id uuid7 nullable
question_type enum(single_choice,multiple_choice,true_false,short_answer,essay,fill_blank,matching,ordering,numeric,listening,audio_response,file_upload)
prompt_md longtext
stimulus_json json nullable
choices_json json nullable
correct_answer_json json nullable
answer_schema_json json nullable
explanation_md longtext nullable
points decimal default 1
difficulty varchar nullable
grading_method enum(auto,manual,mixed) default auto
metadata_json json nullable
status enum(draft,published,archived)
visibility enum(private,company,organization,public)
created_by uuid7
created_at
updated_at
deleted_at nullable
```

### 6.6 Taxonomy Tables

Question taxonomy tables are `Should` scope. Do not include them in baseline MVP migrations unless ADR-010 is promoted.

```text
lms_question_subjects
lms_question_levels
lms_question_topics
```

Common columns:

```text
id
company_id
name
code
description nullable
display_order
created_at
updated_at
```

### 6.7 lms_question_versions

```text
id uuid7 pk
company_id uuid7
question_id uuid7
version_no int
snapshot_json json
created_by uuid7
created_at
```

## 7. Media Tables

### 7.1 lms_media_assets

```text
id uuid7 pk
company_id uuid7
disk varchar
path text
original_name varchar
mime_type varchar
size_bytes bigint
checksum varchar nullable
asset_type enum(image,video,audio,document,other)
title varchar nullable
metadata_json json nullable
uploaded_by uuid7
created_at
updated_at
deleted_at nullable
```

### 7.2 lms_media_attachments

```text
id uuid7 pk
company_id uuid7
media_asset_id uuid7
attachable_type varchar
attachable_id uuid7
purpose varchar nullable
display_order int nullable
created_at
updated_at
```

Indexes:

```text
index(company_id, attachable_type, attachable_id)
```

## 8. Classroom Tables

### 8.1 lms_classrooms

```text
id uuid7 pk
company_id uuid7
name varchar
code varchar
description text nullable
status enum(draft,active,closed,archived)
starts_at timestamp nullable
ends_at timestamp nullable
created_by uuid7
updated_by uuid7 nullable
created_at
updated_at
deleted_at nullable
```

Constraints:

```text
unique(company_id, code)
```

### 8.2 lms_classroom_members

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
user_id uuid7
position_code varchar
status enum(invited,active,suspended,left,removed)
source enum(invite,manual,import)
invited_by uuid7 nullable
joined_at timestamp nullable
left_at timestamp nullable
created_at
updated_at
```

Constraints:

```text
unique(classroom_id, user_id)
index(user_id, company_id)
```

### 8.3 lms_classroom_invitations

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
email varchar
token_hash varchar
position_code varchar
status enum(pending,accepted,expired,revoked)
expires_at timestamp
accepted_by uuid7 nullable
accepted_at timestamp nullable
created_by uuid7
created_at
updated_at
```

### 8.4 lms_classroom_courses

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
course_id uuid7
course_revision_id uuid7
course_snapshot_json json nullable
display_order int
starts_at timestamp nullable
ends_at timestamp nullable
status enum(active,closed,archived)
created_by uuid7
created_at
updated_at
```

## 9. Assignment / Submission / Gradebook Tables

### 9.1 lms_classroom_assignments

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
title varchar
description text nullable
source_type varchar
source_id uuid7 nullable
source_version_id uuid7 nullable
source_snapshot_json json nullable
due_at timestamp nullable
max_score decimal nullable
pass_score decimal nullable
status enum(draft,published,closed,archived)
created_by uuid7
published_at timestamp nullable
created_at
updated_at
deleted_at nullable
```

### 9.2 lms_submissions

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
assignment_id uuid7
learner_id uuid7
attempt_no int default 1
is_current boolean default true
status enum(draft,submitted,late,returned,resubmitted,cancelled)
body_md longtext nullable
submitted_at timestamp nullable
returned_at timestamp nullable
created_at
updated_at
```

### 9.3 lms_submission_files

```text
id uuid7 pk
company_id uuid7
submission_id uuid7
media_asset_id uuid7
created_at
updated_at
```

### 9.4 lms_assignment_grades

```text
id uuid7 pk
company_id uuid7
classroom_id uuid7
assignment_id uuid7
learner_id uuid7
submission_id uuid7 nullable
score decimal nullable
max_score decimal nullable
passed boolean nullable
status enum(pending,graded,returned,needs_revision)
feedback_md longtext nullable
graded_by uuid7 nullable
graded_at timestamp nullable
returned_by uuid7 nullable
returned_at timestamp nullable
created_at
updated_at
```

### 9.5 Rubric Tables

Rubric tables are deferred by ADR-020. Baseline MVP uses `lms_assignment_grades` for simple score, max score, pass/fail, returned feedback, and revision request.

```text
lms_rubrics
lms_rubric_criteria
lms_submission_reviews
```

Detailed columns should be finalized only when rubric scope is promoted.

## 10. Learner Runtime Tables

### 10.1 lms_enrollments

```text
id uuid7 pk
company_id uuid7 nullable
user_id uuid7
course_id uuid7
classroom_id uuid7 nullable
classroom_course_id uuid7 nullable
source_type enum(direct,classroom)
status enum(active,completed,cancelled,withdrawn)
enrolled_at timestamp
completed_at timestamp nullable
created_at
updated_at
```

### 10.2 lms_lesson_attempts

```text
id uuid7 pk
company_id uuid7 nullable
user_id uuid7
course_id uuid7
lesson_id uuid7
classroom_id uuid7 nullable
classroom_course_id uuid7 nullable
status enum(started,completed,cancelled)
started_at timestamp
completed_at timestamp nullable
time_spent_seconds int nullable
metadata_json json nullable
created_at
updated_at
```

### 10.3 lms_progress

```text
id uuid7 pk
company_id uuid7 nullable
user_id uuid7
course_id uuid7
classroom_id uuid7 nullable
progress_percent decimal
completed_lessons int
total_lessons int
last_activity_at timestamp nullable
status enum(not_started,in_progress,completed)
created_at
updated_at
```

### 10.4 lms_bookmarks / lms_notes

Used for learner personal learning support.

## 11. Engagement Tables

Engagement tables are `Should` scope unless Product / Engineering promotes engagement into MVP.

```text
lms_engagement_events
lms_checkins
lms_checkin_responses
lms_reminders
lms_feedback_templates
lms_learner_engagement_summaries
lms_learning_recommendations
```

Detailed design must be finalized in `09_Engagement-Learning-Support-Design.md`.

## 12. Reporting Tables / Read Models

Potential read models:

```text
lms_classroom_stats
lms_course_stats
lms_learner_stats
lms_report_snapshots
```

ADR-026 selects computed metrics first. Add read models only for promoted reports or measured performance needs.

## 13. ERD Acceptance Criteria

- All main LMS entities are represented.
- Table ownership is clear.
- Company scope is clear.
- Course and classroom are separated.
- Learner multi-organization participation is supported.
- Assignment, submission, and grade ownership are explicit.
- Index and uniqueness constraints are defined for critical relationships.
