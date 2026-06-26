# Student LMS Codebase Audit Report

Report date: 2026-05-26

Scope: audit of the current LMS codebase based on static code reading and Laravel Boost schema/application info. This report does not include browser runtime verification, and no migrations, seeders, builds, or side-effecting tests were run.

## 1. Tech Stack

### Backend

- PHP 8.4.
- Laravel 13.9.0.
- Database: PostgreSQL.
- Inertia Laravel v3.1.0.
- Laravel Fortify v1.37.0 for authentication.
- Laravel Wayfinder v0.1.20 for typed route/action generation.
- Spatie Laravel Permission for roles/permissions.
- Pest v4.7.0 / PHPUnit v12 for tests.

### Frontend

- React 19.
- `@inertiajs/react` v3.
- Tailwind CSS v4.
- shadcn/Radix UI primitives.
- lucide-react icons.
- Sonner toast.
- Wayfinder generated imports from `@/routes` and `@/actions`.

### Architecture

- Laravel modular structure:
  - `modules/core`: auth, settings, dashboard, notifications, company/user context.
  - `modules/lms`: LMS domain, student/teacher/admin routes, models, services, pages.
- Inertia SPA pages:
  - Student pages live in `resources/js/modules/lms/pages/student`.
- Main Student layout:
  - `resources/js/modules/lms/layouts/student-layout.tsx`.
- Student styling:
  - `resources/css/lms-student.css`.
- i18n:
  - Laravel language files live in `modules/lms/lang/{en,vi,ja}`.
  - Frontend translation hook: `resources/js/shared/hooks/use-translation.ts`.

## 2. Route List

### Student LMS Routes

Defined in `modules/lms/routes/web.php:40-68`.

| Method | Path | Name | Controller | Main screen |
|---|---|---|---|---|
| GET | `/lms/student` | `lms.student.home` | `StudentHomeController` | Home dashboard |
| GET | `/lms/student/classes` | `lms.student.classes.index` | `StudentClassController@index` | Classes list |
| GET | `/lms/student/classes/{classroom}` | `lms.student.classes.show` | `StudentClassController@show` | Class detail |
| GET | `/lms/student/classes/{classroom}/courses/{course}` | `lms.student.classes.courses.show` | `StudentLearningController@course` | Course detail |
| GET | `/lms/student/classes/{classroom}/lessons/{lesson}` | `lms.student.classes.lessons.show` | `StudentLearningController@lesson` | Lesson runtime |
| POST | `/lms/student/classes/{classroom}/lessons/{lesson}/complete` | `lms.student.learning.complete` | `StudentLearningController@complete` | Mark lesson complete |
| GET | `/lms/student/classes/{classroom}/quizzes/{quiz}/attempt` | `lms.student.quizzes.attempt` | `StudentQuizAttemptController@show` | Lesson quiz attempt |
| PATCH | `/lms/student/quiz-attempts/{attempt}/answers` | `lms.student.quiz-attempts.answers.update` | `StudentQuizAttemptAnswerController@update` | Quiz autosave |
| POST | `/lms/student/quiz-attempts/{attempt}/submit` | `lms.student.quiz-attempts.submit` | `StudentQuizAttemptSubmissionController@store` | Submit quiz |
| GET | `/lms/student/quiz-attempts/{attempt}/result` | `lms.student.quiz-attempts.result` | `StudentQuizResultController@show` | Quiz result |
| POST | `/lms/student/classes/{classroom}/lessons/{lesson}/notes` | `lms.student.notes.store` | `StudentNoteController@store` | Create lesson note |
| PATCH | `/lms/student/notes/{note}` | `lms.student.notes.update` | `StudentNoteController@update` | Update note |
| DELETE | `/lms/student/notes/{note}` | `lms.student.notes.destroy` | `StudentNoteController@destroy` | Delete note |
| POST | `/lms/student/classes/{classroom}/lessons/{lesson}/bookmarks` | `lms.student.bookmarks.store` | `StudentBookmarkController@store` | Create bookmark |
| DELETE | `/lms/student/bookmarks/{bookmark}` | `lms.student.bookmarks.destroy` | `StudentBookmarkController@destroy` | Delete bookmark |
| GET | `/lms/student/assignments` | `lms.student.assignments.index` | `StudentAssignmentController@index` | Tasks list |
| GET | `/lms/student/assignments/{assignment}` | `lms.student.assignments.show` | `StudentAssignmentController@show` | Assignment detail |
| GET | `/lms/student/assignments/{assignment}/quiz/attempt` | `lms.student.assignments.quiz.attempt` | `StudentAssignmentQuizAttemptController@show` | Assignment quiz attempt |
| POST | `/lms/student/assignments/{assignment}/draft` | `lms.student.assignments.draft` | `StudentAssignmentController@draft` | Save draft |
| POST | `/lms/student/assignments/{assignment}/submit` | `lms.student.assignments.submit` | `StudentAssignmentController@submit` | Submit assignment |
| POST | `/lms/student/assignments/{assignment}/resubmit` | `lms.student.assignments.resubmit` | `StudentAssignmentController@resubmit` | Resubmit assignment |
| GET | `/lms/student/feedback` | `lms.student.feedback.index` | `StudentFeedbackController@index` | Feedback list |
| GET | `/lms/student/feedback/{grade}` | `lms.student.feedback.show` | `StudentFeedbackController@show` | Feedback / grade detail |
| POST | `/lms/student/feedback/read-all` | `lms.student.feedback.read-all` | `StudentFeedbackController@readAll` | Mark all feedback read |
| POST | `/lms/student/feedback/{grade}/read` | `lms.student.feedback.read` | `StudentFeedbackController@read` | Mark one feedback read |
| GET | `/lms/student/progress` | `lms.student.progress.index` | `StudentProgressController` | Progress dashboard |
| GET | `/lms/student/notifications` | `lms.student.notifications.index` | `StudentNotificationController` | Notification center |

