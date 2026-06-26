# 11_Security-Design.md - LMS Security Design

Project: LMS Rebuild  
Document Type: Security Design  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines security requirements and design for LMS-specific behavior.

## 2. Security Principles

- Backend authorization is mandatory.
- UI hiding is not security.
- Company scope must be enforced for organization-owned resources.
- Classroom membership must be enforced for classroom participation.
- Learners must not access other learners' private data.
- Invitation tokens must be secure.
- Grade and feedback data must be protected.
- Media files must not be publicly exposed unless explicitly allowed.

## 3. Authorization Layers

### 3.1 Organization Resource Authorization

```text
authenticated
AND users.company_id == resource.company_id
AND organization permission allows action
```

Applies to:

- Courses.
- Lessons.
- Quizzes.
- Question bank.
- Media library.
- Classroom creation/configuration.
- Organization reports.

### 3.2 Classroom Operation Authorization

```text
authenticated
AND active classroom membership OR organization permission
AND position/action policy allows action
```

Applies to:

- Classroom view.
- Member list.
- Assignment operation.
- Submission review.
- Gradebook.
- Class dashboard.

### 3.3 Learner Authorization

```text
authenticated
AND user owns learner data
OR active membership allows view
```

Applies to:

- Own dashboard.
- Own assignment submission.
- Own grades/feedback.
- Own notes/bookmarks.

## 4. Invitation Security

Requirements:

- Store token hash, not raw token.
- Token must expire.
- Token must support revocation.
- Token must be single-use or replay-safe.
- Invitation status must be tracked.
- Acceptance should validate invitation state.
- Acceptance user email must match invitation email after lowercase/trim normalization.

Suggested token statuses:

```text
pending
accepted
expired
revoked
```

## 5. Media/File Security

- Store media in private storage unless explicitly public.
- Generate temporary signed URLs or proxy through backend.
- Validate MIME type and extension.
- Limit file size.
- Avoid exposing storage path.
- Check permission on every media access.

## 6. Grade and Feedback Security

Rules:

- Learners cannot set score/pass/fail/official feedback.
- Learners can view their own grades only when visible by policy.
- Teachers can view/grade only allowed classes unless organization permission grants broader scope.
- Grade changes should be auditable.

## 7. Report Security

- Reports must be scoped by company and permission.
- Teacher reports must be scoped to assigned/allowed classes.
- Learner data export should require elevated permission.
- Report exports should be audited.
- Avoid leaking data through counts where user has no permission.

## 8. Direct URL Access

| Scenario | Behavior |
|---|---|
| Not authenticated | Redirect login |
| Authenticated but no permission | 403 or 404 according to policy |
| Resource from another company | 403 or 404 |
| Learner not in classroom | 403 |
| Expired invitation | Show invitation expired state |
| Closed assignment | Show assignment closed state |

## 9. Validation and Mass Assignment

- Use request validation classes.
- Do not mass assign sensitive fields.
- Do not trust client-provided `company_id`, `created_by`, `graded_by`.
- Derive sensitive ownership fields server-side.
- Validate enum values server-side.
- Re-check permissions during form submission.

## 10. Audit Events

Recommended audit events:

```text
lms.course.published
lms.course.archived
lms.classroom.created
lms.classroom.archived
lms.classroom.member.invited
lms.classroom.member.joined
lms.classroom.member.position_updated
lms.assignment.published
lms.submission.submitted
lms.submission.reviewed
lms.feedback.returned
lms.report.exported
lms.media.downloaded
```

## 11. Security Test Requirements

- Cross-company course access denied.
- Cross-company classroom access denied unless valid classroom membership.
- Learner can join multiple organizations by classroom membership.
- Learner cannot view another learner's submission.
- Learner cannot set grade.
- Teacher cannot manage content without organization permission.
- Expired invitation cannot be accepted.
- Revoked invitation cannot be accepted.
- Media direct URL access is protected.
