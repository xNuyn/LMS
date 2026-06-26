# 18_Lifecycle-State-Design.md - LMS Lifecycle State Design

Project: LMS Rebuild
Document Type: Lifecycle / State Transition Design
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document defines lifecycle states and allowed transitions for LMS domain objects.

Enums in migrations, policies, UI badges, filters, and tests must follow this document after approval.

## 2. Content Authoring Lifecycle

Applies to `lms_courses`, `lms_course_modules`, `lms_lessons`, `lms_question_bank_questions`, and `lms_quizzes`.

```text
draft -> published
draft -> archived
published -> archived
```

Denied / conditional transitions:

- `published -> draft` is denied; create a new draft/editing revision instead.
- `archived -> draft` and `archived -> published` are denied in MVP unless an explicit restore workflow is implemented later.

Rules:

- Draft content can be edited.
- Publishing validates content and creates the required immutable version/snapshot where the table supports versioning.
- Published content can still receive new draft edits only through a new revision/version workflow.
- Archived content is read-only and hidden from normal operation.

## 3. Course Revision Lifecycle

States:

```text
active -> superseded
active -> archived
superseded -> archived
```

Rules:

- A classroom attaches to a published active revision.
- Superseded revisions remain readable by classrooms already using them.
- Revision snapshots are immutable.

## 4. Question / Quiz Version Lifecycle

Version rows in `lms_question_versions` and `lms_quiz_versions` are immutable snapshots.

Allowed operations:

- Create a new version when a publish/version action succeeds.
- Read historical versions for audit, preview, and runtime snapshot references.

Denied operations:

- Updating snapshot contents after creation is denied.
- Deleting a version referenced by a quiz item, lesson binding, attempt, or classroom runtime snapshot is denied.

## 5. Classroom Lifecycle

States:

```text
draft -> active -> closed -> archived
active -> archived
```

Denied / conditional transitions:

- `closed -> active` is conditional and requires an authorized reopen workflow.
- `archived -> active` and `archived -> closed` are denied in MVP unless a restore workflow is accepted later.

Rules:

- Draft classrooms may be configured but should not expose learner runtime.
- Active classrooms allow membership, curriculum, assignments, and learning.
- Closed classrooms are read-only for learners unless policy allows review.
- Archived classrooms are hidden from normal operation.

## 6. Membership Lifecycle

States:

```text
invited -> active -> suspended -> active
active -> left
active -> removed
```

Denied / conditional transitions:

- `left -> active` and `removed -> active` are denied; create a new membership row or invitation according to policy.
- `suspended -> removed` is allowed for administrative cleanup.
- `invited -> removed` is allowed when an invitation-backed membership is explicitly cancelled before activation.

Rules:

- Only `active` membership grants runtime access.
- `suspended`, `left`, and `removed` memberships do not grant learning or operation access.
- Duplicate active membership for the same classroom and user is blocked.

## 7. Invitation Lifecycle

States:

```text
pending -> accepted
pending -> expired
pending -> revoked
```

Denied transitions:

- `accepted -> pending`, `expired -> pending`, and `revoked -> pending` are denied.
- `accepted -> revoked` and `accepted -> expired` are denied; accepted tokens are historical records.

Rules:

- Expired and revoked tokens cannot be accepted.
- Accepted tokens cannot be reused.
- Token hashes are stored at rest; raw tokens are only shown in generated links.

## 8. Classroom Course Lifecycle

States:

```text
active -> closed
active -> archived
closed -> archived
```

Denied / conditional transitions:

- `closed -> active` is conditional and requires authorized reopen.
- `archived -> active` and `archived -> closed` are denied in MVP unless restore is accepted later.

Rules:

- Active classroom courses are visible according to availability and membership rules.
- Closed classroom courses remain readable for history/progress review when policy allows.
- Archived classroom courses are hidden from normal classroom runtime.

## 9. Assignment Lifecycle

States:

```text
draft -> published -> closed -> archived
published -> archived
closed -> archived
```

Denied / conditional transitions:

- `closed -> published` is conditional and requires authorized reopen.
- `archived -> published` and `archived -> closed` are denied in MVP unless restore is accepted later.

Rules:

- Draft assignments are not visible to students.
- Published assignments are visible according to recipient and availability rules.
- Closed assignments block new submissions unless late/resubmission policy allows.

## 10. Submission Lifecycle

States:

```text
draft -> submitted -> returned
submitted -> late
returned -> resubmitted
draft -> cancelled
submitted -> cancelled
```

Denied / conditional transitions:

- `returned -> submitted` is denied; use `returned -> resubmitted` for learner revision.
- `late -> returned` is allowed after review; `late -> submitted` is denied.
- Cancellation is system/admin controlled and must not delete historical submission data.

Rules:

- Draft submissions are visible only to the learner and authorized staff.
- Submitted and late submissions are reviewable by authorized graders.
- Returned submissions expose feedback to learners.
- Resubmission requires a returned/needs-revision grade policy.

## 11. Grade Lifecycle

States:

```text
pending -> graded -> returned
graded -> needs_revision
needs_revision -> returned
```

Denied / conditional transitions:

- `returned -> pending` is denied; create an audited grade revision/update instead.
- Learner mutation of any grade state is denied.

Rules:

- Learners cannot create or mutate official grades.
- Feedback is learner-visible only after return/publish policy.
- Grade changes after return require audit logging.

## 12. Enrollment Lifecycle

States:

```text
active -> completed
active -> cancelled
active -> withdrawn
```

Denied / conditional transitions:

- `completed -> active` is conditional and requires an authorized reset/reopen workflow.
- `cancelled -> active` and `withdrawn -> active` are denied in MVP; create a new enrollment if policy allows re-enrollment.

Rules:

- Active enrollments allow runtime access when classroom membership and content availability also pass.
- Completed enrollments keep progress history readable.
- Cancelled/withdrawn enrollments deny runtime access.

## 13. Lesson Attempt Lifecycle

States:

```text
started -> completed
started -> cancelled
```

Denied / conditional transitions:

- `completed -> started` is denied; create a new attempt if a future retake policy requires it.
- `cancelled -> completed` is denied.

Rules:

- Started attempts track resume/progress data.
- Completed attempts have `completed_at >= started_at`.
- Cancelled attempts are ignored for completion but retained for audit/debugging.

## 14. Progress Lifecycle

States:

```text
not_started -> in_progress -> completed
```

Denied / conditional transitions:

- `completed -> in_progress` is conditional and requires an accepted content reset policy.
- `completed -> not_started` is denied in MVP.

Rules:

- Progress is scoped by learner, course, classroom, and classroom course where applicable.
- Classroom context must be preserved for multi-organization learners.

## 15. Acceptance Criteria

- Every enum in ERD maps to this document.
- Every state transition has a policy and test.
- UI disabled states use the same lifecycle rules as backend policies.
- Any reopen, restore, cancellation, or reset workflow is explicitly accepted before implementation.
