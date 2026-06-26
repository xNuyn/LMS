# Quiz Management and Learner Runtime Checklist

Project: LMS Rebuild
Document Type: End-to-End Quiz Implementation Plan and Checklist
Version: v0.2 Source-Aligned Draft
Status: Ready for Implementation Review
Created: 2026-05-23
Updated: 2026-05-23

---

## 1. Purpose

This document is the implementation guardrail for completing quiz functionality across:

- management quiz/question-bank authoring;
- quiz publishing and immutable versions;
- lesson and assignment quiz delivery;
- learner quiz runtime;
- quiz result/review;
- grading, progress, feedback, reporting, seed data, and tests.

Use this checklist before and during implementation. After each task is completed, review impact, run the relevant checks, create a commit, then mark the task done.

## 2. Current State

Existing baseline:

- [ ] Quiz CRUD, settings, sections, items, preview, and publish flow exist and must be reviewed before extension.
- [ ] Question bank CRUD/version baseline exists and must be reviewed before extension.
- [ ] `lms_lesson_quiz_bindings` exists and lessons can reference a quiz.
- [ ] Classroom assignments can use `source_type = quiz`.
- [ ] Student lesson runtime currently receives `content.quizId`.
- [ ] Student lesson UI currently shows a quiz handoff placeholder, not a runnable quiz.
- [ ] Existing API contract lists start/submit/result quiz runtime routes, but implementation is not present yet.

Known gaps:

- [ ] No learner quiz attempt table exists.
- [ ] No learner quiz answer table exists.
- [ ] No learner quiz runtime routes exist.
- [ ] No learner quiz draft/autosave route exists.
- [ ] No learner quiz runtime Inertia pages exist.
- [ ] No quiz scoring service exists for learner attempts.
- [ ] No quiz result/review page exists.
- [ ] No quiz attempt limit enforcement exists for learners.
- [ ] No quiz timer/expiration behavior exists for learners.
- [ ] No quiz attempt policy/model authorization layer exists.
- [ ] No integration from quiz results into lesson progress, assignment gradebook, feedback, or reporting exists.

## 3. Scope

### 3.1 Management Area

Routes and screens to review or complete:

| Area | Existing/Target Route | Existing/Target Page |
|---|---|---|
| Quiz list | `/lms/quizzes` | `resources/js/modules/lms/pages/quizzes/index.tsx` |
| Quiz create | `/lms/quizzes/create` | `resources/js/modules/lms/pages/quizzes/create.tsx` |
| Quiz edit | `/lms/quizzes/{quiz}/edit` | `resources/js/modules/lms/pages/quizzes/edit.tsx` |
| Quiz show/builder | `/lms/quizzes/{quiz}` | `resources/js/modules/lms/pages/quizzes/show.tsx` |
| Quiz preview | `/lms/quizzes/{quiz}/preview` | `resources/js/modules/lms/pages/quizzes/preview.tsx` |
| Quiz publish | `/lms/quizzes/{quiz}/publish` | action only |
| Question bank | `/lms/question-bank` | existing question pages |
| Lesson quiz binding | course lesson form | `resources/js/modules/lms/components/content/lesson-form.tsx` |
| Assignment quiz source | classroom assignment form | `resources/js/modules/lms/pages/classrooms/assignments.tsx` |
| Quiz attempt monitoring | target new route | target new page |

### 3.2 Learner Area

Target routes from the existing API contract, plus the draft-save endpoint required by the learner UX:

| Area | Target Route | Target Page |
|---|---|---|
| Start/resume quiz attempt | `GET /lms/student/classes/{classroom}/quizzes/{quiz}/attempt` | `resources/js/modules/lms/pages/student/quizzes/attempt.tsx` |
| Save draft answers | `PATCH /lms/student/quiz-attempts/{attempt}/answers` | action only |
| Final submit attempt | `POST /lms/student/quiz-attempts/{attempt}/submit` | action only |
| Quiz result/review | `GET /lms/student/quiz-attempts/{attempt}/result` | `resources/js/modules/lms/pages/student/quizzes/result.tsx` |
| Lesson quiz CTA | existing lesson route | `resources/js/modules/lms/pages/student/learning/lesson.tsx` |

Route decision before implementation:

- [x] Either keep the API contract `POST /classes/{classroom}/quizzes/{quiz}/attempt` as final submit, or update the API contract to the split draft/save/submit routes above.
- [x] Prefer split routes when preserving drafts, preventing double-submit, and supporting retries server-side.

## 4. Non-Goals

- [ ] Do not add external quiz engine dependencies without approval.
- [ ] Do not replace the existing quiz/question-bank authoring architecture unless a blocker is confirmed.
- [ ] Do not expose correct answers when quiz settings say results are hidden.
- [ ] Do not allow learners to access quizzes outside active student classroom membership.
- [ ] Do not make teacher/admin pages use the student shell.
- [ ] Do not make student quiz routes depend on management permissions.
- [ ] Do not block learner runtime on advanced import/taxonomy screens unless those screens are required by seeded test data.

## 5. Design Principles

- [ ] Quiz authoring should be strict, explicit, and hard to publish incorrectly.
- [ ] Learner runtime should feel focused, calm, and resilient on mobile.
- [ ] The learner should always understand progress, remaining time, unanswered questions, and submit state.
- [ ] Result visibility must follow quiz settings, not frontend assumptions.
- [ ] Published quiz versions must be immutable for learner attempts.
- [ ] Attempt answers must be recoverable after refresh.
- [ ] Auto-graded questions should grade immediately.
- [ ] Manual/mixed grading should create clear pending review states.
- [ ] All visible dates/times must use locale-aware formatting.
- [ ] UI must support `vi`, `en`, and `ja`.