### Core Routes Used By Student UX

- `/settings/profile`, `/settings/security`, `/settings/appearance`: core settings pages.
- Core notification routes are used by the notification center page wrapper.

### Routes Missing For Student LMS Product

- Student calendar / schedule route: not found in the codebase.
- Standalone lesson list route: not found; the lesson list currently lives inside the Course Detail outline.
- Program detail route: no separate model/page was found; the current implementation only has Course Detail.
- Student-specific profile/settings route: not found; the app uses core settings routes.
- Dedicated submission detail route: not found; submission history currently lives inside Assignment Detail.
- Dedicated material/resource detail/download center: not found.

## 3. Component Map

### Layout / Shell

| Area | File | Role |
|---|---|---|
| Student shell | `resources/js/modules/lms/layouts/student-layout.tsx` | Header, top nav, mobile bottom nav, notification icon, profile menu, breadcrumbs/back behavior |
| Student CSS | `resources/css/lms-student.css` | Student LMS color tokens, cards, hero, nav, progress styles |
| Shared student components | `resources/js/modules/lms/components/student/*` | Cards, hero, page header, progress ring/bar, side panel, timeline |
| Common LMS states | `resources/js/modules/lms/components/common/*` | Empty, processing, success, error, deadline states |

### Student Pages

| Screen | Main file | Controller | Service |
|---|---|---|---|
| Home dashboard | `resources/js/modules/lms/pages/student/home.tsx` | `modules/lms/Http/Controllers/StudentHomeController.php` | `StudentLearningService::dashboard()` |
| Classes list | `resources/js/modules/lms/pages/student/classes/index.tsx` | `StudentClassController@index` | `StudentLearningService::classes()` |
| Class detail | `resources/js/modules/lms/pages/student/classes/show.tsx` | `StudentClassController@show` | `StudentLearningService::classroom()` |
| Course detail | `resources/js/modules/lms/pages/student/learning/course.tsx` | `StudentLearningController@course` | `StudentLearningService::course()` |
| Lesson runtime | `resources/js/modules/lms/pages/student/learning/lesson.tsx` | `StudentLearningController@lesson` | `StudentLearningService::lesson()` |
| Quiz attempt | `resources/js/modules/lms/pages/student/quizzes/attempt.tsx` | Student quiz controllers | `StudentQuizAttemptService` |
| Quiz result | `resources/js/modules/lms/pages/student/quizzes/result.tsx` | `StudentQuizResultController` | quiz result service/controller flow |
| Assignments list | `resources/js/modules/lms/pages/student/assignments/index.tsx` | `StudentAssignmentController@index` | `StudentAssignmentService::assignments()` |
| Assignment detail | `resources/js/modules/lms/pages/student/assignments/show.tsx` | `StudentAssignmentController@show` | `StudentAssignmentService::assignment()` |
| Feedback list | `resources/js/modules/lms/pages/student/feedback/index.tsx` | `StudentFeedbackController@index` | `StudentAssignmentService::feedback()` |
| Feedback detail | `resources/js/modules/lms/pages/student/feedback/show.tsx` | `StudentFeedbackController@show` | `StudentAssignmentService::feedbackDetail()` |
| Progress dashboard | `resources/js/modules/lms/pages/student/progress/index.tsx` | `StudentProgressController` | `StudentAssignmentService::progress()` |
| Notifications | `resources/js/modules/lms/pages/student/notifications/index.tsx` | `StudentNotificationController` | `NotificationCenterService` |

