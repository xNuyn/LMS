# 02_SRS.md - Software Requirements Specification

Project: LMS Rebuild  
Document Type: Software Requirements Specification  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines software requirements for the LMS rebuild.

Priority values:

- Must: Required for MVP.
- Should: Important but can be phased after MVP if needed.
- Could: Optional enhancement.
- Later: Explicit future phase.

---

## 2. Functional Requirements

### 2.1 Course Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-COURSE-001 | System shall allow authorized organization users to create a course. | Must |
| FR-COURSE-002 | System shall allow authorized organization users to update course metadata. | Must |
| FR-COURSE-003 | System shall allow authorized organization users to archive a course. | Must |
| FR-COURSE-004 | System shall support course status such as draft, published, archived. | Must |
| FR-COURSE-005 | System shall support course publish revision. | Must |
| FR-COURSE-006 | System shall list courses scoped by company and permission. | Must |
| FR-COURSE-007 | System shall prevent unauthorized access to other organization courses. | Must |

### 2.2 Module and Lesson Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-LESSON-001 | System shall allow course modules to be created and ordered. | Must |
| FR-LESSON-002 | System shall allow lessons to be created under modules. | Must |
| FR-LESSON-003 | System shall support lesson ordering. | Must |
| FR-LESSON-004 | System shall support lesson content types: text, embed, quiz binding. | Must |
| FR-LESSON-005 | System should support flashcard and slideshow lesson bindings. | Should |
| FR-LESSON-006 | System should allow lesson preview before publishing. | Should |
| FR-LESSON-007 | System shall validate lesson content based on lesson type. | Must |

### 2.3 Quiz Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-QUIZ-001 | System shall allow authorized users to create quizzes. | Must |
| FR-QUIZ-002 | System shall allow quizzes to reference question bank questions. | Must |
| FR-QUIZ-003 | System shall support quiz settings such as duration, attempt limit, shuffle, pass score. | Must |
| FR-QUIZ-004 | System shall support quiz preview. | Must |
| FR-QUIZ-005 | System should support quiz sections. | Should |
| FR-QUIZ-006 | System shall support quiz publishing and versioning. | Must |

### 2.4 Question Bank Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-QBANK-001 | System shall allow authorized users to create question bank questions. | Must |
| FR-QBANK-002 | System shall support question types such as single choice, multiple choice, true/false, short answer, essay. | Must |
| FR-QBANK-003 | System shall support subject, level, topic, difficulty, and status metadata. | Must |
| FR-QBANK-004 | System shall support question version history. | Must |
| FR-QBANK-005 | System shall prevent unauthorized access to question bank data from other organizations. | Must |

### 2.5 Media Library Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-MEDIA-001 | System shall allow authorized users to upload media assets. | Must |
| FR-MEDIA-002 | System shall allow media assets to be attached to course, lesson, quiz, or question resources. | Must |
| FR-MEDIA-003 | System shall track where media assets are used. | Should |
| FR-MEDIA-004 | System shall enforce file type and file size validation. | Must |
| FR-MEDIA-005 | System shall prevent unauthorized media access. | Must |

### 2.6 Classroom Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-CLASS-001 | System shall allow authorized organization users to create classrooms. | Must |
| FR-CLASS-002 | System shall allow authorized users to update classroom metadata. | Must |
| FR-CLASS-003 | System shall support classroom statuses such as draft, active, closed, archived. | Must |
| FR-CLASS-004 | System shall list classrooms scoped by company and permission. | Must |
| FR-CLASS-005 | System shall support classroom detail/overview. | Must |
| FR-CLASS-006 | System should support classroom schedule/calendar. | Should |

### 2.7 Classroom Member and Invitation Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-MEMBER-001 | System shall allow classroom members to be added or invited. | Must |
| FR-MEMBER-002 | System shall store classroom position separately from organization role. | Must |
| FR-MEMBER-003 | System shall allow learners to accept invitation after login or registration. | Must |
| FR-MEMBER-004 | System shall allow a learner to join classes from multiple organizations. | Must |
| FR-MEMBER-005 | System shall support invitation expiration and revocation. | Must |
| FR-MEMBER-006 | System shall prevent duplicate active classroom membership. | Must |

### 2.8 Classroom Curriculum Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-CURR-001 | System shall allow authorized users to attach published course revisions to classrooms. | Must |
| FR-CURR-002 | System shall preserve the attached course revision/snapshot. | Must |
| FR-CURR-003 | System shall allow curriculum ordering. | Must |
| FR-CURR-004 | System shall allow classroom curriculum availability windows. | Should |