### 5.1 Question Type Support Priority

This is implementation sequencing, not a final exclusion list.

| Priority | Question Types | Runtime Requirement | Scoring Requirement |
|---|---|---|---|
| Phase A | single choice, multiple choice, true/false, short answer, fill blank, numeric | fully runnable | auto-graded |
| Phase B | matching, ordering, listening | fully runnable | auto-graded when exact-match schema exists; listening is choice-like while seeded as audio stimulus plus answer key |
| Phase C | essay, audio response, file upload | fully runnable | manual or mixed grading state |
| Always | unknown/unsupported | visible fallback | not submitted as valid answer |

- [ ] Do not mark learner runtime complete until every seeded question type has either full support or a tested fallback.

## 6. Data Model Plan

### 6.1 New Tables

Add learner attempt tables unless an existing reusable attempt table is discovered during implementation.

Target table: `lms_quiz_attempts`

- [x] `id uuid7 pk`
- [x] `company_id uuid7 nullable`
- [x] `classroom_id uuid7 nullable`
- [x] `classroom_course_id uuid7 nullable`
- [x] `course_id uuid7 nullable`
- [x] `lesson_id uuid7 nullable`
- [x] `assignment_id uuid7 nullable`
- [x] `quiz_id uuid7`
- [x] `quiz_version_id uuid7 nullable`
- [x] `learner_id uuid7`
- [x] `attempt_no unsigned int`
- [x] `source_type enum(lesson,assignment,manual_preview)`
- [x] `status enum(in_progress,submitted,graded,expired,cancelled)`
- [x] `started_at timestamp`
- [x] `last_saved_at timestamp nullable`
- [x] `submitted_at timestamp nullable`
- [x] `graded_at timestamp nullable`
- [x] `score_released_at timestamp nullable`
- [x] `expires_at timestamp nullable`
- [x] `time_spent_seconds unsigned int nullable`
- [x] `score decimal nullable`
- [x] `max_score decimal nullable`
- [x] `passed boolean nullable`
- [x] `quiz_snapshot_json jsonb`
- [x] `settings_snapshot_json jsonb nullable`
- [x] `question_order_json jsonb nullable`
- [x] `metadata_json jsonb nullable`
- [x] `created_at`
- [x] `updated_at`

Target table: `lms_quiz_attempt_answers`

- [x] `id uuid7 pk`
- [x] `company_id uuid7 nullable`
- [x] `attempt_id uuid7`
- [x] `quiz_id uuid7`
- [x] `quiz_version_id uuid7 nullable`
- [x] `question_id uuid7 nullable`
- [x] `question_version_id uuid7 nullable`
- [x] `section_id uuid7 nullable`
- [x] `item_id uuid7 nullable`
- [x] `display_order unsigned int`
- [x] `question_type string`
- [x] `prompt_snapshot_json jsonb nullable`
- [x] `answer_json jsonb nullable`
- [x] `is_answered boolean default false`
- [x] `is_correct boolean nullable`
- [x] `score decimal nullable`
- [x] `max_score decimal nullable`
- [x] `feedback_md text nullable`
- [x] `answered_at timestamp nullable`
- [x] `save_sequence unsigned int default 0`
- [x] `graded_by uuid7 nullable`
- [x] `graded_at timestamp nullable`
- [x] `created_at`
- [x] `updated_at`

Indexes and constraints:

- [x] Unique attempt number by `quiz_id`, `learner_id`, `classroom_id`, `source_type`, `attempt_no` where classroom exists.
- [x] Unique direct attempt number by `quiz_id`, `learner_id`, `source_type`, `attempt_no` where classroom is null.
- [x] Unique answer row by `attempt_id`, `item_id`.
- [x] Index `learner_id`, `status`, `started_at`.
- [x] Index `classroom_id`, `quiz_id`, `status`.
- [x] Index `assignment_id`, `learner_id`, `status`.
- [x] Index `lesson_id`, `learner_id`, `status`.
- [x] Index `attempt_id`, `display_order`.
- [x] Enforce `submitted_at >= started_at` when submitted.
- [x] Enforce `score <= max_score` when both are present.
- [x] Enforce allowed attempt statuses.
- [x] Do not cascade-delete attempts when quizzes, lessons, or assignments are removed; keep snapshots auditable.

### 6.2 Models and Factories

- [x] Create `QuizAttempt` model.
- [x] Create `QuizAttemptAnswer` model.
- [x] Create attempt status enum.
- [x] Create attempt source type enum.
- [x] Add casts for timestamps, booleans, decimal scores, JSON snapshots, and enums.
- [x] Add relationships to quiz, version, learner, classroom, lesson, assignment, answers.
- [x] Add `QuizAttemptPolicy`.
- [x] Add answer authorization through attempt ownership or a dedicated `QuizAttemptAnswerPolicy`.
- [x] Add factories for attempt and answers.
- [x] Add factory states: `inProgress`, `submitted`, `graded`, `expired`, `passed`, `failed`.
- [ ] Add seed-safe UUID strategy if rows are added to demo seeder.

## 7. Backend Service Plan