### Notable Component Size Risks

- `resources/js/modules/lms/pages/student/quizzes/attempt.tsx`: very large quiz runtime component.
- `resources/js/modules/lms/pages/student/progress/index.tsx`: large progress page with next-action logic.
- `resources/js/modules/lms/pages/student/home.tsx`: large dashboard page with several embedded subcomponents.
- `resources/js/modules/lms/pages/student/classes/show.tsx`: large class detail page with hero, overview, assignments, members, curriculum.

## 4. Data Model / Types

### Backend Models

| Domain | Model/table | Important fields | Relations / role |
|---|---|---|---|
| User | `modules/core/Models/User.php`, `users` | `company_id`, `name`, `email`, `status`, locale/timezone, avatar, 2FA fields | Auth identity, roles/permissions |
| Student | No dedicated model | Represented by `User` + `lms_classroom_members.position_code = student` | Student context is membership-based |
| Classroom | `modules/lms/Models/Classroom.php`, `lms_classrooms` | `name`, `code`, `description`, `status`, `starts_at`, `ends_at` | Class shell, members, curriculum, assignments |
| Classroom member | `ClassroomMember.php`, `lms_classroom_members` | `classroom_id`, `user_id`, `student_code`, `position_code`, `status`, `joined_at`, `left_at` | Access control and roster |
| Course | `Course.php`, `lms_courses` | `title`, `slug`, `subtitle`, `description`, `language`, `difficulty`, duration, `status` | Program/course content |
| Course module | `CourseModule.php`, `lms_course_modules` | `course_id`, `title`, `display_order`, `status` | Course grouping |
| Lesson | `Lesson.php`, `lms_lessons` | `course_id`, `module_id`, `title`, `lesson_type`, `display_order`, duration, `status` | Runtime unit |
| Lesson content | `lms_lesson_texts`, `lms_lesson_embeds`, flashcard/slideshow/quiz bindings | text body, embed URL, cards JSON, quiz snapshot | Content sources for lesson runtime |
| Classroom course | `ClassroomCourse.php`, `lms_classroom_courses` | `classroom_id`, `course_id`, revision, snapshot, display order, starts/ends, `status` | Assigns course to class |
| Enrollment | `Enrollment.php`, `lms_enrollments` | user/course/classroom/source/status/enrolled/completed | Auto-created when opening course |
| Lesson attempt | `LessonAttempt.php`, `lms_lesson_attempts` | user/course/lesson/classroom, `status`, started/completed, time spent | Completion source |
| Progress | `Progress.php`, `lms_progress` | user/course/classroom, percent, completed/total lessons, last activity, `status` | Stored course progress |
| Assignment | `ClassroomAssignment.php`, `lms_classroom_assignments` | title, description, source type/id/snapshot, due date, score, `status` | Task or quiz assignment |
| Submission | `Submission.php`, `lms_submissions` | assignment, learner, quiz attempt, attempt no, current flag, `status`, body, timestamps | Student answer |
| Submission files | `SubmissionFile.php`, `lms_submission_files` | submission/media asset | Backend file submission support |
| Grade | `AssignmentGrade.php`, `lms_assignment_grades` | score, max score, passed, `status`, feedback, graded/returned/read timestamps | Feedback/grade source |
| Review/rubric | `SubmissionReview.php`, `Rubric.php`, `RubricCriterion.php` | rubric criteria, criterion scores JSON, review text, total score | Detailed assessment |
| Quiz attempt | `QuizAttempt.php`, `lms_quiz_attempts` | quiz/classroom/course/lesson/assignment, learner, status, score, snapshots | Quiz runtime |
| Notification | Laravel `notifications` | type, data JSON, read_at | Notification center |
| Media/resource | `MediaAsset.php`, `MediaAttachment.php` | upload metadata, attachment context | LMS media library |

