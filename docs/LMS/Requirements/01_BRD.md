# 01_BRD.md - Business Requirements Document

Project: LMS Rebuild  
Document Type: Business Requirements Document  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines business requirements for the LMS rebuild.

It focuses on business objectives, user needs, operational workflows, learner value, reporting needs, and business rules.

## 2. Business Objectives

| ID | Business Objective | Description |
|---|---|---|
| BO-001 | Enable organization-owned content management | Organizations can create and manage their own learning content. |
| BO-002 | Enable classroom-based learning operation | Organizations can create classes, assign learners, and run learning activities. |
| BO-003 | Improve learner experience | Learners can clearly see what to learn, what to submit, and what feedback they received. |
| BO-004 | Improve teacher efficiency | Teachers can focus on learners who need support instead of manually tracking everyone. |
| BO-005 | Provide organization-level visibility | Organization managers can view class, course, learner, assignment, and engagement status. |
| BO-006 | Support scalable LMS operation | The system can grow from simple course/class operations to engagement/reporting and future features. |

## 3. Business Problems

| ID | Problem | Expected LMS Response |
|---|---|---|
| BP-001 | Learning content and class operation are often mixed | Separate course content from classroom operation. |
| BP-002 | Teachers cannot manually monitor all learner activity | Provide dashboards, check-ins, reminders, and attention lists. |
| BP-003 | Learners may lose learning rhythm | Provide next actions, reminders, feedback, and progress visibility. |
| BP-004 | Organizations lack visibility across classes | Provide organization dashboard and reports. |
| BP-005 | Permission boundaries can be unclear | Separate organization permissions from classroom positions. |
| BP-006 | Reusing course content across classes is difficult | Support published course revisions attached to classrooms. |

## 4. Stakeholders

| Stakeholder | Interest |
|---|---|
| Business Owner | LMS product quality, feature scope, market fit |
| Product Owner | Requirement clarity, roadmap, user value |
| Engineering | Architecture, database, API, implementation clarity |
| QA | Testability, acceptance criteria, regression scope |
| Security Reviewer | Authorization, learner data privacy, invitation safety |
| Operations | Deployment, queue, scheduler, storage, troubleshooting |
| Organization Admin | Organization content and classroom oversight |
| Teacher / Class Operator | Class management, learner support, grading |
| Learner | Clear learning journey, feedback, progress |

## 5. Business Process Overview

### 5.1 Organization Content Process

```text
Organization user
  -> create course
  -> create modules and lessons
  -> create quizzes / question bank
  -> attach media
  -> publish course revision
  -> make content available for classroom use
```

### 5.2 Classroom Operation Process

```text
Organization user
  -> create classroom
  -> assign classroom positions
  -> invite learners
  -> attach published course revision
  -> create assignments
  -> track submissions
  -> grade and return feedback
  -> monitor class dashboard
```

### 5.3 Learner Process

```text
Learner
  -> register/login or accept invite
  -> join classroom
  -> view learner dashboard
  -> follow course/lesson path
  -> complete quizzes/tasks
  -> submit assignments
  -> receive feedback
  -> track progress
```

### 5.4 Reporting Process

```text
Teacher / Class Operator
  -> open class dashboard
  -> review progress, submissions, engagement
  -> identify learners needing support
  -> take action

Organization Manager
  -> open organization dashboard
  -> compare classes/courses
  -> review learner and engagement metrics
  -> improve learning operation
```

## 6. Business Requirements

### 6.1 Organization Content Management

| ID | Requirement | Priority |
|---|---|---|
| BR-CONTENT-001 | Organization users with permission can create and manage courses. | Must |
| BR-CONTENT-002 | Courses can contain modules and lessons. | Must |
| BR-CONTENT-003 | Lessons can support multiple content types. | Must |
| BR-CONTENT-004 | Organization users can manage reusable quizzes. | Must |
| BR-CONTENT-005 | Organization users can manage reusable question bank questions. | Must |
| BR-CONTENT-006 | Organization users can manage learning media assets. | Must |
| BR-CONTENT-007 | Courses can be published as stable revisions. | Must |