### 7.1 Learner Access Service

- [x] Reuse active student classroom membership rules.
- [x] Require `position_code = student`.
- [x] Deny teacher/assistant/supervisor/observer/class monitor from learner runtime.
- [x] Verify quiz belongs to the classroom through lesson binding or assignment source.
- [x] Verify classroom course is active when quiz comes from lesson runtime.
- [x] Verify quiz assignment is published/open when quiz comes from assignment runtime.
- [ ] Deny archived/draft quizzes unless accessed through a published immutable version.
- [ ] Scope route model binding by classroom, quiz, attempt owner, and company.

### 7.2 Quiz Attempt Service

Target service: `Modules\LMS\Services\Student\StudentQuizAttemptService`

- [x] Resolve quiz source from lesson binding.
- [x] Resolve quiz source from classroom assignment.
- [x] Use `quiz_version_id` when available.
- [ ] Require published immutable `quiz_version_id` for graded quizzes and quiz-backed assignments.
- [ ] Fall back to latest published version only for explicitly allowed practice/ungraded contexts.
- [ ] Inspect the actual `QuizPublishService` snapshot shape before building the runtime mapper.
- [x] Snapshot quiz, settings, sections, selected items, and question versions at attempt start.
- [x] Create a new attempt when no resumable attempt exists.
- [x] Resume existing `in_progress` attempt when still valid.
- [x] Enforce `attempt_limit`.
- [x] Enforce `available_from` and `available_until`.
- [x] Set `expires_at` from `time_limit_minutes`.
- [x] Mark attempts expired when submitting after `expires_at`.
- [x] Preserve answer drafts across refresh.
- [x] Save drafts with ordering/race protection using `save_sequence` or an equivalent stale-write check.
- [x] Track `time_spent_seconds` on submit.
- [x] Use database transactions and row locks around start/resume, attempt number assignment, and final submit.
- [x] Make final submit idempotent for double-clicks and network retries.

### 7.3 Question Selection

- [ ] Support fixed question items.
- [ ] Support question pool items.
- [ ] Support hybrid quiz item lists.
- [ ] Respect `question_count`.
- [ ] Respect `draw_count`.
- [x] Store selected question order in `question_order_json`.
- [ ] Use a deterministic random seed derived from the attempt when drawing/shuffling.
- [ ] Apply `shuffle_questions` at attempt start.
- [ ] Apply `shuffle_choices` at attempt start.
- [ ] Do not reshuffle after refresh.
- [ ] Ensure selection only uses published question versions.

### 7.4 Answer Validation

- [x] Validate multiple choice answers.
- [x] Validate true/false answers.
- [x] Validate fill blank answers.
- [x] Validate matching answers.
- [x] Validate ordering answers.
- [x] Validate numeric answers.
- [x] Validate listening answers.
- [x] Validate essay/manual answers.
- [x] Reject unknown question ids.
- [x] Reject answers for questions not in the attempt snapshot.
- [x] Reject answers whose payload shape does not match the question type schema.
- [x] Persist valid draft answers server-side before final submit.
- [ ] Allow unanswered optional items.
- [ ] Require required items before submit, unless quiz settings allow partial submission.

### 7.5 Scoring

Target service: `Modules\LMS\Services\Assessment\QuizScoringService`

- [x] Auto-grade multiple choice.
- [x] Auto-grade true/false.
- [x] Auto-grade numeric with tolerance when schema provides tolerance.
- [x] Auto-grade ordering when exact order is required.
- [x] Auto-grade matching when pairs match.
- [x] Auto-grade fill blank with case/trim rules from schema/settings.
- [x] Leave manual questions pending.
- [x] Support `grading_mode = auto`.
- [x] Support `grading_mode = manual`.
- [x] Support `grading_mode = mixed`.
- [x] Calculate total score.
- [x] Calculate max score from selected items.
- [x] Calculate pass/fail when `pass_score` exists.
- [ ] Define partial-credit rules for multi-select, matching, ordering, and fill blank before coding.
- [x] Define decimal rounding behavior once and reuse it in grading, result, and gradebook integration.
- [x] Keep score null for manual-only pending attempts.
- [ ] Store per-answer score and feedback.

### 7.6 Result Visibility

- [x] `after_submit`: learner sees score/result immediately after submit.
- [x] `after_close`: learner sees score/result only after quiz closes.
- [x] `manual_release`: learner sees result only after teacher release.
- [x] `never`: learner sees submitted state without score.
- [x] `review_policy_json.show_correct_answers` controls correct-answer visibility.
- [x] `review_policy_json.show_explanations` controls explanation visibility.
- [x] `review_policy_json.show_teacher_feedback` controls teacher feedback visibility.

## 8. Routes and Controllers

### 8.1 Student Routes

- [x] Add named GET route `lms.student.quizzes.attempt`.
- [x] Add named PATCH route `lms.student.quiz-attempts.answers.update`.
- [x] Add named POST route `lms.student.quiz-attempts.submit`, or explicitly reuse `lms.student.quizzes.submit` if preserving the legacy contract.
- [x] Add named GET route `lms.student.quiz-attempts.result`.
- [x] Use Wayfinder generated route helpers in React.
- [x] Do not hardcode route URLs in frontend pages.

Target controller:

- [x] `StudentQuizAttemptController@show`
- [x] `StudentQuizAttemptAnswerController@update`
- [x] `StudentQuizAttemptSubmissionController@store`
- [x] `StudentQuizResultController@show`