### Frontend Types

- `resources/js/shared/types/auth.ts`
  - `User`, `Company`, `NotificationItem`, `NotificationCenter`, `Auth`.
- `resources/js/modules/lms/types/content.ts`
  - course, lesson, content editor types.
- `resources/js/modules/lms/types/classroom.ts`
  - classroom summary/detail, assignment rows, gradebook/rubric review types.
- `resources/js/modules/lms/types/assessment.ts`
  - quiz, question, attempt monitor/runtime structures.
- `resources/js/modules/lms/types/enums.ts`
  - frontend enum mirrors for LMS statuses.

### Type Gaps

- No central frontend `StudentRuntime` DTO set for Home/Class/Course/Lesson/Assignment/Feedback props.
- Student page props are mostly local to each page file.
- No dedicated `Student` TS type beyond core `User`.
- No central `Progress`, `Submission`, `Feedback` runtime type used across student pages.

## 5. Status Enums

Source: `modules/lms/Enums/*` and mirror `resources/js/modules/lms/types/enums.ts`.

| Domain | Status enum values |
|---|---|
| Assignment | `draft`, `published`, `closed`, `archived` |
| Submission | `draft`, `submitted`, `late`, `returned`, `resubmitted`, `cancelled` |
| Assignment grade | `pending`, `graded`, `returned`, `needs_revision` |
| Progress | `not_started`, `in_progress`, `completed` |
| Lesson attempt | `started`, `completed`, `cancelled` |
| Quiz attempt | `in_progress`, `submitted`, `graded`, `expired`, `cancelled` |
| Classroom | active/closed/archived style statuses in LMS enums |
| Classroom member | active/suspended/removed style statuses |
| Classroom position | student, teacher, assistant teacher, supervisor, monitor, observer |
| Lesson type | text, embed, flashcard, slideshow, quiz style types |

### Status Consistency Risks

- `SubmissionStatus::Late` exists, but current submit flow blocks after deadline and `isLate()` returns false in `StudentAssignmentService`.
- `locked` lesson status exists in frontend logic, but backend lesson outline always returns `locked => false`.
- Quiz grade `graded` is created for assignment quiz attempts, but feedback list/detail intentionally excludes quiz grades unless status is `returned` or `needs_revision`.

## 6. Mock/API Source

### Student Runtime Source

Student LMS screens are not mock-driven. They use real DB-backed Inertia props through controllers and services:

- `StudentLearningService` for Home, Classes, Class Detail, Course Detail, Lesson Runtime.
- `StudentAssignmentService` for Tasks, Assignment Detail, Feedback, Progress.
- `StudentQuizAttemptService` for quiz attempt lifecycle.
- `NotificationCenterService` for notifications.

