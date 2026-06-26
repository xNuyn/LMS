# Wireframe - Batch 14

Project: LMS Rebuild  
Document Type: Functional Wireframe Specification  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19  
Scope: Organization Dashboard / Reporting

---

## Batch Overview

This batch defines functional wireframes for **Organization Dashboard / Reporting**.

These are not pixel-perfect UI designs. They define functional behavior, actor context, route/parent screen, access/permission, LMS context, fields, actions, UI states, backend props, validation rules, business rules, acceptance criteria, and FE notes.

All screens must remain traceable to ADR, SRS, ERD, API/Inertia Contract, UI Sitemap, WBS, and test cases.

---

## Batch Wireframe List

| Wireframe ID | Screen |
|---|---|
| `WF-LMS-ORG-REPORT-001` | Organization Dashboard |
| `WF-LMS-ORG-REPORT-002` | Class Comparison Report |
| `WF-LMS-ORG-REPORT-003` | Course Effectiveness Report |
| `WF-LMS-ORG-REPORT-004` | Learner Organization-wide Report |
| `WF-LMS-ORG-REPORT-005` | Assignment / Submission Organization Report |
| `WF-LMS-ORG-REPORT-006` | Engagement Organization Report |
| `WF-LMS-ORG-REPORT-007` | Content Usage Report |
| `WF-LMS-ORG-REPORT-008` | Report Filter Panel |
| `WF-LMS-ORG-REPORT-009` | Report Export Confirmation |
| `WF-LMS-ORG-REPORT-010` | Report Empty / No Data State |
| `WF-LMS-ORG-REPORT-011` | Report Permission Denied State |

---

---

## WF-LMS-ORG-REPORT-001 - Organization Dashboard

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Organization Dashboard**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/organizationdashboard.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-001`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Organization Dashboard                                                        |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT001Props = {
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

## WF-LMS-ORG-REPORT-002 - Class Comparison Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Class Comparison Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/classcomparisonreport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-002`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Class Comparison Report                                                       |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT002Props = {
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

## WF-LMS-ORG-REPORT-003 - Course Effectiveness Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Course Effectiveness Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/courseeffectivenessreport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-003`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Course Effectiveness Report                                                   |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT003Props = {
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

## WF-LMS-ORG-REPORT-004 - Learner Organization-wide Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Learner Organization-wide Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/learnerorganizationwidereport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-004`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Learner Organization-wide Report                                              |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT004Props = {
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

## WF-LMS-ORG-REPORT-005 - Assignment / Submission Organization Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Assignment / Submission Organization Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/assignmentsubmissionorganizationreport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-005`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Assignment / Submission Organization Report                                   |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT005Props = {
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

## WF-LMS-ORG-REPORT-006 - Engagement Organization Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Engagement Organization Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/engagementorganizationreport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-006`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Engagement Organization Report                                                |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT006Props = {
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

## WF-LMS-ORG-REPORT-007 - Content Usage Report

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Content Usage Report**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/contentusagereport.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-007`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Content Usage Report                                                          |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT007Props = {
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

## WF-LMS-ORG-REPORT-008 - Report Filter Panel

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Report Filter Panel**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/reportfilterpanel.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-008`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Report Filter Panel                                                           |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT008Props = {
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

## WF-LMS-ORG-REPORT-009 - Report Export Confirmation

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Report Export Confirmation**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/reportexportconfirmation.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-009`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Report Export Confirmation                                                    |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT009Props = {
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

## WF-LMS-ORG-REPORT-010 - Report Empty / No Data State

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Report Empty / No Data State**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/reportemptynodatastate.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-010`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Report Empty / No Data State                                                  |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT010Props = {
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

## WF-LMS-ORG-REPORT-011 - Report Permission Denied State

### 1. Purpose

Define organization-wide reporting and dashboard behavior.

This screen is **Report Permission Denied State**.

This wireframe is part of **Batch 14 - Organization Dashboard / Reporting**.

### 2. Actor / User Context

- Primary actor: Company Admin / Manager
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/reports/organization`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/orgreport/reportpermissiondeniedstate.tsx`
- Screen ID reference: `SCR-LMS-ORG-REPORT-011`

### 4. Access / Permission

- Required access: Organization report permission and matching company scope.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Dashboard Header + Filters                                                      |
+--------------------------------------------------------------------------------+
| Report Permission Denied State                                                |
| Summary metrics / charts / report table                                         |
+--------------------------------------------------------------------------------+
| Main Report Area                                                                |
| - cards / charts / comparison / drilldown                                       |
| - attention items / export if allowed                                           |
+--------------------------------------------------------------------------------+
| Empty / Loading / Forbidden / Export states                                     |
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
| Report filters | Class, course, learner, date range. |
| Metrics | Completion, activity, assignment, engagement. |
| Drilldown | Class/course/learner-level detail. |
| Export | Optional, permission-protected. |


### 10. Actions

| Action | Trigger | Permission | Result |
|---|---|---|---|
| Filter report | User changes filter | Organization report permission | Report metrics reload. |
| Drilldown | Click class/course/learner | Permission allows | Detail report opens. |
| Export | Click export | Export permission | Export job or file created. |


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
type ORGREPORT011Props = {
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
