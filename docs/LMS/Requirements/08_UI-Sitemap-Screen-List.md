# 08_UI-Sitemap-Screen-List.md - LMS UI Sitemap and Screen List

Project: LMS Rebuild  
Document Type: UI Sitemap and Screen List  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines the updated LMS screen map for wireframe plan v0.2.

The key update is that **Student / Learner Portal** is now a first-class product area with dedicated screens for onboarding, learning runtime, assignments, feedback, and progress.

---

## 2. Screen ID Convention

```text
SCR-LMS-<GROUP>-<NUMBER>
```

Major groups:

```text
DASH
COURSE
LESSON
QUIZ
QBANK
MEDIA
CLASS
MEMBER
INVITE
CLASS-COURSE
ASSIGN
GRADE
STUDENT
LEARN
STUDENT-ASSIGN
STUDENT-FEEDBACK
STUDENT-PROGRESS
ENGAGE
TEACHER-DASH
ORG-REPORT
ERR
FLOW
```

---

## 3. Main Navigation v0.2

```text
LMS
├── Dashboard
├── Content Management
│   ├── Courses
│   ├── Lessons
│   ├── Quizzes
│   ├── Question Bank
│   └── Media Library
├── Classrooms
│   ├── Classroom List
│   ├── Classroom Detail
│   ├── Members
│   ├── Curriculum
│   ├── Assignments
│   └── Gradebook
├── Student Portal
│   ├── Home
│   ├── My Classes
│   ├── Continue Learning
│   ├── My Assignments
│   ├── My Grades / Feedback
│   ├── My Progress
│   ├── Notes / Bookmarks
│   └── Notifications / Reminders
├── Engagement
│   ├── Check-ins
│   ├── Reminders
│   ├── Feedback Templates
│   └── Learner Attention List
├── Reports
│   ├── Teacher Dashboard
│   ├── Class Analytics
│   ├── Organization Dashboard
│   └── Organization Reports
└── System States / Flows
```

---

## 4. Route Principles

- Organization management routes are under `/lms/...`.
- Student routes are under `/lms/student/...`.
- Teacher dashboard routes are under `/lms/teacher/...`.
- Organization reports are under `/lms/reports/organization/...`.
- Classroom scoped routes include `{classroom}`.
- Student screens must not require `users.company_id`; they must use classroom membership or learner ownership.

---

## 5. Full Screen List by Batch


### Batch0-1 - Foundation / Common LMS Patterns

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-TPL-001` | `WF-LMS-TPL-001` | Wireframe Document Structure | Product / Engineering | `documentation` | Must |
| `SCR-LMS-TPL-002` | `WF-LMS-TPL-002` | Standard Wireframe Template | Product / Engineering | `documentation` | Must |
| `SCR-LMS-TPL-003` | `WF-LMS-TPL-003` | Reference Mapping Rule | Product / Engineering | `documentation` | Must |
| `SCR-LMS-TPL-004` | `WF-LMS-TPL-004` | ASCII Usage Rule | Product / Engineering | `documentation` | Must |
| `SCR-LMS-TPL-005` | `WF-LMS-TPL-005` | Permission & State Documentation Rule | Product / Engineering | `documentation` | Must |
| `SCR-LMS-COM-001` | `WF-LMS-COM-001` | LMS App Shell Integration | All | `shared-component` | Must |
| `SCR-LMS-COM-002` | `WF-LMS-COM-002` | LMS Sidebar Navigation | All | `shared-component` | Must |
| `SCR-LMS-COM-003` | `WF-LMS-COM-003` | LMS Topbar / Context Controls | All | `shared-component` | Must |
| `SCR-LMS-COM-004` | `WF-LMS-COM-004` | Page Header / Breadcrumb | All | `shared-component` | Must |
| `SCR-LMS-COM-005` | `WF-LMS-COM-005` | Filter Bar Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-006` | `WF-LMS-COM-006` | Data Table Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-007` | `WF-LMS-COM-007` | Form / Dialog Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-008` | `WF-LMS-COM-008` | Confirm Dialog Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-009` | `WF-LMS-COM-009` | Status Badge Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-010` | `WF-LMS-COM-010` | Loading / Empty / Error / Forbidden States | All | `shared-component` | Must |
| `SCR-LMS-COM-011` | `WF-LMS-COM-011` | Permission-based Action Visibility Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-012` | `WF-LMS-COM-012` | Learner Progress Badge Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-013` | `WF-LMS-COM-013` | Due Date / Deadline Display Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-014` | `WF-LMS-COM-014` | Feedback / Comment Display Pattern | All | `shared-component` | Must |
| `SCR-LMS-COM-015` | `WF-LMS-COM-015` | Notification / Reminder Card Pattern | All | `shared-component` | Must |

### Batch2 - LMS Dashboard / Entry Points

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-DASH-001` | `WF-LMS-DASH-001` | LMS Home / Role-based Landing | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-002` | `WF-LMS-DASH-002` | Organization LMS Overview Entry | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-003` | `WF-LMS-DASH-003` | Teacher / Class Operator Entry | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-004` | `WF-LMS-DASH-004` | Student / Learner Entry | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-005` | `WF-LMS-DASH-005` | Recent Activity / Next Actions | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-006` | `WF-LMS-DASH-006` | Notification / Reminder Summary | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-007` | `WF-LMS-DASH-007` | Empty LMS State for New Organization | All | `/lms/dashboard` | Must |
| `SCR-LMS-DASH-008` | `WF-LMS-DASH-008` | Mixed Role User Landing | All | `/lms/dashboard` | Must |