### Mock / Fixture Sources Found

- Factories and seeders:
  - `database/factories/*`
  - `database/seeders/*`
- LMS tests:
  - `tests/Feature/LMS/*`
  - `tests/Unit/LMS/*`
- Shared sample JSON:
  - `resources/js/shared/components/data.json`
- Static public screen flow/demo:
  - `public/student-screen-flow/index.html`

### API Shape

- No dedicated REST API layer was found for Student LMS screens.
- Data is server-rendered through Inertia page props.
- Client mutations use Inertia `router.post`, `useForm`, and Wayfinder generated route helpers.
- Quiz answer save is a PATCH route that can return no content for JSON requests.

## 7. Progress Calculation Logic

### Source Files

- `modules/lms/Services/Student/StudentLearningService.php`
- `modules/lms/Services/Student/StudentAssignmentService.php`
- `modules/lms/Services/Student/StudentQuizAttemptService.php`

### Main Logic

Course progress is based on lesson completion count:

1. Count total lessons for a course.
2. Count distinct completed `LessonAttempt` rows for learner/classroom/course.
3. Calculate percent as `completed / total * 100`.
4. Persist into `lms_progress`.

Evidence:

- `StudentLearningService::refreshProgress()` counts lessons/attempts and writes `Progress`.
- `StudentLearningService::completeLesson()` marks attempt completed and refreshes progress.
- `StudentQuizAttemptService::completeLessonForSubmittedAttempt()` completes lesson after submitted lesson quiz attempt.

### Home Progress

- Home gets active classroom IDs.
- Builds learning rows from active classroom courses.
- Sums `progress.completedLessons` and `progress.totalLessons` across rows.
- Calculates overall completion rate.

### Class Progress

- Uses stored `lms_progress` rows for courses in class.
- Falls back to live `LessonAttempt`/`Lesson` counts for missing progress rows.

### Course Progress

- Opening Course Detail calls:
  - `ensureEnrollment()`
  - `refreshProgress()`
- Course page receives:
  - `outline`
  - `progress`
  - `resume`

### Lesson Completion

- Opening Lesson Detail calls `startAttempt()` and creates `LessonAttempt` with `started`.
- Manual complete posts to `lms.student.learning.complete`.
- Quiz submit can complete lesson automatically if quiz attempt source is lesson.

### Progress Risks

- GET routes have write side effects:
  - Course GET creates enrollment and refreshes progress.
  - Lesson GET creates lesson attempt.
  - Quiz attempt GET creates/resumes quiz attempt.
- Progress source of truth is split:
  - stored `lms_progress`
  - live `lms_lesson_attempts`
  - duplicate summary logic in multiple services
- Activity timeline is not event-backed; progress page activity is derived from course progress rows.
- No weighting for assignment/quiz/time spent in progress percent.

## 8. Task Lifecycle Logic

### Source Files

- `modules/lms/Services/Student/StudentAssignmentService.php`
- `modules/lms/Http/Controllers/StudentAssignmentController.php`
- `modules/lms/Http/Requests/Student/StudentSubmissionRequest.php`
- `resources/js/modules/lms/pages/student/assignments/index.tsx`
- `resources/js/modules/lms/pages/student/assignments/show.tsx`

### Assignment List

- Queries assignments for active student classrooms.
- Includes statuses:
  - `published`
  - `closed`
- Builds current submission and grade maps.
- Produces row fields:
  - workflow
  - action
  - due status
  - submission status
  - feedback id/read state

### Workflow Values

Student UI workflow:

- `to_do`
- `submitted`
- `returned`
- `closed`

Derived from:

- assignment status
- due date/past deadline
- current submission status
- grade status
- feedback availability

### Card Actions

- `start_assignment`
- `continue_draft`
- `view_submission`
- `review_feedback`
- `revise_submission`
- `start_quiz`
- `view_past_work`

Important behavior:

- Assignment card does not always open Assignment Detail.
- If action is `review_feedback` and `feedbackId` exists, list card opens Feedback Detail.