Target requests:

- [x] `ShowStudentQuizAttemptRequest`
- [x] `SaveStudentQuizAttemptAnswersRequest`
- [x] `SubmitStudentQuizAttemptRequest`
- [x] `ShowStudentQuizResultRequest`

### 8.2 Management Routes

- [ ] Review existing quiz routes for missing preview/publish edge states.
- [ ] Add attempt monitoring routes only if needed for teacher/manager visibility.
- [ ] Add manual grading routes only if mixed/manual quiz grading is in MVP.
- [ ] Keep official gradebook routes separate from learner self-submit routes.

## 9. Inertia Props Contracts

### 9.1 Student Attempt Page

Target page: `resources/js/modules/lms/pages/student/quizzes/attempt.tsx`

```ts
type StudentQuizAttemptProps = {
  classroom: { id: string; name: string };
  quiz: {
    id: string;
    title: string;
    description?: string | null;
    quizType: string;
  };
  attempt: {
    id: string;
    attemptNo: number;
    status: string;
    startedAt: string;
    lastSavedAt?: string | null;
    expiresAt?: string | null;
    submittedAt?: string | null;
    remainingSeconds?: number | null;
    saveSequence: number;
  };
  serverNow: string;
  settings: {
    timeLimitMinutes?: number | null;
    attemptLimit?: number | null;
    showResultPolicy: string;
  };
  sections: Array<{
    id?: string | null;
    title?: string | null;
    questions: StudentQuizQuestion[];
  }>;
  answers: Record<string, unknown>;
  can: {
    submitAttempt: boolean;
    saveProgress: boolean;
  };
};
```

- [ ] Prop keys use camelCase in frontend.
- [ ] Dates are ISO strings and formatted client-side with the shared date helper.
- [x] Props contain selected snapshot data, not live mutable quiz authoring data.
- [x] Correct answers are not included in attempt props.
- [ ] Timer initial render is hydration-safe; countdown starts after mount from `serverNow` and `expiresAt`.
- [x] Draft save requests send `saveSequence` or an equivalent version marker.

### 9.2 Student Result Page

Target page: `resources/js/modules/lms/pages/student/quizzes/result.tsx`

- [x] Shows submitted state.
- [x] Shows score only when policy allows.
- [x] Shows pass/fail only when policy allows.
- [x] Shows per-question review only when policy allows.
- [x] Shows correct answers only when policy allows.
- [x] Shows explanation only when policy allows.
- [x] Shows teacher/manual feedback when released.
- [ ] Links back to lesson/class/assignment context.

### 9.3 Management Pages

- [x] Quiz preview props mirror learner rendering without saving attempts.
- [ ] Quiz builder props include sections, items, question snapshots, and settings summary.
- [ ] Manual grading props include attempts, learner, answers, rubric-like scoring fields if needed.
- [ ] Attempt monitoring props are scoped by company and classroom access.

## 10. Frontend Implementation Plan

### 10.1 Shared Quiz Components

Create `resources/js/modules/lms/components/quiz/` only if at least three screens reuse the components.

- [ ] `quiz-question-card.tsx`
- [ ] `quiz-answer-input.tsx`
- [ ] `quiz-navigation.tsx`
- [ ] `quiz-timer.tsx`
- [ ] `quiz-progress.tsx`
- [ ] `quiz-submit-dialog.tsx`
- [ ] `quiz-result-summary.tsx`
- [ ] `quiz-review-item.tsx`
- [ ] `index.ts`

Component rules:

- [ ] Reuse shadcn `Button`, `Card`, `Badge`, `Progress`, `RadioGroup`, `Checkbox`, `Textarea`, `Input`, `Dialog`, `Alert`, `Tabs`, and `Tooltip`.
- [ ] Use lucide icons for actions/statuses.
- [ ] Keep question cards stable height where possible.
- [ ] Avoid nested decorative cards.
- [ ] Keep all strings translated.
- [ ] Keep answer controls keyboard accessible.
- [ ] Maintain visible focus states.
- [ ] Use ARIA labels for timer, question navigation, unanswered status, and submit confirmation.
- [ ] Move focus to the first validation error after failed submit.

### 10.2 Question Type UI

- [ ] Multiple choice single answer.
- [ ] Multiple choice multiple answers.
- [ ] True/false.
- [ ] Fill blank.
- [ ] Matching.
- [ ] Ordering.
- [ ] Numeric.
- [ ] Listening with media stimulus.
- [ ] Essay/manual answer.
- [ ] Unsupported question type fallback.

### 10.3 Learner Attempt UX

- [ ] Start quiz from lesson callout CTA.
- [ ] Start quiz from quiz assignment CTA when source is quiz.
- [ ] Show quiz title, class context, attempt number, and time limit.
- [ ] Show question progress.
- [ ] Show unanswered count.
- [ ] Show save/progress state, including saved, saving, offline/error, and retry states.
- [ ] Keep answers after refresh.
- [ ] Confirm submit when unanswered required questions remain.
- [ ] Disable submit while processing.
- [ ] Show clear error state when attempt expires.
- [ ] Redirect to result after successful submit.
- [ ] Mobile layout keeps question and primary action visible.
- [ ] Desktop layout uses side navigation for questions.
- [ ] Dark mode is readable.
- [ ] Reduced motion is respected.

### 10.4 Result UX