### Batch3 - Course / Module / Lesson Authoring

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-COURSE-001` | `WF-LMS-COURSE-001` | Course List | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-002` | `WF-LMS-COURSE-002` | Create Course | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-003` | `WF-LMS-COURSE-003` | Course Detail / Overview | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-004` | `WF-LMS-COURSE-004` | Course Builder | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-005` | `WF-LMS-COURSE-005` | Course Module Management | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-006` | `WF-LMS-COURSE-006` | Course Publish Checklist | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-007` | `WF-LMS-COURSE-007` | Course Revision History | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-COURSE-008` | `WF-LMS-COURSE-008` | Archive Course Confirmation | Content Manager | `/lms/courses` | Must |
| `SCR-LMS-LESSON-001` | `WF-LMS-LESSON-001` | Lesson List within Course | Content Manager | `/lms/courses/{course}/lessons` | Must |
| `SCR-LMS-LESSON-002` | `WF-LMS-LESSON-002` | Create / Edit Lesson | Content Manager | `/lms/courses/{course}/lessons` | Must |
| `SCR-LMS-LESSON-003` | `WF-LMS-LESSON-003` | Lesson Content Editor | Content Manager | `/lms/courses/{course}/lessons` | Must |
| `SCR-LMS-LESSON-004` | `WF-LMS-LESSON-004` | Lesson Preview | Content Manager | `/lms/courses/{course}/lessons` | Must |
| `SCR-LMS-LESSON-005` | `WF-LMS-LESSON-005` | Lesson Reorder | Content Manager | `/lms/courses/{course}/lessons` | Must |
| `SCR-LMS-LESSON-006` | `WF-LMS-LESSON-006` | Lesson Type Switch Warning | Content Manager | `/lms/courses/{course}/lessons` | Must |