### Detail Actions

Text assignment:

- Save draft: `POST /lms/student/assignments/{assignment}/draft`.
- Submit: `POST /lms/student/assignments/{assignment}/submit`.
- Resubmit: `POST /lms/student/assignments/{assignment}/resubmit`.

Quiz assignment:

- Start quiz: `GET /lms/student/assignments/{assignment}/quiz/attempt`.
- Submit quiz creates/updates `Submission` and `AssignmentGrade`.

### Capability Logic

- `canSave`: non-quiz, published, not past deadline, no submission or draft.
- `canSubmit`: same as `canSave`.
- `canResubmit`: non-quiz, published, not past deadline, current submission is `returned`.
- `canStartQuiz`: quiz, published, not past deadline.

### Task Lifecycle Risks

- `late` status is effectively unreachable:
  - `assertAssignmentOpen()` rejects past due.
  - `isLate()` returns false.
- Text submission can be empty because `body_md` is nullable.
- `file_ids` is supported in request/service, but Assignment Detail UI has no upload control.
- No audio submission flow found.
- Assignment detail form sets `action` state and posts immediately; React state update timing can send stale `action`.
- No explicit open/closed window fields besides `due_at`, `published_at`, and assignment `status`.

## 9. Feedback / Grade Logic

### Source Files

- `modules/lms/Services/Student/StudentAssignmentService.php`
- `modules/lms/Http/Controllers/StudentFeedbackController.php`
- `modules/lms/Http/Requests/Student/FeedbackReadRequest.php`
- `resources/js/modules/lms/pages/student/feedback/index.tsx`
- `resources/js/modules/lms/pages/student/feedback/show.tsx`

### Feedback Query

Feedback list is based on `AssignmentGrade`.

Included:

- Manual/non-quiz grades with status:
  - `graded`
  - `returned`
  - `needs_revision`
- Quiz grades only with status:
  - `returned`
  - `needs_revision`

Excluded:

- Quiz grades with status `graded`.

### Feedback Row Fields

- grade id
- assignment id/title
- classroom name
- course title / lesson title for quiz attempts
- item type: assignment or quiz
- score/max score/percent
- passed
- status
- feedback markdown
- reviewer name
- graded/returned/read timestamps
- action

### Feedback Detail

- Loads `AssignmentGrade`.
- Loads latest `SubmissionReview` with rubric criteria.
- Returns:
  - `grade`
  - `rubric`
  - `revisionRequest`
  - `can.markRead`
  - `can.startRevision`

### Read / Unread Logic

- Read state: `feedback_read_at`.
- Feedback list:
  - unread card is a button that posts mark-read.
  - read card is a direct link to detail.
- Controller `read()` marks read and redirects to feedback detail.
- Detail has a mark-read button.

### Feedback Risks

- Clicking unread feedback marks it read before the student actually views the detail page.
- Auto-graded quiz feedback is not visible unless returned/needs revision.
- `revisionRequest.dueAt` is always null.
- Backend rubric detail maps title/score/maxScore, but does not expose criterion-level comments even though UI supports `comment`.
- No dedicated original submission detail linked from feedback detail, only Assignment Detail link.

## 10. Missing Detail Pages

| Page / flow | Status |
|---|---|
| Program detail | Not found. Course Detail exists, but Program as a separate entity/page does not. |
| Standalone Lesson List | Not found. The lesson list exists inside the Course Detail outline. |
| Submission detail | Not found. Submission history exists inside Assignment Detail. |
| Calendar / schedule | Not found. Only due dates and class start/end appear. |
| Resource/material detail | Not found as a student-facing page. |
| Student-specific profile/settings | Not found. Uses core settings routes. |
| Feedback submission/original answer detail | No separate page was found; feedback links back to the assignment. |
| Activity timeline detail | Not found. The Progress page has a derived activity list. |
| Notification detail | No student LMS-specific notification detail page was found; the core notification center handles open/read behavior. |

