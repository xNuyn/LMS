# Wireframe - Batch 8

Project: LMS Rebuild  
Document Type: Functional Wireframe Specification  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19  
Scope: Assignment Management / Teacher Operation

---

## Batch Overview

This batch defines functional wireframes for **Assignment Management / Teacher Operation**.

These are not pixel-perfect UI designs. They define functional behavior, actor context, route/parent screen, access/permission, LMS context, fields, actions, UI states, backend props, validation rules, business rules, acceptance criteria, and FE notes.

All screens must remain traceable to ADR, SRS, ERD, API/Inertia Contract, UI Sitemap, WBS, and test cases.

---

## Batch Wireframe List

| Wireframe ID | Screen |
|---|---|
| `WF-LMS-ASSIGN-001` | Assignment List |
| `WF-LMS-ASSIGN-002` | Create Assignment |
| `WF-LMS-ASSIGN-003` | Assignment Detail for Teacher |
| `WF-LMS-ASSIGN-004` | Assignment Source Selector |
| `WF-LMS-ASSIGN-005` | Publish Assignment Confirmation |
| `WF-LMS-ASSIGN-006` | Assignment Recipient Selector |
| `WF-LMS-ASSIGN-007` | Assignment Due Date / Late Policy |
| `WF-LMS-ASSIGN-008` | Assignment Close / Reopen Confirmation |
| `WF-LMS-ASSIGN-009` | Assignment Submission Status Overview |
| `WF-LMS-ASSIGN-010` | Assignment Teacher Comments Panel |
| `WF-LMS-GRADE-001` | Gradebook Overview |
| `WF-LMS-GRADE-002` | Submission Review / Manual Grading |
| `WF-LMS-GRADE-003` | Rubric Scoring |
| `WF-LMS-GRADE-004` | Return Feedback to Learner |
| `WF-LMS-GRADE-005` | Request Resubmission |
| `WF-LMS-GRADE-006` | Grade Change Confirmation |

---

---

## WF-LMS-ASSIGN-001 - Assignment List

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment List**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentlist.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-001`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment List                                     |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN001Props = {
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

## WF-LMS-ASSIGN-002 - Create Assignment

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Create Assignment**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/createassignment.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-002`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Create Assignment                                   |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN002Props = {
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

## WF-LMS-ASSIGN-003 - Assignment Detail for Teacher

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Detail for Teacher**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentdetailforteacher.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-003`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Detail for Teacher                       |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN003Props = {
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

## WF-LMS-ASSIGN-004 - Assignment Source Selector

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Source Selector**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentsourceselector.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-004`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Source Selector                          |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN004Props = {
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

## WF-LMS-ASSIGN-005 - Publish Assignment Confirmation

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Publish Assignment Confirmation**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/publishassignmentconfirmation.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-005`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Publish Assignment Confirmation                     |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN005Props = {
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

## WF-LMS-ASSIGN-006 - Assignment Recipient Selector

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Recipient Selector**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentrecipientselector.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-006`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Recipient Selector                       |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN006Props = {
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

## WF-LMS-ASSIGN-007 - Assignment Due Date / Late Policy

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Due Date / Late Policy**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentduedatelatepolicy.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-007`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Due Date / Late Policy                   |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN007Props = {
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

## WF-LMS-ASSIGN-008 - Assignment Close / Reopen Confirmation

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Close / Reopen Confirmation**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentclosereopenconfirmation.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-008`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Close / Reopen Confirmation              |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN008Props = {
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

## WF-LMS-ASSIGN-009 - Assignment Submission Status Overview

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Submission Status Overview**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentsubmissionstatusoverview.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-009`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Submission Status Overview               |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN009Props = {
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

## WF-LMS-ASSIGN-010 - Assignment Teacher Comments Panel

### 1. Purpose

Define teacher-side assignment management and classroom workload behavior.

This screen is **Assignment Teacher Comments Panel**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/assignments`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/assign/assignmentteachercommentspanel.tsx`
- Screen ID reference: `SCR-LMS-ASSIGN-010`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Assignment Teacher Comments Panel                   |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Title | Required assignment title. |
| Source type | classroom course / lesson / quiz / manual / external. |
| Due date | Optional but recommended. |
| Recipients | All class or selected learners if supported. |
| Status | draft / published / closed / archived. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type ASSIGN010Props = {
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

## WF-LMS-GRADE-001 - Gradebook Overview

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Gradebook Overview**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/gradebookoverview.tsx`
- Screen ID reference: `SCR-LMS-GRADE-001`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Gradebook Overview                                  |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE001Props = {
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

## WF-LMS-GRADE-002 - Submission Review / Manual Grading

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Submission Review / Manual Grading**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/submissionreviewmanualgrading.tsx`
- Screen ID reference: `SCR-LMS-GRADE-002`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Submission Review / Manual Grading                  |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE002Props = {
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

## WF-LMS-GRADE-003 - Rubric Scoring

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Rubric Scoring**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/rubricscoring.tsx`
- Screen ID reference: `SCR-LMS-GRADE-003`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Rubric Scoring                                      |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE003Props = {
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

## WF-LMS-GRADE-004 - Return Feedback to Learner

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Return Feedback to Learner**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/returnfeedbacktolearner.tsx`
- Screen ID reference: `SCR-LMS-GRADE-004`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Return Feedback to Learner                          |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE004Props = {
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

## WF-LMS-GRADE-005 - Request Resubmission

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Request Resubmission**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/requestresubmission.tsx`
- Screen ID reference: `SCR-LMS-GRADE-005`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Request Resubmission                                |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE005Props = {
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

## WF-LMS-GRADE-006 - Grade Change Confirmation

### 1. Purpose

Define teacher-side grading, feedback, rubric, and return behavior.

This screen is **Grade Change Confirmation**.

This wireframe is part of **Batch 8 - Assignment Management / Teacher Operation**.

### 2. Actor / User Context

- Primary actor: Teacher / Class Operator
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/gradebook`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/grade/gradechangeconfirmation.tsx`
- Screen ID reference: `SCR-LMS-GRADE-006`

### 4. Access / Permission

- Required access: Teacher/class operator position or organization permission for classroom operation.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- assignment_id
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
| LMS AppShell / Navigation                                                       |
+--------------------------------------------------------------------------------+
| Breadcrumb + Page Header: Grade Change Confirmation                           |
| Description / status / primary action                                           |
+--------------------------------------------------------------------------------+
| Filter / Context / Summary Area                                                 |
+--------------------------------------------------------------------------------+
| Main Content                                                                    |
| - Table / Cards / Form / Builder / Dashboard widgets                            |
| - Row actions / dialogs / lifecycle status                                      |
+--------------------------------------------------------------------------------+
| Footer / Pagination / Confirmation / Toast                                      |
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
| Submission | Learner submission being reviewed. |
| Score | Set by authorized grader. |
| Feedback | Returned to student when ready. |
| Rubric | Optional rubric criteria. |
| Review status | pending / graded / returned / needs revision. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| View | Open screen or row | View permission | Detail/list is shown. |
| Create/Add | Primary action | Create/manage permission | Form/dialog opens or record is created. |
| Update/Edit | Row/detail action | Update/manage permission | Validated changes are saved. |
| Archive/Remove/Close | Destructive action | Elevated permission | Confirmation then lifecycle state update. |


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
type GRADE006Props = {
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