- [ ] Score summary.
- [ ] Pass/fail badge.
- [ ] Completion timestamp.
- [ ] Time spent.
- [ ] Attempt number.
- [ ] Per-question review.
- [ ] Hidden-result state.
- [ ] Pending-manual-grading state.
- [ ] Return-to-lesson action.
- [ ] Retake action when attempts remain.
- [ ] Feedback/revision connection when quiz is assignment-backed.

### 10.5 Management UX

- [ ] Quiz list has status/type/search filters.
- [ ] Quiz show clearly separates settings, sections, items, and versions.
- [ ] Builder supports add/edit/reorder sections.
- [ ] Builder supports add/edit/reorder question items.
- [ ] Builder supports fixed question and question pool items.
- [ ] Preview uses the same rendering components as learner runtime.
- [ ] Publish button validates missing items/settings.
- [ ] Version history shows immutable snapshot metadata.
- [ ] Lesson form shows selected quiz and version label.
- [ ] Assignment form shows quiz source and version label.
- [ ] Manual grading screen supports pending manual/mixed attempts if in MVP.

## 11. Backend Integration Plan

### 11.1 Lesson Runtime

- [ ] Student lesson content includes quiz title, quiz type, and available action, not only `quizId`.
- [ ] Lesson quiz CTA points to `lms.student.quizzes.attempt`.
- [ ] Completing a quiz-backed lesson can optionally mark lesson complete after submit.
- [ ] Lesson progress updates after successful quiz completion when configured.
- [ ] Lesson is not marked complete just because the quiz page was opened.

### 11.2 Assignment Runtime

- [ ] Quiz-backed assignment opens learner quiz attempt.
- [ ] Reuse existing `ClassroomAssignment` `source_type = quiz` and `quiz_version_id` contract.
- [ ] Quiz-backed assignment submit creates or updates assignment submission only after final quiz submit.
- [ ] Store quiz attempt linkage on submission/grade metadata, or add a nullable FK only after confirming the gradebook schema impact.
- [ ] Quiz score can create/update pending or graded assignment grade.
- [ ] Assignment attempt history links to quiz attempt result.
- [ ] Resubmission respects assignment lifecycle and quiz attempt limit.

### 11.3 Feedback and Gradebook

- [ ] Auto-graded quiz assignment can produce grade immediately.
- [ ] Mixed/manual quiz assignment can produce pending grade.
- [ ] Teacher can review manual answers.
- [ ] Teacher can release quiz feedback to learner.
- [ ] Learner feedback list includes quiz assignment feedback.
- [ ] Feedback read state works for quiz feedback.

### 11.4 Progress and Engagement

- [ ] Quiz attempted event is recorded.
- [ ] Quiz submitted event is recorded.
- [ ] Quiz passed/failed event is recorded when score exists.
- [ ] Engagement summaries include quiz activity.
- [ ] Progress activity timeline includes quiz completion.
- [ ] Teacher dashboard can include quiz attempt/pending manual grading counts.

## 12. Security and Authorization Checklist

- [x] Learner can only start quiz for active student membership.
- [x] Learner cannot start quiz as teacher/observer/assistant/supervisor/class monitor.
- [x] Learner cannot access another learner's attempt.
- [x] Learner cannot submit another learner's attempt.
- [x] Learner cannot submit an attempt after it is final.
- [x] Learner cannot submit answers for questions outside the attempt snapshot.
- [x] Learner cannot see correct answers unless policy allows it.
- [x] Learner cannot bypass attempt limit with parallel requests.
- [x] Learner cannot access quiz from another company/classroom.
- [ ] Management users cannot view attempts outside authorized company/classroom scope.
- [x] Manual grading actions require grade/manage permissions.
- [x] Attempt creation, draft save, and final submit are protected from stale writes and duplicate submits.
- [x] Draft-save route is rate-limited enough to prevent noisy retries without breaking normal autosave.
- [x] All write routes use Form Requests.
- [x] All controller methods stay thin and delegate to services.

## 13. i18n and Date/Time Checklist

- [x] Add translations for `vi`, `en`, and `ja`.
- [x] Add student quiz attempt translations.
- [x] Add student quiz result translations.
- [x] Add management quiz attempt/grading translations if created.
- [ ] Use shared date formatting helper for `startedAt`, `expiresAt`, `submittedAt`, and `gradedAt`.
- [ ] Timer uses numeric display that works across locales.
- [ ] Long Vietnamese and Japanese labels fit in buttons and side navigation.
- [ ] No raw ISO date appears in UI.
- [ ] No SSR/client hydration mismatch from date formatting.
- [ ] No SSR/client hydration mismatch from timer initialization.
- [ ] Browser timezone is handled consistently with the learner locale and stored UTC timestamps.

## 14. Seed Data Checklist

Extend `LmsJapaneseClassSeeder`.

- [ ] Seed at least one lesson-bound quiz that is runnable by `admin@example.com`.
- [ ] Ensure the seeded lesson used in browser smoke has a published quiz version, not only a `quizId`.
- [ ] Seed at least one quiz-backed assignment.
- [ ] Seed a published quiz version with fixed questions.
- [ ] Seed a quiz with question pool selection.
- [ ] Seed `admin@example.com` as a student in multiple classes, with at least two peer learners for ownership tests.
- [ ] Seed one in-progress attempt.
- [ ] Seed one submitted auto-graded attempt.
- [ ] Seed one pending manual/mixed attempt.
- [ ] Seed one passed result.
- [ ] Seed one failed result.
- [ ] Seed one result hidden by policy.
- [ ] Seed attempts across at least two classrooms.
- [ ] Do not confuse existing lesson attempts with quiz attempts; quiz runtime needs dedicated attempt rows.
- [ ] Keep seed idempotent.
- [ ] Update seed dataset tests for row counts and states.

