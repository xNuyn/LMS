# Wireframe - Batch 7

Project: LMS Rebuild  
Document Type: Functional Wireframe Specification  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19  
Scope: Classroom Curriculum / Attach Course

---

## Batch Overview

This batch defines functional wireframes for **Classroom Curriculum / Attach Course**.

These are not pixel-perfect UI designs. They define functional behavior, actor context, route/parent screen, access/permission, LMS context, fields, actions, UI states, backend props, validation rules, business rules, acceptance criteria, and FE notes.

All screens must remain traceable to ADR, SRS, ERD, API/Inertia Contract, UI Sitemap, WBS, and test cases.

---

## Review Alignment Note

Classroom curriculum availability is baseline UI scope. The classroom-course data model includes `starts_at` and `ends_at`, so attach/edit curriculum flows must expose and validate the availability window. Advanced scheduling exceptions remain outside baseline scope.

---

## Batch Wireframe List

| Wireframe ID | Screen |
|---|---|
| `WF-LMS-CLASS-COURSE-001` | Classroom Curriculum List |
| `WF-LMS-CLASS-COURSE-002` | Attach Course to Classroom |
| `WF-LMS-CLASS-COURSE-003` | Select Published Course Revision |
| `WF-LMS-CLASS-COURSE-004` | Classroom Course Detail |
| `WF-LMS-CLASS-COURSE-005` | Reorder Classroom Curriculum |
| `WF-LMS-CLASS-COURSE-006` | Remove Course from Classroom Confirmation |
| `WF-LMS-CLASS-COURSE-007` | Curriculum Availability Window |
| `WF-LMS-CLASS-COURSE-008` | Curriculum Learner Visibility Preview |

---

---

## WF-LMS-CLASS-COURSE-001 - Classroom Curriculum List

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Classroom Curriculum List**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/classroomcurriculumlist.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-001`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Classroom Curriculum List                           |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE001Props = {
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

## WF-LMS-CLASS-COURSE-002 - Attach Course to Classroom

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Attach Course to Classroom**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/attachcoursetoclassroom.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-002`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Attach Course to Classroom                          |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE002Props = {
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

## WF-LMS-CLASS-COURSE-003 - Select Published Course Revision

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Select Published Course Revision**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/selectpublishedcourserevision.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-003`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Select Published Course Revision                    |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE003Props = {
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

## WF-LMS-CLASS-COURSE-004 - Classroom Course Detail

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Classroom Course Detail**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/classroomcoursedetail.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-004`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Classroom Course Detail                             |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE004Props = {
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

## WF-LMS-CLASS-COURSE-005 - Reorder Classroom Curriculum

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Reorder Classroom Curriculum**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/reorderclassroomcurriculum.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-005`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Reorder Classroom Curriculum                        |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE005Props = {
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

## WF-LMS-CLASS-COURSE-006 - Remove Course from Classroom Confirmation

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Remove Course from Classroom Confirmation**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/removecoursefromclassroomconfirmation.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-006`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Remove Course from Classroom Confirmation           |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE006Props = {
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

## WF-LMS-CLASS-COURSE-007 - Curriculum Availability Window

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Curriculum Availability Window**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/curriculumavailabilitywindow.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-007`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Curriculum Availability Window                      |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE007Props = {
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

## WF-LMS-CLASS-COURSE-008 - Curriculum Learner Visibility Preview

### 1. Purpose

Define published course attachment and classroom curriculum behavior.

This screen is **Curriculum Learner Visibility Preview**.

This wireframe is part of **Batch 7 - Classroom Curriculum / Attach Course**.

### 2. Actor / User Context

- Primary actor: Manager / Teacher / Class Operator / Student where applicable
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `/lms/classrooms/{classroom}/curriculum`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/classcourse/curriculumlearnervisibilitypreview.tsx`
- Screen ID reference: `SCR-LMS-CLASS-COURSE-008`

### 4. Access / Permission

- Required access: Organization classroom permission or active classroom membership with valid classroom position.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
- classroom_id
- course_id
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
| Breadcrumb + Page Header: Curriculum Learner Visibility Preview               |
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
| Course | Published course only. |
| Course revision | Required stable revision/snapshot. |
| Display order | Classroom curriculum order. |
| Availability window | Optional starts/ends visibility. |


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
type CLASSCOURSE008Props = {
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
