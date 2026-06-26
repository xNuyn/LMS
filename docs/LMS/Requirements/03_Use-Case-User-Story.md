# 03_Use-Case-User-Story.md - LMS Use Cases and User Stories

Project: LMS Rebuild  
Document Type: Use Case and User Story Specification  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines use cases and user stories for the LMS rebuild.

It is written from the perspective of actors using the system.

## 2. Actor Summary

| Actor | Description |
|---|---|
| Company Admin | Manages organization LMS data and permissions |
| Manager | Oversees classes, reports, and operations |
| Content Manager | Creates and maintains learning content |
| Teacher / Class Operator | Operates classroom activities and supports learners |
| Assistant / Supervisor | Supports classroom operation |
| Learner | Learns, submits, receives feedback |
| Guest | Registers, logs in, accepts invitation |
| Super Admin | Platform-wide oversight |

## 3. User Story Format

```text
As a <actor>,
I want to <goal>,
so that <business value>.
```

Each story should have:

- ID.
- Actor.
- Story.
- Preconditions.
- Main flow.
- Alternative flow.
- Acceptance criteria.
- Related requirements.
- Priority.

## 4. Course and Content Stories

### US-COURSE-001 - Create Course

| Field | Value |
|---|---|
| Actor | Content Manager |
| Priority | Must |
| Related FR | FR-COURSE-001 |

Story:

```text
As a Content Manager,
I want to create a course,
so that my organization can prepare reusable learning content.
```

Acceptance criteria:

- User must have organization permission.
- Course is created under the user's organization scope.
- Course starts as draft.
- Unauthorized users cannot create courses.

### US-COURSE-002 - Publish Course Revision

Acceptance criteria:

- Course can be published only if required content is valid.
- Publishing creates a stable revision.
- Classroom can attach published revision.
- Later edits do not automatically mutate existing classroom curriculum.

### US-LESSON-001 - Create Lesson

Acceptance criteria:

- Lesson belongs to a course module.
- Lesson has a valid type.
- Lesson is ordered within module.
- Required fields are validated by type.

## 5. Quiz and Question Bank Stories

### US-QUIZ-001 - Create Quiz

Acceptance criteria:

- Quiz belongs to organization.
- Quiz can reference question bank questions.
- Quiz settings are validated.
- Unauthorized users cannot manage quiz.

### US-QBANK-001 - Create Question

Acceptance criteria:

- Question belongs to organization.
- Question type determines required fields.
- Question can be reused in quizzes.
- Question metadata supports filtering.

## 6. Classroom Stories

### US-CLASS-001 - Create Classroom

Story:

```text
As a Manager,
I want to create a classroom,
so that my organization can run learning activities for a group of learners.
```

Acceptance criteria:

- User must have classroom creation permission.
- Classroom belongs to organization.
- Classroom has status and basic metadata.
- Unauthorized users cannot create classroom.

### US-MEMBER-001 - Invite Learner

Acceptance criteria:

- Invitation is created with email and token.
- Invitation can expire or be revoked.
- Learner can register before accepting invitation.
- Acceptance creates classroom membership.
- Duplicate active membership is prevented.

### US-MEMBER-002 - Assign Classroom Position

Acceptance criteria:

- Classroom position is independent from organization role.
- Position controls classroom-level behavior.
- Position changes are authorization-protected.

## 7. Classroom Curriculum Stories

### US-CURR-001 - Attach Course to Classroom

Acceptance criteria:

- Only published course revisions can be attached.
- Attached course preserves revision/snapshot.
- Curriculum can be ordered.
- Learners see curriculum according to classroom access.

## 8. Assignment and Gradebook Stories

### US-ASSIGN-001 - Create Assignment

Acceptance criteria:

- Assignment belongs to classroom.
- Assignment has source type.
- Assignment can have due date.
- Assignment can be published.
- Learners can see published assignment.

### US-SUBMIT-001 - Submit Assignment

Acceptance criteria:

- Learner must be active classroom member.
- Submission is linked to assignment and learner.
- Submission status changes correctly.
- Late submission follows late policy.

### US-GRADE-001 - Grade Submission

Acceptance criteria:

- Authorized user can review submission.
- Score and feedback are stored in grade/review data.
- Learner cannot set official grade.
- Feedback visibility follows return policy.

## 9. Learner Experience Stories

### US-LEARN-001 - View Learner Dashboard

Acceptance criteria:

- Learner sees joined classes.
- Learner sees assignments and next actions.
- Learner sees progress summary.
- Learner sees recent feedback when available.

### US-LEARN-002 - Learn Lesson

Acceptance criteria:

- Learner can access lesson if allowed by classroom/course context.
- Lesson attempt is tracked.
- Completion updates progress.
- Unauthorized access is blocked.

## 10. Engagement Stories

### US-ENGAGE-001 - Complete Check-in

Acceptance criteria:

- Learner sees available check-in.
- Response is recorded.
- Teacher can view summary.
- Data is scoped to classroom/company.

### US-ENGAGE-002 - Receive Reminder

Acceptance criteria:

- Reminder is triggered by rule or manual action.
- Reminder content is clear.
- Reminder history is visible to authorized users.

## 11. Reporting Stories

### US-REPORT-001 - View Teacher Dashboard

Acceptance criteria:

- Teacher sees only allowed class data.
- Dashboard shows progress, assignments, submissions, engagement.
- Attention list highlights learners needing support.

### US-REPORT-002 - View Organization Dashboard

Acceptance criteria:

- Organization dashboard is scoped by company and permission.
- User can filter by class, course, learner, date range.
- Metrics are consistent with report definitions.

## 12. Guest / Invitation Stories

### US-INVITE-001 - Register then Accept Invitation

Acceptance criteria:

- Guest opens invitation link.
- If not logged in, user is redirected to login/register.
- Token context is preserved.
- After registration/login, user can accept invitation.
- Membership is created if invitation is valid.