## 15. Test Plan

### 15.1 Migration and Model Tests

- [x] Quiz attempt migrations run.
- [x] Quiz attempt answer migrations run.
- [x] Attempt unique constraints work.
- [x] Attempt relationships resolve.
- [x] Factory states create valid rows.

### 15.2 Management Feature Tests

- [x] Authorized user can create quiz.
- [x] Authorized user can update quiz settings.
- [x] Authorized user can add sections.
- [x] Authorized user can add fixed question items.
- [x] Authorized user can add question pool items.
- [x] Authorized user can reorder sections/items.
- [x] Publish fails without questions.
- [x] Publish creates immutable version snapshot.
- [x] Editing quiz after publish does not mutate existing version.
- [x] Preview renders selected question types.
- [x] Unauthorized user cannot manage quiz.
- [x] Cross-company user cannot manage quiz.

### 15.3 Learner Runtime Feature Tests

- [x] Student can open lesson quiz attempt.
- [x] Student can resume existing in-progress attempt.
- [x] Student draft answers persist after refresh.
- [x] Student can submit auto-graded quiz.
- [x] Student double-submit is idempotent.
- [x] Student receives score when policy is `after_submit`.
- [x] Student result hides score when policy is `never`.
- [x] Student result waits when policy is `after_close` or `manual_release`.
- [x] Student cannot exceed attempt limit.
- [x] Parallel attempt starts cannot bypass attempt limit.
- [x] Student cannot submit expired attempt as normal submitted state.
- [x] Student cannot access another learner's attempt.
- [x] Non-student active classroom member cannot access learner quiz runtime.
- [x] Answer validation rejects unknown question ids.
- [x] Question order remains stable after refresh.
- [x] Attempt uses immutable quiz version snapshot.

### 15.4 Assignment and Gradebook Tests

- [x] Quiz-backed assignment starts quiz attempt.
- [x] Quiz submit creates assignment submission.
- [x] Auto-graded quiz creates graded assignment grade.
- [x] Manual/mixed quiz creates pending grade.
- [x] Teacher can review manual answers.
- [x] Learner can see released feedback.
- [x] Learner cannot see unreleased manual feedback.

### 15.5 Inertia Contract Tests

- [x] Attempt page exposes expected props.
- [x] Result page exposes expected props.
- [x] Lesson page exposes quiz CTA props.
- [x] Assignment page exposes quiz CTA props.
- [x] Management quiz preview props match shared components.
- [x] Attempt page props never expose correct answers or explanations before policy allows.

### 15.6 Browser Smoke Tests

- [ ] Open lesson with quiz CTA.
- [ ] Start quiz from lesson.
- [ ] Answer each supported question type in browser.
- [ ] Refresh during attempt and confirm answers remain.
- [ ] Submit attempt.
- [ ] Open result page.
- [ ] Retake when attempts remain.
- [ ] Confirm attempt limit disabled state.
- [ ] Open quiz-backed assignment.
- [ ] Confirm mobile layout at 375px and 430px.
- [ ] Confirm tablet layout at 768px.
- [ ] Confirm desktop layout at 1024px and 1440px.
- [ ] Confirm dark mode.
- [ ] Confirm no console errors.
- [ ] Confirm no hydration mismatch.
- [ ] Confirm no duplicate `createRoot()` warning.

## 16. Implementation Order

### Phase 1 - Audit Existing Quiz Management

- [x] Review existing migrations, models, factories, policies, requests, services, pages, and tests.
- [x] Confirm what is complete and what is only scaffolded.
- [x] Confirm the exact published quiz snapshot shape and document any mapper assumptions.
- [x] Decide whether to update the API contract to split draft save and final submit routes.
- [x] Confirm the question type support sequence against seeded/demo data.
- [x] Update this checklist if implementation reality differs.
- [x] Run existing quiz/question-bank tests.
- [x] Commit audit-only documentation updates if needed.

Audit notes for completed review:

- Existing assessment data model covers question subjects/levels/topics, question bank questions and versions, quizzes, quiz settings, quiz sections, quiz question items, quiz versions, and lesson quiz bindings in `2026_05_20_100638_create_lms_assessment_tables.php`.
- Existing learner runtime data model covers enrollments, lesson attempts, progress, bookmarks, and notes in `2026_05_20_100642_create_lms_learner_runtime_tables.php`; no quiz attempt or quiz attempt answer table exists yet.
- Existing management backend includes quiz/question-bank controllers, Form Requests, policies, mutation/page/publish services, models, factories, translations, and Inertia pages.
- Existing student backend includes class/course/lesson runtime, assignment, feedback, notes, bookmarks, progress, and membership checks requiring active `student` position; no student quiz attempt controller/request/service exists yet.
- Existing student lesson runtime returns `content.quizId` from `LessonQuizBinding` and the React lesson page renders the quiz handoff placeholder.
- Existing tests cover quiz/question-bank management, immutable quiz publishing, lesson quiz binding, assignment gradebook, learner lesson runtime, seed dataset, route scaffold, factories, policies, and Inertia contracts; learner quiz runtime tests are not implemented yet.

