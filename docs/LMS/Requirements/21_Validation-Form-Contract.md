# 21_Validation-Form-Contract.md - LMS Validation and Form Contract

Project: LMS Rebuild
Document Type: Validation / Form Contract
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document defines write payloads and validation ownership for LMS forms.

All write actions must use Laravel Form Requests. Validation errors must map to frontend field names.

## 2. General Rules

- Form Requests own validation and authorization.
- Controllers stay thin and delegate mutations to services/actions.
- Field names in React forms must match validation keys.
- Backend must re-check policy even if UI hides the action.
- Validation rules must include lifecycle and scope constraints where relevant.

## 3. MVP Form Contracts

### Course Create / Update

Fields:

```text
title required string max:255
slug nullable string max:255 unique within company
subtitle nullable string max:255
description nullable string
language nullable string max:20
difficulty nullable string max:50
estimated_duration_minutes nullable integer min:1
cover_media_id nullable uuid exists:lms_media_assets,id scoped to company
```

Authorization:

```text
lms.content.create or lms.content.update
company scope required
course must be editable
```

### Lesson Create / Update

Fields:

```text
module_id required uuid exists in same course
title required string max:255
lesson_type required enum:text,embed,quiz,flashcard,slideshow
estimated_duration_minutes nullable integer min:1
is_free_preview boolean
display_order nullable integer min:0
content fields depend on lesson_type
```

Authorization:

```text
lms.content.update
course must be draft/editable
```

### Quiz Create / Update

Fields:

```text
title required string max:255
description nullable string
quiz_type required enum:practice,graded_quiz,exam,placement_test,checkpoint,survey,homework
status controlled by lifecycle action, not free-form update
time_limit_minutes nullable integer min:1
attempt_limit nullable integer min:1
available_from nullable datetime
available_until nullable datetime after_or_equal:available_from
shuffle_questions boolean
shuffle_choices boolean
randomize_sections boolean
pass_score nullable numeric min:0
grading_mode required enum:auto,manual,mixed
question_selection_mode required enum:fixed,random_pool,hybrid
question_count nullable integer min:1
show_result_policy required enum:after_submit,after_close,manual_release,never
review_policy_json nullable json
```

Authorization:

```text
lms.content.create or lms.content.update
company scope required
quiz must be draft/editable
```

### Question Bank Question Create / Update

Fields:

```text
question_type required enum:single_choice,multiple_choice,true_false,short_answer,essay,fill_blank,matching,ordering,numeric,listening,audio_response,file_upload
prompt_md required string
stimulus_json required for listening questions, nullable otherwise
choices_json required for choice, matching, ordering, and listening questions
correct_answer_json nullable json
answer_schema_json required for essay, audio_response, file_upload when manual review needs upload/recording constraints
explanation_md nullable string
points nullable numeric min:0
difficulty nullable string max:50
grading_method required enum:auto,manual,mixed
status controlled by lifecycle action, not free-form update
```

Authorization:

```text
lms.content.create or lms.content.update
company scope required
question must be draft/editable
```

### Media Upload

Fields:

```text
file required file max configured LMS upload size
title nullable string max:255
asset_type required enum:image,video,audio,document,other
metadata_json nullable json
```

Authorization:

```text
lms.media.manage
company scope required
file type and extension must be allowed
```

### Classroom Create / Update

Fields:

```text
name required string max:255
code nullable string max:100 unique within company
description nullable string
starts_at nullable date
ends_at nullable date after_or_equal:starts_at
status controlled by lifecycle action, not free-form update
```

Authorization:

```text
lms.classroom.create or lms.classroom.update
company scope required
```

### Invite Learner

Fields:

```text
email required email max:255
position_code required enum:student,observer,assistant_teacher,teacher,supervisor,class_monitor
expires_at nullable date after:now
message nullable string max:1000
```

Authorization:

```text
lms.member.manage or classroom teacher with invite capability
classroom must be active or draft according to policy
duplicate active invitation/member blocked
```

### Assignment Create / Update

Fields:

```text
title required string max:255
description nullable string
source_type required enum:lesson,quiz,classroom_course,manual,external
source_id nullable uuid required unless manual/external policy allows blank
due_at nullable date
max_score nullable numeric min:0
pass_score nullable numeric min:0 lte:max_score
recipient_scope nullable enum:all,selected
recipient_user_ids nullable array of classroom member user ids
```

Authorization:

```text
lms.assignment.manage or classroom position capability
classroom must be active
```

### Student Submission Draft / Submit

Fields:

```text
body_md nullable string
file_ids nullable array of uuid values
action required enum:save_draft,submit,resubmit
```

Authorization:

```text
authenticated learner
active classroom membership
assignment open for learner
submission lifecycle allows action
```

### Grade / Feedback Return

Fields:

```text
score nullable numeric min:0 lte:max_score
max_score nullable numeric min:0
passed nullable boolean
feedback_md nullable string
status required enum:graded,returned,needs_revision
revision_due_at nullable date after:now
```

Authorization:

```text
lms.grade.manage or classroom grader capability
learner cannot grade own submission
grade lifecycle allows action
```

## 4. Validation Tests

Every form contract requires tests for:

- required fields;
- invalid enum values;
- cross-company ids;
- unauthorized users;
- invalid lifecycle state;
- duplicate constraints;
- success redirect and flash behavior.

## 4.1 Form Request Mapping

| Write route/action | Form Request |
|---|---|
| `lms.courses.store` / `lms.courses.update` | `CourseUpsertRequest` |
| `lms.courses.publish` | `CoursePublishRequest` |
| `lms.courses.lessons.store` / `lms.courses.lessons.update` | `LessonUpsertRequest` |
| `lms.quizzes.store` / `lms.quizzes.update` | `QuizUpsertRequest` |
| `lms.quizzes.publish` | `QuizPublishRequest` |
| `lms.quizzes.questions.store` / `lms.quizzes.questions.update` | `QuizQuestionItemRequest` |
| `lms.question-bank.store` / `lms.question-bank.update` | `QuestionBankQuestionUpsertRequest` |
| `lms.media.store` | `MediaUploadRequest` |
| `lms.media.attach` | `MediaAttachRequest` |
| `lms.classrooms.store` / `lms.classrooms.update` | `ClassroomUpsertRequest` |
| `lms.classrooms.members.store` / `lms.classrooms.members.update` | `ClassroomMemberUpsertRequest` |
| `lms.classrooms.members.invite` | `ClassroomInvitationRequest` |
| `lms.classrooms.curriculum.store` / `lms.classrooms.curriculum.update` | `ClassroomCurriculumRequest` |
| `lms.classrooms.assignments.store` / `lms.classrooms.assignments.update` | `AssignmentUpsertRequest` |
| `lms.classrooms.gradebook.return` | `GradeFeedbackReturnRequest` |
| `lms.invitations.accept` | `InvitationAcceptRequest` |
| `lms.student.learning.complete` | `LessonCompleteRequest` |
| `lms.student.assignments.draft` / `submit` / `resubmit` | `StudentSubmissionRequest` |
| `lms.student.feedback.read` | `FeedbackReadRequest` |
| `lms.student.notes.store` / `update` | `StudentNoteRequest` |
| `lms.student.bookmarks.store` / `update` | `StudentBookmarkRequest` |

## 5. Acceptance Criteria

- Every MVP write route maps to a Form Request.
- Every Form Request has validation and authorization tests.
- Every frontend form uses the same field names as this contract.
- Any fields not listed here require updating this document before implementation.