## 11. Existing TODOs / Hard-Coded Data

### Explicit TODOs

- No high-signal explicit `TODO` list was found during the targeted audit of Student LMS runtime files.
- This should be re-checked with a full `rg "TODO|FIXME|HACK"` if this report is used as a release checklist.

### Hard-Coded / Placeholder Logic

- Lesson lock is hard-coded open:
  - Backend `lessonOutline()` returns `locked => false`.
  - Lesson detail returns `isLocked => false`.
- Assignment late state placeholder:
  - `StudentAssignmentService::isLate()` returns `false`.
- Revision due date placeholder:
  - `feedbackDetail()` returns `revisionRequest.dueAt => null`.
- Student onboarding/profile prompt:
  - Home uses `preferred_answer_language === null` to show profile prompt.
- Static English breadcrumb fallback constants exist in page files:
  - `Class`, `Course`, `Lesson`, `Assignments`, `Assignment`, `Feedback`, `Student`.
- Feedback action/read behavior:
  - Unread feedback card is a POST button, not a normal detail link.
- Activity source:
  - Activity list is derived from progress/course rows, not from event stream.
- Course opening has hidden writes:
  - `ensureEnrollment()` and `refreshProgress()` happen inside Course Detail load.
- Lesson opening has hidden writes:
  - `startAttempt()` happens inside Lesson Detail load.
- Quiz attempt opening has hidden writes:
  - GET attempt route starts/resumes quiz attempt.

## 12. Important Product / UX Gaps

### P0 Gaps

- Progress source of truth is not cleanly centralized.
- Assignment late/closed/resubmit policy is incomplete.
- Lesson sequencing/locking appears in UI concepts but is not enforced.
- Submission upload support is backend-only for this flow.
- Quiz grade visibility policy is inconsistent with common LMS expectations.

### P1 Gaps

- Next action engine is heuristic and embedded in service/page logic.
- No calendar/schedule page.
- No event-backed activity timeline.
- No explicit loading/skeleton states for Student page transitions.
- No server-side filters/search for tasks/feedback.

### P2 Gaps

- Large page components should be split.
- Student runtime DTO/types should be centralized.
- More browser/accessibility smoke tests would reduce UX regression risk.
- Static breadcrumb text should move fully into i18n or layout-generated dynamic breadcrumbs.

## 13. Recommended Implementation Order

### P0

1. Define source of truth for progress and remove or intentionally document GET write side effects.
2. Finalize task lifecycle: open, due, late, closed, returned, needs revision, resubmission.
3. Decide and implement lesson completion/locking policy.
4. Fix assignment detail form action submission to avoid stale action state.
5. Add tests for progress, assignment deadline behavior, resubmission, feedback read/detail.

### P1

1. Build a dedicated next-action service for Home/Class/Progress.
2. Add upload submission UX if file submissions are in MVP.
3. Add calendar/schedule or due-date hub.
4. Improve feedback detail with rubric comments and original submission context.
5. Add loading/empty/error polish for Inertia navigation and mutations.

### P2

1. Split large Student page components into reusable cards/panels.
2. Centralize Student frontend DTO/types.
3. Add event tracking for lesson view/complete, quiz submit, assignment submit, feedback read.
4. Add browser/a11y smoke tests for the 5 critical Student flows.

## 14. Product Decisions Needed

- Should Home Continue prioritize urgent assignments or learning continuity?
- Are lessons mandatory sequential, optional sequential, or fully free navigation?
- What exactly completes a quiz lesson: open quiz, submit quiz, pass quiz, or teacher release?
- Are late submissions allowed? If yes, until when?
- Are resubmissions allowed only after returned/needs revision, or after any grade?
- Should quiz `graded` feedback be visible immediately to students?
- Do assignments support text only, files, audio, or all submission types in MVP?
- Does progress count only lessons, or also quizzes/assignments/time spent?
- Does Student MVP need calendar/schedule?
- Does Student profile need LMS-specific fields beyond core user settings?