Complete versus scaffolded status:

- Complete enough to extend: quiz/question-bank CRUD, quiz settings persistence, section/item ordering, fixed and pool quiz item authoring, quiz preview route/page, quiz publishing, immutable quiz/question version records, lesson quiz binding to a published quiz version, quiz assignment source selection, company-scoped policies/Form Requests, factories, demo seed coverage, and management translations.
- Scaffolded or partial: quiz preview uses management detail props rather than a learner-equivalent runtime mapper; quiz builder props expose item metadata but not full learner answer rendering contracts; assignment quiz source can be authored but does not launch a learner quiz attempt.
- Missing learner runtime: dedicated quiz attempt/answer tables, attempt models/factories/policies, student quiz attempt routes/controllers/Form Requests, attempt service, draft save, final submit, scoring, result visibility, attempt limits, timer expiration, learner Inertia pages, and result/review pages.
- Integration gaps: lesson runtime still shows the quiz handoff placeholder; quiz completion is not connected to lesson progress, assignment submissions/grades, feedback, engagement events, reporting, or teacher monitoring/manual grading.

Published snapshot shape and mapper assumptions:

- `QuizPublishService` writes `lms_quiz_versions.snapshot_json` with top-level keys `quiz`, `settings`, `sections`, and `items`.
- `quiz` includes `id`, `title`, `description`, `quiz_type`, and `visibility`; published snapshot does not currently include quiz `status` or `published_at`.
- `settings` is the current `QuizSetting::toArray()` output, so mapper code must normalize database snake_case keys such as `time_limit_minutes`, `attempt_limit`, `shuffle_questions`, `show_result_policy`, and `review_policy_json`.
- `sections` is ordered by `display_order` and includes `id`, `title`, and `display_order`.
- `items` is ordered by `display_order` and includes `id`, `section_id`, `item_type`, `question_id`, `question_version_id`, `question_snapshot`, `pool_filter_json`, `draw_count`, `display_order`, `points`, and `is_required`.
- `question_snapshot` is copied from `QuestionVersion::snapshot_json`; it includes `id`, `question_type`, `prompt_md`, `stimulus_json`, `choices_json`, `correct_answer_json`, `answer_schema_json`, `explanation_md`, `points`, `difficulty`, `grading_method`, and `metadata_json`.
- Runtime mapper must treat fixed items with non-null `question_snapshot` as immutable selected questions, resolve pool items before attempt persistence, and never expose `correct_answer_json` or `explanation_md` to the attempt page before result visibility allows it.
- Snapshot keys are currently snake_case; Inertia attempt/result props should map to camelCase at the service boundary rather than changing the persisted snapshot contract.

API route decision:

- Use split learner quiz routes: `GET /lms/student/classes/{classroom}/quizzes/{quiz}/attempt` starts or resumes an attempt, `PATCH /lms/student/quiz-attempts/{attempt}/answers` saves draft answers, `POST /lms/student/quiz-attempts/{attempt}/submit` finalizes idempotently, and `GET /lms/student/quiz-attempts/{attempt}/result` shows result/review.
- Do not preserve the legacy `POST /lms/student/classes/{classroom}/quizzes/{quiz}/attempt` route as final submit; keeping writes attempt-owned makes autosave, stale-write protection, authorization, and duplicate-submit retries simpler and safer.
- Updated `docs/LMS/Requirements/07_API-Inertia-Contract.md` to reflect the split route contract before implementation.

Question type sequence confirmed against seed data:

- Seeded/demo question bank includes every `QuestionType` enum value: `single_choice`, `multiple_choice`, `true_false`, `short_answer`, `essay`, `fill_blank`, `matching`, `ordering`, `numeric`, `listening`, `audio_response`, and `file_upload`.
- Phase A runtime must support `single_choice`, `multiple_choice`, `true_false`, `short_answer`, `fill_blank`, and `numeric` because these are seeded and can be auto-graded from existing answer keys.
- Phase B runtime must support `matching`, `ordering`, and `listening`; seeded listening currently behaves like a choice question with audio stimulus and an answer key.
- Phase C runtime must support manual-answer capture for `essay`, `audio_response`, and `file_upload`; scoring remains pending/manual unless a later rubric/grading task adds automation.
- Unsupported fallback remains required for future/unknown types, but it is not enough for the currently seeded enum set because all seeded types must be visible and answerable or explicitly manual.

Checklist reality updates completed:

- Removed the legacy submit route from the learner target route table after choosing split attempt-owned write routes.
- Updated the question type support priority table to include seeded `single_choice`, `short_answer`, `audio_response`, and `file_upload` types.
- Left learner runtime completion unchecked because no learner quiz attempt persistence, routes, pages, or scoring implementation exists yet.

Existing quiz/question-bank verification:

- `php artisan test --compact tests/Feature/LMS/AssessmentManagementTest.php`
- `php artisan test --compact tests/Feature/LMS/ValidationContractTest.php --filter="question|quiz"`
- `php artisan test --compact tests/Feature/LMS/ContentPolicyTest.php --filter="assessment|quiz|question"`
- `php artisan test --compact tests/Feature/LMS/LmsFactoryBaselineTest.php --filter="assessment"`
- `composer lint:check`
- `composer analyse:php`

Audit documentation commits:

