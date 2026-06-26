# Wireframe - Batch 11

Project: LMS Rebuild  
Document Type: Functional Wireframe Specification  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19  
Scope: Student Assignment / Feedback / Progress

---

## Batch Overview

This batch defines functional wireframes for **Student Assignment / Feedback / Progress**.

These are not pixel-perfect UI designs. They define functional behavior, actor context, route/parent screen, access/permission, LMS context, fields, actions, UI states, backend props, validation rules, business rules, acceptance criteria, and FE notes.

All screens must remain traceable to ADR, SRS, ERD, API/Inertia Contract, UI Sitemap, WBS, and test cases.

---

## Batch Wireframe List

| Wireframe ID | Screen |
|---|---|
| `WF-LMS-STUDENT-ASSIGN-001` | My Assignments |
| `WF-LMS-STUDENT-ASSIGN-002` | Assignment Detail for Student |
| `WF-LMS-STUDENT-ASSIGN-003` | Save Draft Submission |
| `WF-LMS-STUDENT-ASSIGN-004` | Submit Assignment |
| `WF-LMS-STUDENT-ASSIGN-005` | Submission Confirmation |
| `WF-LMS-STUDENT-ASSIGN-006` | Submission Detail |
| `WF-LMS-STUDENT-ASSIGN-007` | Resubmission Flow |
| `WF-LMS-STUDENT-ASSIGN-008` | Assignment Closed / Deadline Passed |
| `WF-LMS-STUDENT-ASSIGN-009` | Submission History |
| `WF-LMS-STUDENT-FEEDBACK-001` | My Grades / Feedback |
| `WF-LMS-STUDENT-FEEDBACK-002` | Feedback Detail |
| `WF-LMS-STUDENT-FEEDBACK-003` | Rubric Result View |
| `WF-LMS-STUDENT-FEEDBACK-004` | Returned for Revision |
| `WF-LMS-STUDENT-FEEDBACK-005` | Feedback Read Confirmation |
| `WF-LMS-STUDENT-PROGRESS-001` | My Progress Overview |
| `WF-LMS-STUDENT-PROGRESS-002` | Progress by Class |
| `WF-LMS-STUDENT-PROGRESS-003` | Progress by Course |
| `WF-LMS-STUDENT-PROGRESS-004` | Learning Activity History |

---

---

## WF-LMS-STUDENT-ASSIGN-001 - My Assignments

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **My Assignments**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/myassignments.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-001`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| My Assignments                                                                |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN001Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-002 - Assignment Detail for Student

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Assignment Detail for Student**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/assignmentdetailforstudent.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-002`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Assignment Detail for Student                                                 |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN002Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-003 - Save Draft Submission

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Save Draft Submission**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/savedraftsubmission.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-003`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Save Draft Submission                                                         |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN003Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-004 - Submit Assignment

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Submit Assignment**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/submitassignment.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-004`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Submit Assignment                                                             |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN004Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-005 - Submission Confirmation

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Submission Confirmation**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/submissionconfirmation.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-005`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Submission Confirmation                                                       |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN005Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-006 - Submission Detail

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Submission Detail**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/submissiondetail.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-006`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Submission Detail                                                             |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN006Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-007 - Resubmission Flow

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Resubmission Flow**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/resubmissionflow.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-007`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Resubmission Flow                                                             |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN007Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-008 - Assignment Closed / Deadline Passed

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Assignment Closed / Deadline Passed**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/assignmentcloseddeadlinepassed.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-008`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Assignment Closed / Deadline Passed                                           |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN008Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-ASSIGN-009 - Submission History

### 1. Purpose

Define student-side assignment, draft, submission, and resubmission behavior.