### Batch4 - Quiz / Question Bank / Media Library

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-QUIZ-001` | `WF-LMS-QUIZ-001` | Quiz List | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QUIZ-002` | `WF-LMS-QUIZ-002` | Create / Edit Quiz | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QUIZ-003` | `WF-LMS-QUIZ-003` | Quiz Builder | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QUIZ-004` | `WF-LMS-QUIZ-004` | Quiz Settings | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QUIZ-005` | `WF-LMS-QUIZ-005` | Quiz Preview | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QUIZ-006` | `WF-LMS-QUIZ-006` | Quiz Publish / Version Confirmation | Content Manager | `/lms/quizzes` | Must |
| `SCR-LMS-QBANK-001` | `WF-LMS-QBANK-001` | Question Bank List | Content Manager | `/lms/question-bank` | Must |
| `SCR-LMS-QBANK-002` | `WF-LMS-QBANK-002` | Create / Edit Question | Content Manager | `/lms/question-bank` | Must |
| `SCR-LMS-QBANK-003` | `WF-LMS-QBANK-003` | Question Detail / Version History | Content Manager | `/lms/question-bank` | Must |
| `SCR-LMS-QBANK-004` | `WF-LMS-QBANK-004` | Question Taxonomy Management | Content Manager | `/lms/question-bank` | Should |
| `SCR-LMS-QBANK-005` | `WF-LMS-QBANK-005` | Question Import Draft Screen | Content Manager | `/lms/question-bank` | Should |
| `SCR-LMS-MEDIA-001` | `WF-LMS-MEDIA-001` | Media Library List | Content Manager | `/lms/media` | Must |
| `SCR-LMS-MEDIA-002` | `WF-LMS-MEDIA-002` | Upload Media Asset | Content Manager | `/lms/media` | Must |
| `SCR-LMS-MEDIA-003` | `WF-LMS-MEDIA-003` | Media Detail / Usage References | Content Manager | `/lms/media` | Should |
| `SCR-LMS-MEDIA-004` | `WF-LMS-MEDIA-004` | Select Media Dialog | Content Manager | `/lms/media` | Must |
| `SCR-LMS-MEDIA-005` | `WF-LMS-MEDIA-005` | Media Access Error State | Content Manager | `/lms/media` | Must |

### Batch5 - Classroom Management

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-CLASS-001` | `WF-LMS-CLASS-001` | Classroom List | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-002` | `WF-LMS-CLASS-002` | Create Classroom | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-003` | `WF-LMS-CLASS-003` | Classroom Detail / Overview | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-004` | `WF-LMS-CLASS-004` | Classroom Settings | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-005` | `WF-LMS-CLASS-005` | Archive / Close Classroom Confirmation | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-006` | `WF-LMS-CLASS-006` | Classroom Calendar / Schedule Overview | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-007` | `WF-LMS-CLASS-007` | Classroom Activity Summary | Manager / Teacher | `/lms/classrooms` | Must |
| `SCR-LMS-CLASS-008` | `WF-LMS-CLASS-008` | Classroom Status Change Confirmation | Manager / Teacher | `/lms/classrooms` | Must |

### Batch6 - Classroom Members / Positions / Invitation

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-MEMBER-001` | `WF-LMS-MEMBER-001` | Classroom Member List | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-002` | `WF-LMS-MEMBER-002` | Add Existing User to Classroom | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-003` | `WF-LMS-MEMBER-003` | Invite Learner by Email | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-004` | `WF-LMS-MEMBER-004` | Invitation Pending / Accepted / Expired States | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-005` | `WF-LMS-MEMBER-005` | Edit Classroom Position | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-006` | `WF-LMS-MEMBER-006` | Remove Member Confirmation | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-007` | `WF-LMS-MEMBER-007` | Suspend / Reactivate Member | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-008` | `WF-LMS-MEMBER-008` | Bulk Invite Learners | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-MEMBER-009` | `WF-LMS-MEMBER-009` | Classroom Position Explanation | Manager / Teacher | `/lms/classrooms/{classroom}/members` | Must |
| `SCR-LMS-INVITE-001` | `WF-LMS-INVITE-001` | Accept Invitation Landing | Guest / Student | `/lms/invitations/{token}` | Must |
| `SCR-LMS-INVITE-002` | `WF-LMS-INVITE-002` | Register then Accept Invitation Flow | Guest / Student | `/lms/invitations/{token}` | Must |
| `SCR-LMS-INVITE-003` | `WF-LMS-INVITE-003` | Invitation Error / Expired / Already Accepted | Guest / Student | `/lms/invitations/{token}` | Must |
| `SCR-LMS-INVITE-004` | `WF-LMS-INVITE-004` | Invitation Accepted Success | Guest / Student | `/lms/invitations/{token}` | Must |

