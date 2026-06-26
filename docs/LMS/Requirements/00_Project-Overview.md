# 00_Project-Overview.md - LMS Rebuild Project Overview

Project: LMS Rebuild  
Document Type: Project Overview  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document provides the high-level project overview for rebuilding the LMS module from scratch.

It explains the project background, product vision, actor model, scope, non-scope, MVP boundary, roadmap, success criteria, and major risks.

## 2. Background

The LMS module will be rebuilt as a greenfield Laravel/Inertia React module.

The previous business logic, database schema, and codebase are not migration targets. They may be used only as reference material for understanding historical domain concepts.

The new LMS must be designed around production-ready domain boundaries:

- Organization-owned content.
- Classroom-based learning operation.
- Learner runtime and progress.
- Assignment, submission, gradebook, and feedback.
- Engagement and learning support.
- Teacher and organization dashboards.

## 3. Product Vision

The LMS should help organizations deliver structured learning programs and monitor learner progress effectively.

The system should not only store learning content. It should also guide learners through their learning journey, help teachers focus on learners who need support, and help organizations evaluate class and course effectiveness.

## 4. Core Platform Assumptions

The following capabilities are already provided by the existing Core platform:

- User management.
- Authentication and sessions.
- Companies / organizations.
- `users.company_id` as default or primary organization context.
- Global role and permission framework.
- Base Laravel source structure.
- Base Inertia React source structure.
- Shared layout/navigation shell.
- Common UI conventions.
- Shared audit, notification, queue/job, and storage infrastructure if available.

LMS must reuse these capabilities and must not create duplicate Core concepts.

## 5. Primary Actors

| Actor | Description | Main Concern |
|---|---|---|
| Super Admin | Platform-level administrator | Cross-company control and platform oversight |
| Company Admin | Organization administrator | Manage organization LMS data and roles |
| Manager | Organization-side manager | Manage classes, reports, and operations depending on permission |
| Staff | Organization-side staff | Operational support depending on permission |
| Content Manager | Content owner | Courses, lessons, quizzes, question bank, media |
| Teacher / Class Operator | Person responsible in a classroom | Class operation, assignments, grading, feedback |
| Assistant / Supervisor | Classroom support position | Support learners and class operation |
| Learner | Student / customer | Learn, submit, view feedback and progress |
| Guest | User without management permission | Register, login, accept invitation |

## 6. Scope

### 6.1 In Scope

- Course authoring.
- Course modules and lessons.
- Lesson content types.
- Quiz management.
- Question bank.
- Media library.
- Classroom management.
- Classroom members and positions.
- Classroom invitations.
- Classroom course attachment.
- Assignments.
- Submissions.
- Gradebook and feedback.
- Learner dashboard and learning journey.
- Learner progress tracking.
- Engagement and learning support.
- Teacher dashboard.
- Organization dashboard and reporting.
- LMS security and permission behavior.
- LMS operation runbook and tests.

### 6.2 Out of Scope

- Core user/company/auth redesign.
- Global role/permission engine redesign.
- Payment, billing, subscription, ecommerce.
- AI assistant, AI grading, embeddings, RAG.
- SCORM/LTI integrations.
- Public community/social network.
- Gamification for MVP.
- Full exam campaign for MVP.
- Learning path engine for MVP.

## 7. High-Level Domain Principles

### 7.1 Course and Classroom Are Different

Course is reusable learning content. Classroom is the operational learning environment where members, assignments, submissions, grades, and feedback exist.

### 7.2 Organization Owns Content

Courses, lessons, quizzes, question bank questions, and media are organization-owned learning assets.

### 7.3 Classroom Owns Learning Operation

Members, class positions, curriculum attachment, assignments, submissions, gradebook, and class reports are classroom operation data.

### 7.4 Learner Participation Is Class-Based

A learner may join classes from multiple organizations. Therefore, learner participation is represented by classroom membership records, not only by `users.company_id`.

### 7.5 Engagement Is First-Class

Engagement and learning support should be part of LMS planning, not an afterthought.

## 8. MVP Definition

The baseline MVP includes:

1. Organization content management:
   - Courses.
   - Modules.
   - Lessons.
   - Basic quizzes.
   - Basic question bank.
   - Media upload/select support.

2. Classroom operation:
   - Classrooms.
   - Classroom members.
   - Classroom positions.
   - Invitations.
   - Classroom course attachment.

3. Assignment and learning operation:
   - Assignments.
   - Submissions.
   - Manual grading.
   - Feedback.

4. Learner runtime:
   - Learner dashboard.
   - My classes.
   - Course/lesson runtime.
   - My assignments.
   - My grades/feedback.

5. Reporting:
   - Teacher dashboard.

Conditional MVP scope requires explicit Product / Engineering approval before implementation tickets are created:

- Full question taxonomy and question import.
- Full media library management and advanced usage tracking.
- Rubric scoring.
- Check-ins, reminders, participation tracking, and engagement-specific attention lists.
- Organization-wide reporting dashboard and exports.

## 9. Phase Roadmap

| Phase | Name | Main Deliverables |
|---:|---|---|
| Phase 0 | Documentation Foundation | PLAN, ADR Batch 1, Overview, BRD, SRS, Permission Matrix |
| Phase 1 | Architecture and Data Design | Architecture, ERD, API/Inertia Contract, Security Design |
| Phase 2 | Screen and Flow Design | UI Sitemap, Wireframe Batch 0-5, initial WBS |
| Phase 3 | LMS Core MVP | Course, lesson, basic quiz, basic question bank, media upload/select, classroom |
| Phase 4 | Learning Operation | Assignment, submission, gradebook, learner runtime |
| Phase 5 | Reporting and Conditional Engagement | Teacher dashboard, optional check-in, reminder, organization reports |
| Phase 6 | Hardening | Tests, security review, deployment, runbook |

## 10. Success Criteria

The rebuild is successful when:

- LMS data is cleanly separated from Core.
- Course and classroom are not mixed.
- Learners can participate in multiple classes from multiple organizations.
- Organization roles manage content/data.
- Classroom positions manage classroom operations.
- Learners have a clear dashboard and learning journey.
- Teachers can identify learners needing attention.
- Organizations can monitor all classes and courses.
- Authorization is enforced in backend, not only in UI.
- Requirements, ADR, ERD, API, WBS, and wireframes are traceable.

## 11. Major Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Mixing course and classroom | Data and permissions become unclear | ADR-004 and ERD review |
| Treating teacher as global content manager | Permission escalation | Permission Matrix and policy tests |
| Learner multi-organization access not designed | Data leakage or blocked learners | Classroom membership model |
| Dashboard data scope unclear | Wrong reports | Reporting ADR and dashboard design |
| Engagement added too late | Poor learner experience | Engagement design document early |
| Overbuilding exam/path/gamification | MVP delay | Explicitly defer phase-later modules |

## 12. Open Questions

1. Should learners self-enroll in public courses in MVP?
2. Should classroom positions be fixed or organization-configurable?
3. Should rubric grading be MVP?
4. Should submissions support file upload in MVP?
5. Should reminders support email, in-app only, or both?
6. Should organization dashboard metrics be real-time or summarized?
