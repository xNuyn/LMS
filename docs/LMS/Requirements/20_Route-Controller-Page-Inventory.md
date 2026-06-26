# 20_Route-Controller-Page-Inventory.md - LMS Route, Controller, and Page Inventory

Project: LMS Rebuild
Document Type: Route / Controller / Inertia Page Inventory
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document defines the implementation inventory for Laravel routes, controllers, Inertia pages, and Wayfinder usage.

It resolves the page path convention: LMS frontend pages must live under lowercase `resources/js/modules/lms/pages`.

## 2. Naming Rules

| Item | Convention |
|---|---|
| Route URL prefix | `/lms` |
| Route name prefix | `lms.` |
| Backend namespace | `Modules\LMS` |
| Backend path | `modules/lms` |
| Service provider | `Modules\LMS\Providers\LmsServiceProvider`, registered during WBS-01 scaffold |
| Composer autoload | Add `Modules\\LMS\\` => `modules/lms/` during WBS-01 scaffold |
| Frontend page path | `resources/js/modules/lms/pages` |
| Inertia page name | `lms/...` |
| Frontend route calls | Wayfinder helpers from `@/routes` or `@/actions` |

## 2.1 UI Shell Boundaries

| Surface | Layout rule |
|---|---|
| Organization, content manager, admin, and teacher/operator pages | Use the existing shadcn-based management shell and LMS navigation entries. |
| Student portal, invitations after auth, learning runtime, submissions, feedback, progress, notes, and bookmarks | Use a dedicated student-facing shell. It may reuse Tailwind CSS tokens/utilities and suitable shadcn primitives, but must not expose management/teacher navigation. |
| Public invitation landing before auth | Use a minimal public/student-safe shell and preserve token continuation through login/register. |

## 3. MVP Route Groups

| Area | Method / route | Route name | Controller action | Inertia page |
|---|---|---|---|---|
| Dashboard | GET `/lms/dashboard` | `lms.dashboard` | `DashboardController@index` | `lms/dashboard/index` |
| Courses | GET `/lms/courses` | `lms.courses.index` | `CourseController@index` | `lms/courses/index` |
| Courses | GET `/lms/courses/create` | `lms.courses.create` | `CourseController@create` | `lms/courses/create` |
| Courses | POST `/lms/courses` | `lms.courses.store` | `CourseController@store` | redirect |
| Courses | GET `/lms/courses/{course}` | `lms.courses.show` | `CourseController@show` | `lms/courses/show` |
| Courses | GET `/lms/courses/{course}/edit` | `lms.courses.edit` | `CourseController@edit` | `lms/courses/edit` |
| Courses | PATCH `/lms/courses/{course}` | `lms.courses.update` | `CourseController@update` | redirect |
| Courses | POST `/lms/courses/{course}/publish` | `lms.courses.publish` | `CoursePublishController@store` | redirect |
| Lessons | nested under course | `lms.courses.lessons.*` | `LessonController` | `lms/lessons/*` |
| Quizzes | resource routes under `/lms/quizzes` | `lms.quizzes.*` | `QuizController` | `lms/quizzes/*` |
| Quiz publish | POST `/lms/quizzes/{quiz}/publish` | `lms.quizzes.publish` | `QuizPublishController@store` | redirect |
| Quiz questions | `/lms/quizzes/{quiz}/questions` | `lms.quizzes.questions.*` | `QuizQuestionController` | redirect/component |
| Question bank | resource routes under `/lms/question-bank` | `lms.question-bank.*` | `QuestionBankController` | `lms/question-bank/*` |
| Media | resource/upload routes under `/lms/media` | `lms.media.*` | `MediaController` | `lms/media/*` |
| Classrooms | resource routes under `/lms/classrooms` | `lms.classrooms.*` | `ClassroomController` | `lms/classrooms/*` |
| Members | `/lms/classrooms/{classroom}/members` | `lms.classrooms.members.*` | `ClassroomMemberController` | `lms/classrooms/members/*` |
| Curriculum | `/lms/classrooms/{classroom}/curriculum` | `lms.classrooms.curriculum.*` | `ClassroomCurriculumController` | `lms/classrooms/curriculum/*` |
| Assignments | `/lms/classrooms/{classroom}/assignments` | `lms.classrooms.assignments.*` | `AssignmentController` | `lms/assignments/*` |
| Gradebook | `/lms/classrooms/{classroom}/gradebook` | `lms.classrooms.gradebook.*` | `GradebookController` | `lms/gradebook/*` |
| Student home | GET `/lms/student` | `lms.student.home` | `StudentHomeController@index` | `lms/student/home` |
| Student classes | `/lms/student/classes` | `lms.student.classes.*` | `StudentClassController` | `lms/student/classes/*` |
| Student class detail | `/lms/student/classes/{classroom}` | `lms.student.classes.show` | `StudentClassController@show` | `lms/student/classes/show` |
| Student learning | `/lms/student/classes/{classroom}/courses/{course}` | `lms.student.learning.*` | `StudentLearningController` | `lms/student/learning/*` |
| Student assignments | `/lms/student/assignments` | `lms.student.assignments.*` | `StudentAssignmentController` | `lms/student/assignments/*` |
| Student feedback | `/lms/student/feedback` | `lms.student.feedback.*` | `StudentFeedbackController` | `lms/student/feedback/*` |
| Student progress | `/lms/student/progress` | `lms.student.progress.*` | `StudentProgressController` | `lms/student/progress/*` |
| Teacher dashboard | `/lms/teacher/dashboard` | `lms.teacher.dashboard` | `TeacherDashboardController@index` | `lms/teacher/dashboard` |
| Organization reports | `/lms/reports/organization` | `lms.reports.organization.*` | `OrganizationReportController` | `lms/reports/organization/*` |
| Public invitation | GET `/lms/invitations/{token}` | `lms.invitations.show` | `InvitationController@show` | `lms/invitations/show` |
| Public invitation accept | POST `/lms/invitations/{token}/accept` | `lms.invitations.accept` | `InvitationAcceptController@store` | redirect |

Organization report routes are `Should` scope and should not be implemented until specific organization reports are promoted.

## 4. Invitation Route Decision

Resolved baseline:

```text
GET /lms/invitations/{token}
POST /lms/invitations/{token}/accept
```

Reason: invitation landing must support guest users before a student session exists. After acceptance, redirect to `/lms/student`.

## 5. Page vs Component Rule

Not every wireframe is a page.

| Artifact type | Implementation target |
|---|---|
| Routable screen | Inertia page under `resources/js/modules/lms/pages` |
| Dialog / confirmation | Component under `resources/js/modules/lms/components` |
| Empty/error/locked state | Shared or LMS component |
| Functional flow | Test scenario and documentation, not a page |
| Reusable UI pattern | Shared component only if cross-module |

## 6. Acceptance Criteria

- Every route has a name and controller action.
- Every routable screen has a lowercase page path.
- Every write route has a Form Request.
- Every frontend endpoint call uses Wayfinder.
- Wireframes are updated to match page/component classification before implementation.
- Student routes are implemented in the dedicated student shell, not the management/teacher shell.