### 2.9 Assignment Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-ASSIGN-001 | System shall allow authorized classroom operators to create assignments. | Must |
| FR-ASSIGN-002 | System shall support assignment source types such as lesson, quiz, classroom course, manual, external. | Must |
| FR-ASSIGN-003 | System shall support due dates and publish status. | Must |
| FR-ASSIGN-004 | System shall support attempt limits and late policy. | Should |
| FR-ASSIGN-005 | System shall support assignment recipient scope. | Should |

### 2.10 Submission and Gradebook Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-SUBMIT-001 | System shall allow learners to submit assignments. | Must |
| FR-SUBMIT-002 | System shall support submission lifecycle states. | Must |
| FR-SUBMIT-003 | System should support file attachments for submissions. | Should |
| FR-GRADE-001 | System shall allow authorized users to review submissions. | Must |
| FR-GRADE-002 | System shall allow authorized users to assign score and feedback. | Must |
| FR-GRADE-003 | System shall prevent learners from setting official grades. | Must |
| FR-GRADE-004 | System shall support returning feedback to learners. | Must |
| FR-GRADE-005 | System should support rubrics. | Should |

### 2.11 Learner Runtime Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-LEARN-001 | System shall provide a learner dashboard. | Must |
| FR-LEARN-002 | System shall show learner classes. | Must |
| FR-LEARN-003 | System shall show classroom curriculum. | Must |
| FR-LEARN-004 | System shall allow learner to access lessons according to permission/context. | Must |
| FR-LEARN-005 | System shall track lesson attempts and completion. | Must |
| FR-LEARN-006 | System shall show assignments and feedback. | Must |
| FR-LEARN-007 | System shall support learner-owned notes and bookmarks. | Must |

### 2.12 Engagement Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-ENGAGE-001 | System should support learner check-ins. | Should |
| FR-ENGAGE-002 | System should support contextual reminders. | Should |
| FR-ENGAGE-003 | System should track participation signals. | Should |
| FR-ENGAGE-004 | System should provide learner next-action suggestions. | Should |
| FR-ENGAGE-005 | System should provide teacher attention list. | Should |

### 2.13 Reporting Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-REPORT-001 | System shall provide teacher/class dashboard. | Must |
| FR-REPORT-002 | System should provide organization dashboard. | Should |
| FR-REPORT-003 | System shall filter reports by classroom, course, learner, and date range. | Should |
| FR-REPORT-004 | System should support report export. | Could |
| FR-REPORT-005 | System shall scope report data by permission. | Must |

---

## 2.14 MVP Scope Resolution

The baseline MVP treats `Must` requirements as implementation scope for first-pass task creation.

The following requirement groups are conditional `Should` scope unless Product / Engineering explicitly promotes them:

- Rubric scoring beyond simple score, max score, pass/fail, returned feedback, and revision request.
- Engagement check-ins, reminders, participation tracking, feedback templates, and engagement-specific attention lists.
- Organization-wide reporting dashboard, comparison reports, exports, and engagement reports.
- Question taxonomy management UI, question import, quiz sections, and advanced question-bank operations.
- Advanced notes/bookmarks sharing/search and advanced media usage tracking.

## 3. Non-Functional Requirements

| ID | Requirement | Priority |
|---|---|---|
| NFR-SEC-001 | Backend authorization must enforce all sensitive actions. | Must |
| NFR-SEC-002 | UI visibility must not be treated as security boundary. | Must |
| NFR-SEC-003 | Invitation tokens must be secure, expiring, and revocable. | Must |
| NFR-PERF-001 | Main list pages should support pagination and filtering. | Must |
| NFR-PERF-002 | Dashboard metrics should remain responsive under normal expected load. | Must |
| NFR-AUDIT-001 | High-risk LMS actions should be auditable. | Should |
| NFR-I18N-001 | UI labels should follow platform i18n convention. | Should |
| NFR-OPS-001 | Queue/scheduler-based features must have operational checks. | Should |
| NFR-MAINT-001 | LMS code should follow module conventions and avoid Core duplication. | Must |

---

## 4. Traceability

Each functional requirement should be traceable to:

- ADR.
- ERD table or entity.
- API/Inertia contract.
- UI sitemap screen.
- Wireframe.
- WBS task.
- Test case.

## 5. Acceptance Criteria

- All Must requirements are reviewed before implementation.
- Each requirement has an ID and priority.
- Permission-sensitive requirements are explicit.
- Requirements are testable.