This screen is **Submission History**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentassign/submissionhistory.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-ASSIGN-009`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Submission History                                                            |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Assignment | Assignment title and instructions. |
| Due date/status | pending / due soon / overdue / closed. |
| Submission body/files | Draft or final submission content. |
| Submission state | draft / submitted / returned / resubmitted. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Save draft | Student clicks save draft | Student owns assignment context | Draft submission saved. |
| Submit | Student clicks submit | Assignment open and valid submission | Submission status becomes submitted/late. |
| Resubmit | Student clicks resubmit | Resubmission allowed | New submission version/state recorded. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTASSIGN009Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-FEEDBACK-001 - My Grades / Feedback

### 1. Purpose

Define student-side grade and feedback visibility behavior.

This screen is **My Grades / Feedback**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/feedback`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentfeedback/mygradesfeedback.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-FEEDBACK-001`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| My Grades / Feedback                                                          |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Grade | Visible only after return/publish policy. |
| Feedback | Teacher comments. |
| Rubric result | Criteria-level score if rubric exists. |
| Revision request | Instructions if returned for revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View feedback | Open feedback item | Student owns feedback | Feedback detail shown. |
| Mark as read | Open or click mark read | Student owns feedback | Read status updated. |
| Start revision | Click revise | Revision requested and assignment open | Student navigates to resubmission flow. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTFEEDBACK001Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-FEEDBACK-002 - Feedback Detail

### 1. Purpose

Define student-side grade and feedback visibility behavior.

This screen is **Feedback Detail**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/feedback`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentfeedback/feedbackdetail.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-FEEDBACK-002`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Feedback Detail                                                               |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Grade | Visible only after return/publish policy. |
| Feedback | Teacher comments. |
| Rubric result | Criteria-level score if rubric exists. |
| Revision request | Instructions if returned for revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View feedback | Open feedback item | Student owns feedback | Feedback detail shown. |
| Mark as read | Open or click mark read | Student owns feedback | Read status updated. |
| Start revision | Click revise | Revision requested and assignment open | Student navigates to resubmission flow. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTFEEDBACK002Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-FEEDBACK-003 - Rubric Result View

### 1. Purpose

Define student-side grade and feedback visibility behavior.

This screen is **Rubric Result View**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/feedback`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentfeedback/rubricresultview.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-FEEDBACK-003`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Rubric Result View                                                            |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Grade | Visible only after return/publish policy. |
| Feedback | Teacher comments. |
| Rubric result | Criteria-level score if rubric exists. |
| Revision request | Instructions if returned for revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View feedback | Open feedback item | Student owns feedback | Feedback detail shown. |
| Mark as read | Open or click mark read | Student owns feedback | Read status updated. |
| Start revision | Click revise | Revision requested and assignment open | Student navigates to resubmission flow. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTFEEDBACK003Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-FEEDBACK-004 - Returned for Revision

### 1. Purpose

Define student-side grade and feedback visibility behavior.

This screen is **Returned for Revision**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/feedback`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentfeedback/returnedforrevision.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-FEEDBACK-004`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Returned for Revision                                                         |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Grade | Visible only after return/publish policy. |
| Feedback | Teacher comments. |
| Rubric result | Criteria-level score if rubric exists. |
| Revision request | Instructions if returned for revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View feedback | Open feedback item | Student owns feedback | Feedback detail shown. |
| Mark as read | Open or click mark read | Student owns feedback | Read status updated. |
| Start revision | Click revise | Revision requested and assignment open | Student navigates to resubmission flow. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTFEEDBACK004Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-FEEDBACK-005 - Feedback Read Confirmation

### 1. Purpose

Define student-side grade and feedback visibility behavior.

This screen is **Feedback Read Confirmation**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/feedback`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentfeedback/feedbackreadconfirmation.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-FEEDBACK-005`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- assignment_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Feedback Read Confirmation                                                    |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Grade | Visible only after return/publish policy. |
| Feedback | Teacher comments. |
| Rubric result | Criteria-level score if rubric exists. |
| Revision request | Instructions if returned for revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View feedback | Open feedback item | Student owns feedback | Feedback detail shown. |
| Mark as read | Open or click mark read | Student owns feedback | Read status updated. |
| Start revision | Click revise | Revision requested and assignment open | Student navigates to resubmission flow. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTFEEDBACK005Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-PROGRESS-001 - My Progress Overview

### 1. Purpose

Define student-side progress and learning activity visibility behavior.

This screen is **My Progress Overview**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/progress`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentprogress/myprogressoverview.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-PROGRESS-001`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- course_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| My Progress Overview                                                          |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Class progress | Progress in a class. |
| Course progress | Progress by course. |
| Lesson completion | Completed/remaining lessons. |
| Activity history | Learning events timeline. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen/pattern | View permission or N/A | Content is displayed. |
| Back | Click back/close | N/A | Return to previous screen. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTPROGRESS001Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-PROGRESS-002 - Progress by Class

### 1. Purpose

Define student-side progress and learning activity visibility behavior.

This screen is **Progress by Class**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/progress`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentprogress/progressbyclass.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-PROGRESS-002`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- course_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Progress by Class                                                             |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Class progress | Progress in a class. |
| Course progress | Progress by course. |
| Lesson completion | Completed/remaining lessons. |
| Activity history | Learning events timeline. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen/pattern | View permission or N/A | Content is displayed. |
| Back | Click back/close | N/A | Return to previous screen. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTPROGRESS002Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-PROGRESS-003 - Progress by Course

### 1. Purpose

Define student-side progress and learning activity visibility behavior.

This screen is **Progress by Course**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/progress`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentprogress/progressbycourse.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-PROGRESS-003`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- course_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Progress by Course                                                            |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Class progress | Progress in a class. |
| Course progress | Progress by course. |
| Lesson completion | Completed/remaining lessons. |
| Activity history | Learning events timeline. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen/pattern | View permission or N/A | Content is displayed. |
| Back | Click back/close | N/A | Return to previous screen. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTPROGRESS003Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.

---

## WF-LMS-STUDENT-PROGRESS-004 - Learning Activity History

### 1. Purpose

Define student-side progress and learning activity visibility behavior.

This screen is **Learning Activity History**.

This wireframe is part of **Batch 11 - Student Assignment / Feedback / Progress**.

### 2. Actor / User Context

- Primary actor: Student / Learner
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/student/progress`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/studentprogress/learningactivityhistory.tsx`
- Screen ID reference: `SCR-LMS-STUDENT-PROGRESS-004`

### 4. Access / Permission

- Required access: Active student classroom membership, learner ownership, or valid invitation context.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- course_id
- learner_id
- source_context
```