### 6.2 Classroom Management

| ID | Requirement | Priority |
|---|---|---|
| BR-CLASS-001 | Organization users with permission can create classrooms. | Must |
| BR-CLASS-002 | Classrooms can contain members with positions. | Must |
| BR-CLASS-003 | Learners can join by invitation. | Must |
| BR-CLASS-004 | Learners can register before accepting an invitation. | Must |
| BR-CLASS-005 | A learner can join classes from multiple organizations. | Must |
| BR-CLASS-006 | A classroom can attach published course revisions. | Must |

### 6.3 Assignment and Gradebook

| ID | Requirement | Priority |
|---|---|---|
| BR-ASSIGN-001 | Teachers/class operators can create assignments in a classroom. | Must |
| BR-ASSIGN-002 | Assignments can reference course/lesson/quiz/manual/external sources. | Must |
| BR-SUBMIT-001 | Learners can submit assignments. | Must |
| BR-GRADE-001 | Teachers/class operators can review submissions. | Must |
| BR-GRADE-002 | Gradebook owns official score, status, and feedback. | Must |
| BR-GRADE-003 | Learners cannot self-assign grades or pass/fail status. | Must |

### 6.4 Learner Experience

| ID | Requirement | Priority |
|---|---|---|
| BR-LEARN-001 | Learners can view their dashboard. | Must |
| BR-LEARN-002 | Learners can view joined classes. | Must |
| BR-LEARN-003 | Learners can access classroom curriculum. | Must |
| BR-LEARN-004 | Learners can view assigned work. | Must |
| BR-LEARN-005 | Learners can view grades and feedback according to visibility policy. | Must |
| BR-LEARN-006 | Learners can see next actions. | Should |

### 6.5 Engagement and Reporting

| ID | Requirement | Priority |
|---|---|---|
| BR-ENGAGE-001 | System supports learner check-ins. | Should |
| BR-ENGAGE-002 | System supports reminders. | Should |
| BR-ENGAGE-003 | System tracks participation signals. | Should |
| BR-REPORT-001 | Teachers can view class dashboard. | Must |
| BR-REPORT-002 | Organizations can view organization dashboard. | Must |
| BR-REPORT-003 | Reports can filter by class, course, learner, and time range. | Should |

## 7. Business Rules

| ID | Rule |
|---|---|
| BRULE-001 | Organization content can be managed only by users with matching organization context and permission. |
| BRULE-002 | Classroom operation can be performed only by valid classroom members/positions or organization-authorized users. |
| BRULE-003 | Learners may participate in classes from multiple organizations. |
| BRULE-004 | Course content must not directly own gradebook/submission data. |
| BRULE-005 | Classroom should consume published course revisions, not mutable drafts. |
| BRULE-006 | Learners cannot modify official grades or feedback. |
| BRULE-007 | UI visibility is not security; backend must enforce all sensitive actions. |

## 8. MVP Business Scope

MVP should focus on:

- Content authoring.
- Basic quiz, question bank, and media support needed by lessons and assignments.
- Classroom operation.
- Assignment/submission/gradebook.
- Learner dashboard/runtime.
- Teacher dashboard.

MVP conditional scope:

- Engagement check-ins, reminders, and participation tracking.
- Organization-wide dashboard/reporting.
- Rubric scoring.
- Advanced question taxonomy/import and full media management.

## 9. Phase-Later Business Scope

- Exam campaign.
- Learning path.
- Certificate.
- Gamification.
- Community/discussion.
- External integrations.
- AI as optional supporting layer.

## 10. Business Acceptance Criteria

- Product owner can map every business objective to one or more features.
- Learner and organization value are both represented.
- Classroom operation is clear.
- Reporting needs are clear.
- Business rules are testable.