### Batch7 - Classroom Curriculum / Attach Course

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-CLASS-COURSE-001` | `WF-LMS-CLASS-COURSE-001` | Classroom Curriculum List | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-002` | `WF-LMS-CLASS-COURSE-002` | Attach Course to Classroom | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-003` | `WF-LMS-CLASS-COURSE-003` | Select Published Course Revision | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-004` | `WF-LMS-CLASS-COURSE-004` | Classroom Course Detail | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-005` | `WF-LMS-CLASS-COURSE-005` | Reorder Classroom Curriculum | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-006` | `WF-LMS-CLASS-COURSE-006` | Remove Course from Classroom Confirmation | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-007` | `WF-LMS-CLASS-COURSE-007` | Curriculum Availability Window | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |
| `SCR-LMS-CLASS-COURSE-008` | `WF-LMS-CLASS-COURSE-008` | Curriculum Learner Visibility Preview | Manager / Teacher | `/lms/classrooms/{classroom}/curriculum` | Must |

### Batch8 - Assignment Management / Teacher Operation

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-ASSIGN-001` | `WF-LMS-ASSIGN-001` | Assignment List | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-002` | `WF-LMS-ASSIGN-002` | Create Assignment | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-003` | `WF-LMS-ASSIGN-003` | Assignment Detail for Teacher | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-004` | `WF-LMS-ASSIGN-004` | Assignment Source Selector | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-005` | `WF-LMS-ASSIGN-005` | Publish Assignment Confirmation | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-006` | `WF-LMS-ASSIGN-006` | Assignment Recipient Selector | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-007` | `WF-LMS-ASSIGN-007` | Assignment Due Date / Late Policy | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-008` | `WF-LMS-ASSIGN-008` | Assignment Close / Reopen Confirmation | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-009` | `WF-LMS-ASSIGN-009` | Assignment Submission Status Overview | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-ASSIGN-010` | `WF-LMS-ASSIGN-010` | Assignment Teacher Comments Panel | Teacher | `/lms/classrooms/{classroom}/assignments` | Must |
| `SCR-LMS-GRADE-001` | `WF-LMS-GRADE-001` | Gradebook Overview | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |
| `SCR-LMS-GRADE-002` | `WF-LMS-GRADE-002` | Submission Review / Manual Grading | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |
| `SCR-LMS-GRADE-003` | `WF-LMS-GRADE-003` | Rubric Scoring | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |
| `SCR-LMS-GRADE-004` | `WF-LMS-GRADE-004` | Return Feedback to Learner | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |
| `SCR-LMS-GRADE-005` | `WF-LMS-GRADE-005` | Request Resubmission | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |
| `SCR-LMS-GRADE-006` | `WF-LMS-GRADE-006` | Grade Change Confirmation | Teacher | `/lms/classrooms/{classroom}/gradebook` | Must |

### Batch9 - Student Portal / Onboarding

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-STUDENT-001` | `WF-LMS-STUDENT-001` | Student Portal Home | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-002` | `WF-LMS-STUDENT-002` | First-time Student Welcome | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-003` | `WF-LMS-STUDENT-003` | Student Profile Completion Prompt | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-004` | `WF-LMS-STUDENT-004` | My Classes | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-005` | `WF-LMS-STUDENT-005` | Joined Class Card / Status | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-006` | `WF-LMS-STUDENT-006` | Class Invitation Landing | Student / Guest | `/lms/invitations/{token}` | Must |
| `SCR-LMS-STUDENT-007` | `WF-LMS-STUDENT-007` | Register then Join Class | Student / Guest | `/lms/invitations/{token}` | Must |
| `SCR-LMS-STUDENT-008` | `WF-LMS-STUDENT-008` | Join Class Success | Student / Guest | `/lms/invitations/{token}` | Must |
| `SCR-LMS-STUDENT-009` | `WF-LMS-STUDENT-009` | Invitation Expired / Invalid | Student / Guest | `/lms/invitations/{token}` | Must |
| `SCR-LMS-STUDENT-010` | `WF-LMS-STUDENT-010` | No Classes Empty State | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-011` | `WF-LMS-STUDENT-011` | Student Notification Center | Student | `/lms/student` | Must |
| `SCR-LMS-STUDENT-012` | `WF-LMS-STUDENT-012` | Student Account / Learning Preferences | Student | `/lms/student` | Must |