### 6. Reference Docs

- `Requirements/02_SRS.md`
- `Requirements/03_Use-Case-User-Story.md`
- `Requirements/04_Permission-Matrix.md`
- `Requirements/06_ERD.md`
- `Requirements/07_API-Inertia-Contract.md`
- `Requirements/08_UI-Sitemap-Screen-List.md`
- `Requirements/15_WBS.md`
- Related ADRs under `ADR/`

### 7. Functional Layout

```text
+--------------------------------------------------------------------------------+
| Student Portal Header / Breadcrumb                                             |
+--------------------------------------------------------------------------------+
| Learning Activity History                                                     |
| Class / Course / Assignment / Progress context                                  |
+--------------------------------------------------------------------------------+
| Main Student Work Area                                                          |
| - learning content / assignment / feedback / progress                           |
| - next action and status                                                        |
+--------------------------------------------------------------------------------+
| Side Panel                                                                      |
| - due date / progress / reminders / help                                        |
+--------------------------------------------------------------------------------+
| Actions: Continue / Submit / Save Draft / Review Feedback / Back                |
+--------------------------------------------------------------------------------+

```

### 8. Main Blocks

- Page header / context header.
- Main functional area.
- Status or summary area.
- Action area.
- Empty, loading, error, and forbidden states.

### 9. Fields / Filters / Columns

| Field | Notes |
|---|---|
| Class progress | Progress in a class. |
| Course progress | Progress by course. |
| Lesson completion | Completed/remaining lessons. |
| Activity history | Learning events timeline. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen/pattern | View permission or N/A | Content is displayed. |
| Back | Click back/close | N/A | Return to previous screen. |


### 11. UI States

| State | Behavior |
|---|---|
| Default | Show screen with available actions and current context. |
| Loading | Show skeleton/loading state; prevent duplicate actions. |
| Empty | Explain why there is no data and show next action if allowed. |
| No search result | Show no-result text and reset-filter action. |
| Forbidden | Show safe 403 state without leaking resource details. |
| Error | Show safe error message and retry/back action. |
| Processing | Disable submit/action and show progress. |
| Success | Show toast and refresh/redirect appropriately. |
| Locked/Closed/Archived | Disable actions not allowed by lifecycle state. |

### 12. Permission Behavior

- Screen must not render data outside the allowed company/classroom/student scope.
- `can` props must control button visibility.
- Backend must validate permission again on submit.
- Direct URL access must return safe 403/404 behavior.
- Destructive actions require confirmation where applicable.

### 13. Business Rules

- Core user/company/auth/role systems are reused; LMS does not redesign Core.
- Organization role and classroom position are separate.
- Course content and classroom operation are separate.
- Student participation is based on classroom membership and can span multiple organizations.
- Student-facing screens must not expose organization management functions.
- Grade/feedback ownership belongs to authorized class operation, not student input.

### 14. Backend Props / Data Needed

```ts
type STUDENTPROGRESS004Props = {
  context: {
    companyId?: string | null;
    classroomId?: string | null;
    courseId?: string | null;
    lessonId?: string | null;
    quizId?: string | null;
    assignmentId?: string | null;
    learnerId?: string | null;
    invitationToken?: string | null;
    sourceContext?: string | null;
  };
  data: unknown;
  filters?: Record<string, unknown>;
  options?: Record<string, Array<{ label: string; value: string }>>;
  can: {
    view: boolean;
    create?: boolean;
    update?: boolean;
    delete?: boolean;
    manage?: boolean;
    submit?: boolean;
    grade?: boolean;
    export?: boolean;
  };
};
```

### 15. Validation / Error Rules

- Required fields must show field-level validation.
- Invalid enum/status values must be rejected server-side.
- Cross-company IDs must be rejected.
- Invalid classroom membership must be rejected.
- Student ownership must be verified for student data.
- Lifecycle state must be checked before mutation.
- Error messages must be safe and not leak unauthorized data.

### 16. Acceptance Criteria

- Screen loads correctly for authorized users.
- Unauthorized users cannot view or mutate protected data.
- Main actions are available only when permission and lifecycle allow.
- Student-facing screens clearly show next action, status, and context.
- Loading, empty, error, forbidden, processing, success, and locked states are documented.
- Backend props provide enough data for implementation.
- Screen is traceable to SRS, Use Case, Permission Matrix, ERD, API Contract, UI Sitemap, WBS, and ADR.

### 17. Notes for FE Implementation

- Use shared LMS AppShell and navigation.
- Use shadcn/ui components: Card, Table, Dialog, Alert, Badge, Tabs, Button, Input, Select, Textarea, Skeleton, Progress.
- Use reusable components: PageHeader, DataTable, ConfirmDialog, StatusBadge, PermissionGate, ProgressBadge, DeadlineBadge, FeedbackCard, ReminderCard.
- Use Inertia form handling and preserve filters/pagination.
- Keep student portal wording simple and action-oriented.
