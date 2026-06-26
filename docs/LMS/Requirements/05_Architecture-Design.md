# 05_Architecture-Design.md - LMS Architecture Design

Project: LMS Rebuild  
Document Type: Architecture Design  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines the LMS architecture within the existing Laravel/Inertia platform.

It focuses on module boundary, domain structure, route organization, authorization, data ownership, events, notifications, and integration with Core platform services.

## 2. Architecture Scope

In scope:

- LMS module architecture.
- Backend domain organization.
- Frontend page/component organization.
- Route grouping.
- Policy strategy.
- Data ownership.
- Integration with Core users/companies/permissions.
- Event and notification boundaries.
- Audit integration.

Out of scope:

- Redesigning Core.
- Redesigning auth/session.
- AI/RAG architecture.
- Payment/billing architecture.

## 3. Context View

```text
+--------------------------+
| Core Platform            |
|--------------------------|
| Users                    |
| Companies                |
| Auth / Session           |
| Global Role / Permission |
| Layout / Navigation      |
| Audit / Notification     |
+------------+-------------+
             |
             v
+--------------------------+
| LMS Module               |
|--------------------------|
| Course / Lesson          |
| Quiz / Question Bank     |
| Media Library            |
| Classroom                |
| Assignment / Submission  |
| Gradebook / Feedback     |
| Learner Runtime          |
| Engagement / Reporting   |
+--------------------------+
```

## 4. Backend Module Structure

Suggested structure:

```text
modules/lms/
├── app/
│   ├── Actions/
│   ├── Data/
│   ├── Enums/
│   ├── Events/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   └── Support/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── routes/
│   └── web.php
└── tests/
    ├── Feature/
    └── Unit/
```

Exact structure must follow the already established source base convention.

## 5. Frontend Module Structure

Suggested structure:

```text
resources/js/modules/lms/
├── pages/
│   ├── dashboard/
│   ├── courses/
│   ├── lessons/
│   ├── quizzes/
│   ├── question-bank/
│   ├── media/
│   ├── classrooms/
│   ├── assignments/
│   ├── student/
│   ├── engagement/
│   └── reports/
├── components/
│   ├── common/
│   ├── course/
│   ├── classroom/
│   ├── assignment/
│   ├── student/
│   └── reports/
├── hooks/
├── types/
└── utils/
```

## 6. Route Organization

Suggested route prefix:

```text
/lms
```

Suggested route groups:

```text
/lms/dashboard
/lms/courses
/lms/quizzes
/lms/question-bank
/lms/media
/lms/classrooms
/lms/classrooms/{classroom}/members
/lms/classrooms/{classroom}/curriculum
/lms/classrooms/{classroom}/assignments
/lms/learner
/lms/engagement
/lms/reports
```

Route name prefix:

```text
lms.
```

## 7. Domain Ownership

| Domain | Owner | Notes |
|---|---|---|
| users | Core | LMS references user_id |
| companies | Core | LMS references company_id |
| global roles/permissions | Core | LMS consumes authorization result |
| courses | LMS | Organization-owned content |
| lessons | LMS | Course-owned learning units |
| quizzes | LMS | Reusable assessment content |
| question bank | LMS | Reusable question source |
| media | LMS | Learning asset library |
| classrooms | LMS | Organization-owned class operation |
| classroom members | LMS | Class-level membership and position |
| assignments | LMS | Classroom-owned tasks |
| submissions | LMS | Learner task submissions |
| gradebook | LMS | Official grading and feedback |
| engagement | LMS | Learning support signals |
| reports | LMS | LMS metrics and dashboards |

## 8. Authorization Flow

### 8.1 Organization Content Authorization

```text
Request
  -> authenticated?
  -> resource.company_id matches user organization context?
  -> organization permission allows action?
  -> resource status allows action?
  -> allow / deny
```

### 8.2 Classroom Operation Authorization

```text
Request
  -> authenticated?
  -> classroom exists?
  -> user has organization permission OR active classroom membership?
  -> classroom position allows action?
  -> resource state allows action?
  -> allow / deny
```

## 9. Data Flow Examples

### 9.1 Course Publish Flow

```text
Edit course draft
  -> validate content
  -> publish
  -> create course revision
  -> emit lms.course.published
  -> course revision available for classroom attachment
```

### 9.2 Classroom Invite Flow

```text
Create invite
  -> generate token
  -> send notification/email
  -> learner opens link
  -> login/register
  -> accept token
  -> create classroom membership
```

### 9.3 Assignment Feedback Flow

```text
Teacher creates assignment
  -> learner submits
  -> teacher reviews submission
  -> teacher records grade/feedback
  -> teacher returns feedback
  -> learner views feedback
```

## 10. Event Strategy

Potential LMS domain events:

```text
lms.course.published
lms.classroom.created
lms.classroom.member.invited
lms.classroom.member.joined
lms.assignment.published
lms.assignment.submitted
lms.assignment.reviewed
lms.assignment.feedback_returned
lms.checkin.created
lms.reminder.sent
```

Event handlers may integrate with:

- Notification.
- Audit.
- Dashboard summary refresh.
- Engagement summary update.

## 11. Acceptance Criteria

- LMS does not duplicate Core user/company/role logic.
- LMS route prefix and name prefix are consistent.
- LMS policies enforce organization and classroom authorization.
- LMS domain events are documented.
- Data ownership is clear.
- Architecture supports later ERD/API/wireframe work.