- `0a9e266 chore: audit quiz runtime baseline`
- `c122263 chore: document quiz runtime scaffold status`
- `b816962 chore: document quiz snapshot contract`
- `f38cb25 chore: choose split quiz attempt routes`
- `b7cc5e5 chore: document seeded quiz question support`
- `102b6cf chore: align quiz checklist with audit reality`
- `8622c03 test: record quiz management verification`

### Phase 2 - Data Model

- [x] Create quiz attempt migration.
- [x] Create quiz attempt answer migration.
- [x] Create models and factories.
- [x] Add enum classes if needed.
- [x] Add model relationship tests.
- [x] Run migration/model tests.
- [x] Review impact and commit.

Phase 2 migration/model verification:

- `php artisan test --compact tests/Feature/LMS/QuizAttemptDataModelTest.php`
- `php artisan test --compact tests/Feature/LMS/LmsFactoryBaselineTest.php --filter="assessment"`
- `composer lint:check`
- `composer analyse:php`

Phase 2 impact review:

- Adds dedicated learner quiz attempt and answer persistence without changing existing lesson attempt, assignment submission, or gradebook behavior.
- Attempts keep quiz snapshots auditable and do not cascade-delete when quizzes, lessons, or assignments are removed.
- New models, factories, enum casts, lifecycle states, and relationship tests are isolated to quiz attempt data modeling.
- Phase 2 commits: `0a23878`, `10ca905`, `1bfd8c7`, `c6036c3`, `9b27437`, `2148a40`.

### Phase 3 - Attempt Service and Scoring

- [x] Implement attempt start/resume.
- [x] Implement snapshot selection.
- [x] Implement draft answer save.
- [x] Implement answer validation.
- [x] Implement auto scoring.
- [x] Implement result visibility.
- [x] Implement idempotent final submit.
- [x] Implement concurrency tests for attempt limits.
- [x] Add feature/unit tests.
- [x] Review impact and commit.

### Phase 4 - Learner Routes and Pages

- [x] Add student quiz routes.
- [x] Add draft save and final submit routes.
- [x] Add controllers and Form Requests.
- [x] Add attempt page.
- [x] Add result page.
- [x] Wire Wayfinder route generation.
- [x] Add translations.
- [x] Run Inertia and frontend checks.
- [x] Review impact and commit.

### Phase 5 - Lesson Integration

- [x] Replace lesson quiz placeholder with real CTA.
- [x] Include quiz summary props in lesson content.
- [x] Add completion/progress behavior after quiz submit.
- [x] Add browser smoke for lesson quiz.
- [x] Review impact and commit.

### Phase 6 - Assignment and Gradebook Integration

- [x] Add quiz-backed assignment learner flow.
- [x] Convert quiz attempt result into assignment submission/grade where applicable.
- [x] Add manual/mixed grading flow if in MVP.
- [x] Add teacher review UI if in MVP.
- [x] Add feedback integration.
- [x] Review impact and commit.

### Phase 7 - Management UI Polish

- [x] Fill missing quiz builder states.
- [x] Fill missing preview states.
- [x] Fill missing publish/version states.
- [x] Add attempt monitoring/manual grading screens if in MVP.
- [x] Review impact and commit.

### Phase 8 - Seed and QA

- [x] Extend demo seed data.
- [x] Update seed dataset tests.
- [x] Run affected Pest tests.
- [x] Run frontend lint/type/build.
- [x] Browser smoke learner quiz flow.
- [x] Browser smoke management quiz flow.
- [x] Review impact and commit.

## 17. Verification Commands

Run targeted checks after each phase:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/LMS/AssessmentManagementTest.php
php artisan test --compact tests/Feature/LMS/LearnerRuntimeTest.php
php artisan test --compact tests/Feature/LMS/AssignmentGradebookTest.php
php artisan test --compact tests/Feature/LMS/InertiaContractTest.php
php artisan test --compact tests/Feature/LMS/LmsSeedDatasetTest.php
pnpm lint:check
pnpm types:check
pnpm build
```

Run broader checks before handoff:

```bash
php artisan test --compact tests/Feature/LMS
pnpm test:frontend
```

If routes change:

```bash
pnpm wayfinder:generate
```

## 18. Definition of Done

The quiz implementation is done only when:

- [x] Management can create, configure, preview, publish, and version quizzes.
- [x] Lessons can bind published quiz versions.
- [x] Assignments can use quiz sources.
- [x] Learners can start/resume quiz attempts from lesson runtime.
- [x] Learner draft answers survive refresh.
- [x] Learners can submit quiz answers.
- [x] Duplicate final submits do not create duplicate grades/submissions.
- [x] Learners can view result/review according to quiz policy.
- [x] Attempt limits and time limits are enforced server-side.
- [x] Auto-graded questions produce scores.
- [x] Manual/mixed questions produce pending grading states.
- [x] Quiz results connect to assignment gradebook where applicable.
- [ ] Quiz activity connects to progress/engagement where applicable.
- [ ] Seed data covers realistic runnable quiz states for `admin@example.com`.
- [ ] Student UI supports mobile/tablet/desktop.
- [ ] UI supports light/dark mode.
- [x] UI supports `vi`, `en`, and `ja`.
- [ ] No raw ISO dates appear in UI.
- [x] No learner can access another learner's quiz attempt.
- [x] Non-student active classroom members are denied learner runtime.
- [x] Relevant Pest tests pass.
- [x] Frontend lint/type/build passes.
- [ ] Browser smoke tests pass without console errors.