### Batch10 - Student Learning Runtime

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-LEARN-001` | `WF-LMS-LEARN-001` | Student Learning Dashboard | Student | `/lms/student` | Must |
| `SCR-LMS-LEARN-002` | `WF-LMS-LEARN-002` | Continue Learning Section | Student | `/lms/student` | Must |
| `SCR-LMS-LEARN-003` | `WF-LMS-LEARN-003` | Classroom Home for Student | Student | `/lms/student/classes/{classroom}` | Must |
| `SCR-LMS-LEARN-004` | `WF-LMS-LEARN-004` | Classroom Curriculum for Student | Student | `/lms/student/classes/{classroom}` | Must |
| `SCR-LMS-LEARN-005` | `WF-LMS-LEARN-005` | Course Runtime | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-006` | `WF-LMS-LEARN-006` | Course Outline / Progress Sidebar | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-007` | `WF-LMS-LEARN-007` | Lesson Runtime | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-008` | `WF-LMS-LEARN-008` | Text Lesson Viewer | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-009` | `WF-LMS-LEARN-009` | Embed / Video Lesson Viewer | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-010` | `WF-LMS-LEARN-010` | Quiz Runtime | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-011` | `WF-LMS-LEARN-011` | Quiz Result / Review | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-012` | `WF-LMS-LEARN-012` | Mark Lesson Complete | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-013` | `WF-LMS-LEARN-013` | Locked / Not Available Lesson State | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-014` | `WF-LMS-LEARN-014` | Resume Learning From Last Position | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |
| `SCR-LMS-LEARN-015` | `WF-LMS-LEARN-015` | Student Notes / Bookmarks | Student | `/lms/student/classes/{classroom}/courses/{course}` | Must |

### Batch11 - Student Assignment / Feedback / Progress

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-STUDENT-ASSIGN-001` | `WF-LMS-STUDENT-ASSIGN-001` | My Assignments | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-002` | `WF-LMS-STUDENT-ASSIGN-002` | Assignment Detail for Student | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-003` | `WF-LMS-STUDENT-ASSIGN-003` | Save Draft Submission | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-004` | `WF-LMS-STUDENT-ASSIGN-004` | Submit Assignment | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-005` | `WF-LMS-STUDENT-ASSIGN-005` | Submission Confirmation | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-006` | `WF-LMS-STUDENT-ASSIGN-006` | Submission Detail | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-007` | `WF-LMS-STUDENT-ASSIGN-007` | Resubmission Flow | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-008` | `WF-LMS-STUDENT-ASSIGN-008` | Assignment Closed / Deadline Passed | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-ASSIGN-009` | `WF-LMS-STUDENT-ASSIGN-009` | Submission History | Student | `/lms/student/assignments` | Must |
| `SCR-LMS-STUDENT-FEEDBACK-001` | `WF-LMS-STUDENT-FEEDBACK-001` | My Grades / Feedback | Student | `/lms/student/feedback` | Must |
| `SCR-LMS-STUDENT-FEEDBACK-002` | `WF-LMS-STUDENT-FEEDBACK-002` | Feedback Detail | Student | `/lms/student/feedback` | Must |
| `SCR-LMS-STUDENT-FEEDBACK-003` | `WF-LMS-STUDENT-FEEDBACK-003` | Rubric Result View | Student | `/lms/student/feedback` | Should |
| `SCR-LMS-STUDENT-FEEDBACK-004` | `WF-LMS-STUDENT-FEEDBACK-004` | Returned for Revision | Student | `/lms/student/feedback` | Must |
| `SCR-LMS-STUDENT-FEEDBACK-005` | `WF-LMS-STUDENT-FEEDBACK-005` | Feedback Read Confirmation | Student | `/lms/student/feedback` | Must |
| `SCR-LMS-STUDENT-PROGRESS-001` | `WF-LMS-STUDENT-PROGRESS-001` | My Progress Overview | Student | `/lms/student/progress` | Must |
| `SCR-LMS-STUDENT-PROGRESS-002` | `WF-LMS-STUDENT-PROGRESS-002` | Progress by Class | Student | `/lms/student/progress` | Must |
| `SCR-LMS-STUDENT-PROGRESS-003` | `WF-LMS-STUDENT-PROGRESS-003` | Progress by Course | Student | `/lms/student/progress` | Must |
| `SCR-LMS-STUDENT-PROGRESS-004` | `WF-LMS-STUDENT-PROGRESS-004` | Learning Activity History | Student | `/lms/student/progress` | Must |

### Batch12 - Engagement & Learning Support

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-ENGAGE-001` | `WF-LMS-ENGAGE-001` | Check-in List for Teacher | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-002` | `WF-LMS-ENGAGE-002` | Create Check-in | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-003` | `WF-LMS-ENGAGE-003` | Student Check-in Response | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-004` | `WF-LMS-ENGAGE-004` | Check-in Result Summary | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-005` | `WF-LMS-ENGAGE-005` | Participation Summary | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-006` | `WF-LMS-ENGAGE-006` | Reminder Rule / Reminder List | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-007` | `WF-LMS-ENGAGE-007` | Reminder History | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-008` | `WF-LMS-ENGAGE-008` | Student Reminder Card | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-009` | `WF-LMS-ENGAGE-009` | Feedback Template List | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-010` | `WF-LMS-ENGAGE-010` | Use Feedback Template Dialog | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-011` | `WF-LMS-ENGAGE-011` | Student Next Action Suggestions | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-012` | `WF-LMS-ENGAGE-012` | Learner Attention List | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-013` | `WF-LMS-ENGAGE-013` | Mark Learner Follow-up Done | Teacher / Student | `/lms/engagement` | Should |
| `SCR-LMS-ENGAGE-014` | `WF-LMS-ENGAGE-014` | Engagement Empty State | Teacher / Student | `/lms/engagement` | Should |

### Batch13 - Teacher Dashboard / Class Analytics

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-TEACHER-DASH-001` | `WF-LMS-TEACHER-DASH-001` | Teacher Dashboard | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-002` | `WF-LMS-TEACHER-DASH-002` | My Teaching Classes | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-003` | `WF-LMS-TEACHER-DASH-003` | Class Activity Dashboard | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-004` | `WF-LMS-TEACHER-DASH-004` | Learner Progress Table | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-005` | `WF-LMS-TEACHER-DASH-005` | Learner Progress Drilldown | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-006` | `WF-LMS-TEACHER-DASH-006` | Assignment / Submission Report | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-007` | `WF-LMS-TEACHER-DASH-007` | Ungraded Submission Queue | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-008` | `WF-LMS-TEACHER-DASH-008` | Overdue Assignment Monitor | Teacher | `/lms/teacher/dashboard` | Must |
| `SCR-LMS-TEACHER-DASH-009` | `WF-LMS-TEACHER-DASH-009` | Engagement / Participation Report | Teacher | `/lms/teacher/dashboard` | Should |
| `SCR-LMS-TEACHER-DASH-010` | `WF-LMS-TEACHER-DASH-010` | Learner Attention List | Teacher | `/lms/teacher/dashboard` | Should |
| `SCR-LMS-TEACHER-DASH-011` | `WF-LMS-TEACHER-DASH-011` | Teacher Reminder Action | Teacher | `/lms/teacher/dashboard` | Should |
| `SCR-LMS-TEACHER-DASH-012` | `WF-LMS-TEACHER-DASH-012` | Teacher Dashboard Empty State | Teacher | `/lms/teacher/dashboard` | Must |

### Batch14 - Organization Dashboard / Reporting

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-ORG-REPORT-001` | `WF-LMS-ORG-REPORT-001` | Organization Dashboard | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-002` | `WF-LMS-ORG-REPORT-002` | Class Comparison Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-003` | `WF-LMS-ORG-REPORT-003` | Course Effectiveness Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-004` | `WF-LMS-ORG-REPORT-004` | Learner Organization-wide Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-005` | `WF-LMS-ORG-REPORT-005` | Assignment / Submission Organization Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-006` | `WF-LMS-ORG-REPORT-006` | Engagement Organization Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-007` | `WF-LMS-ORG-REPORT-007` | Content Usage Report | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-008` | `WF-LMS-ORG-REPORT-008` | Report Filter Panel | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-009` | `WF-LMS-ORG-REPORT-009` | Report Export Confirmation | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-010` | `WF-LMS-ORG-REPORT-010` | Report Empty / No Data State | Manager / Admin | `/lms/reports/organization` | Should |
| `SCR-LMS-ORG-REPORT-011` | `WF-LMS-ORG-REPORT-011` | Report Permission Denied State | Manager / Admin | `/lms/reports/organization` | Should |

### Batch15 - Error / Edge States / Functional Flows

| Screen ID | Wireframe ID | Screen | Primary Actor | Route Base | Priority |
|---|---|---|---|---|---|
| `SCR-LMS-ERR-001` | `WF-LMS-ERR-001` | 403 Forbidden | All | `state` | Must |
| `SCR-LMS-ERR-002` | `WF-LMS-ERR-002` | 404 Not Found | All | `state` | Must |
| `SCR-LMS-ERR-003` | `WF-LMS-ERR-003` | Classroom Access Denied | All | `state` | Must |
| `SCR-LMS-ERR-004` | `WF-LMS-ERR-004` | Course Not Published | All | `state` | Must |
| `SCR-LMS-ERR-005` | `WF-LMS-ERR-005` | Assignment Closed | All | `state` | Must |
| `SCR-LMS-ERR-006` | `WF-LMS-ERR-006` | Submission Deadline Passed | All | `state` | Must |
| `SCR-LMS-ERR-007` | `WF-LMS-ERR-007` | Invitation Expired | All | `state` | Must |
| `SCR-LMS-ERR-008` | `WF-LMS-ERR-008` | Organization Scope Conflict | All | `state` | Must |
| `SCR-LMS-ERR-009` | `WF-LMS-ERR-009` | Empty State Patterns | All | `state` | Must |
| `SCR-LMS-ERR-010` | `WF-LMS-ERR-010` | Processing / Success / Failure States | All | `state` | Must |
| `SCR-LMS-ERR-011` | `WF-LMS-ERR-011` | Student Has No Class State | All | `state` | Must |
| `SCR-LMS-ERR-012` | `WF-LMS-ERR-012` | Student Content Locked State | All | `state` | Must |
| `SCR-LMS-FLOW-001` | `WF-LMS-FLOW-001` | Organization Content Creation Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-002` | `WF-LMS-FLOW-002` | Course Publish and Revision Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-003` | `WF-LMS-FLOW-003` | Classroom Creation Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-004` | `WF-LMS-FLOW-004` | Invite Student by Email Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-005` | `WF-LMS-FLOW-005` | Register then Accept Invitation Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-006` | `WF-LMS-FLOW-006` | Attach Course to Classroom Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-007` | `WF-LMS-FLOW-007` | Create Assignment from Source Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-008` | `WF-LMS-FLOW-008` | Student Submit Assignment Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-009` | `WF-LMS-FLOW-009` | Teacher Grade and Return Feedback Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-010` | `WF-LMS-FLOW-010` | Student Progress Update Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-011` | `WF-LMS-FLOW-011` | Check-in and Reminder Flow | All | `flow` | Should |
| `SCR-LMS-FLOW-012` | `WF-LMS-FLOW-012` | Teacher Dashboard Review Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-013` | `WF-LMS-FLOW-013` | Organization Reporting Flow | All | `flow` | Should |
| `SCR-LMS-FLOW-014` | `WF-LMS-FLOW-014` | Student Daily Learning Flow | All | `flow` | Must |
| `SCR-LMS-FLOW-015` | `WF-LMS-FLOW-015` | Student Feedback Revision Flow | All | `flow` | Must |

---

## 6. Student Portal Specific Rules

1. Student portal must work when `users.company_id` is null.
2. Student access is based on active classroom membership.
3. Student can join classes from multiple organizations.
4. Student screens must not expose organization management menus.
5. Student progress must preserve classroom/course/lesson context.
6. Student assignment submission is separate from teacher grading.
7. Student grade/feedback is visible only after policy allows.
8. Student dashboard prioritizes next actions and learning continuity.

---

## 7. Acceptance Criteria

- All v0.2 wireframes have screen IDs.
- Student Portal, Student Learning Runtime, and Student Assignment/Feedback/Progress are represented as major areas.
- Routes are grouped consistently.
- Actors and route bases are clear.
- Screens are traceable to Wireframes, API/Inertia Contract, WBS, and SRS.
