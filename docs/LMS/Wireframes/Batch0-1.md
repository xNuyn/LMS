# Wireframe - Batch 0-1

Project: LMS Rebuild  
Document Type: Functional Wireframe Specification  
Version: v0.2 Production Draft  
Status: Draft for Review  
Created: 2026-05-19  
Scope: Foundation / Common LMS Patterns

---

## Batch Overview

This batch defines functional wireframes for **Foundation / Common LMS Patterns**.

These are not pixel-perfect UI designs. They define functional behavior, actor context, route/parent screen, access/permission, LMS context, fields, actions, UI states, backend props, validation rules, business rules, acceptance criteria, and FE notes.

All screens must remain traceable to ADR, SRS, ERD, API/Inertia Contract, UI Sitemap, WBS, and test cases.

---

## Review Alignment Note

Batch 0-1 defines documentation standards and shared UI/component patterns. The `Route` and `Page component` fields in individual sections are placeholders for traceability only; `WF-LMS-TPL-*` items must not become product pages, and `WF-LMS-COM-*` items must be implemented only as shared layout/components when needed by real screens.

---

## Batch Wireframe List

| Wireframe ID | Screen |
|---|---|
| `WF-LMS-TPL-001` | Wireframe Document Structure |
| `WF-LMS-TPL-002` | Standard Wireframe Template |
| `WF-LMS-TPL-003` | Reference Mapping Rule |
| `WF-LMS-TPL-004` | ASCII Usage Rule |
| `WF-LMS-TPL-005` | Permission & State Documentation Rule |
| `WF-LMS-COM-001` | LMS App Shell Integration |
| `WF-LMS-COM-002` | LMS Sidebar Navigation |
| `WF-LMS-COM-003` | LMS Topbar / Context Controls |
| `WF-LMS-COM-004` | Page Header / Breadcrumb |
| `WF-LMS-COM-005` | Filter Bar Pattern |
| `WF-LMS-COM-006` | Data Table Pattern |
| `WF-LMS-COM-007` | Form / Dialog Pattern |
| `WF-LMS-COM-008` | Confirm Dialog Pattern |
| `WF-LMS-COM-009` | Status Badge Pattern |
| `WF-LMS-COM-010` | Loading / Empty / Error / Forbidden States |
| `WF-LMS-COM-011` | Permission-based Action Visibility Pattern |
| `WF-LMS-COM-012` | Learner Progress Badge Pattern |
| `WF-LMS-COM-013` | Due Date / Deadline Display Pattern |
| `WF-LMS-COM-014` | Feedback / Comment Display Pattern |
| `WF-LMS-COM-015` | Notification / Reminder Card Pattern |

---

---

## WF-LMS-TPL-001 - Wireframe Document Structure

### 1. Purpose

Define documentation rules and consistency requirements for LMS wireframe documents.

This screen is **Wireframe Document Structure**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `documentation-template`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/tpl/wireframedocumentstructure.tsx`
- Screen ID reference: `SCR-LMS-TPL-001`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Wireframe Document Structure                                |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type TPL001Props = {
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

## WF-LMS-TPL-002 - Standard Wireframe Template

### 1. Purpose

Define documentation rules and consistency requirements for LMS wireframe documents.

This screen is **Standard Wireframe Template**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `documentation-template`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/tpl/standardwireframetemplate.tsx`
- Screen ID reference: `SCR-LMS-TPL-002`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Standard Wireframe Template                                 |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type TPL002Props = {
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

## WF-LMS-TPL-003 - Reference Mapping Rule

### 1. Purpose

Define documentation rules and consistency requirements for LMS wireframe documents.

This screen is **Reference Mapping Rule**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `documentation-template`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/tpl/referencemappingrule.tsx`
- Screen ID reference: `SCR-LMS-TPL-003`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Reference Mapping Rule                                      |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type TPL003Props = {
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

## WF-LMS-TPL-004 - ASCII Usage Rule

### 1. Purpose

Define documentation rules and consistency requirements for LMS wireframe documents.

This screen is **ASCII Usage Rule**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `documentation-template`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/tpl/asciiusagerule.tsx`
- Screen ID reference: `SCR-LMS-TPL-004`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| ASCII Usage Rule                                            |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type TPL004Props = {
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

## WF-LMS-TPL-005 - Permission & State Documentation Rule

### 1. Purpose

Define documentation rules and consistency requirements for LMS wireframe documents.

This screen is **Permission & State Documentation Rule**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `documentation-template`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/tpl/permissionstatedocumentationrule.tsx`
- Screen ID reference: `SCR-LMS-TPL-005`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Permission & State Documentation Rule                       |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type TPL005Props = {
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

## WF-LMS-COM-001 - LMS App Shell Integration

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **LMS App Shell Integration**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/lmsappshellintegration.tsx`
- Screen ID reference: `SCR-LMS-COM-001`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| LMS App Shell Integration                                   |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM001Props = {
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

## WF-LMS-COM-002 - LMS Sidebar Navigation

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **LMS Sidebar Navigation**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/lmssidebarnavigation.tsx`
- Screen ID reference: `SCR-LMS-COM-002`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| LMS Sidebar Navigation                                      |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM002Props = {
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

## WF-LMS-COM-003 - LMS Topbar / Context Controls

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **LMS Topbar / Context Controls**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/lmstopbarcontextcontrols.tsx`
- Screen ID reference: `SCR-LMS-COM-003`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| LMS Topbar / Context Controls                               |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM003Props = {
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

## WF-LMS-COM-004 - Page Header / Breadcrumb

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Page Header / Breadcrumb**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/pageheaderbreadcrumb.tsx`
- Screen ID reference: `SCR-LMS-COM-004`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Page Header / Breadcrumb                                    |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM004Props = {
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

## WF-LMS-COM-005 - Filter Bar Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Filter Bar Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/filterbarpattern.tsx`
- Screen ID reference: `SCR-LMS-COM-005`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Filter Bar Pattern                                          |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM005Props = {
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

## WF-LMS-COM-006 - Data Table Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Data Table Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/datatablepattern.tsx`
- Screen ID reference: `SCR-LMS-COM-006`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Data Table Pattern                                          |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM006Props = {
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

## WF-LMS-COM-007 - Form / Dialog Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Form / Dialog Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/formdialogpattern.tsx`
- Screen ID reference: `SCR-LMS-COM-007`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Form / Dialog Pattern                                       |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM007Props = {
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

## WF-LMS-COM-008 - Confirm Dialog Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Confirm Dialog Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/confirmdialogpattern.tsx`
- Screen ID reference: `SCR-LMS-COM-008`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Confirm Dialog Pattern                                      |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM008Props = {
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

## WF-LMS-COM-009 - Status Badge Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Status Badge Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/statusbadgepattern.tsx`
- Screen ID reference: `SCR-LMS-COM-009`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Status Badge Pattern                                        |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM009Props = {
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

## WF-LMS-COM-010 - Loading / Empty / Error / Forbidden States

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Loading / Empty / Error / Forbidden States**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/loadingemptyerrorforbiddenstates.tsx`
- Screen ID reference: `SCR-LMS-COM-010`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Loading / Empty / Error / Forbidden States                  |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM010Props = {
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

## WF-LMS-COM-011 - Permission-based Action Visibility Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Permission-based Action Visibility Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/permissionbasedactionvisibilitypattern.tsx`
- Screen ID reference: `SCR-LMS-COM-011`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Permission-based Action Visibility Pattern                  |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM011Props = {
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

## WF-LMS-COM-012 - Learner Progress Badge Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Learner Progress Badge Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/learnerprogressbadgepattern.tsx`
- Screen ID reference: `SCR-LMS-COM-012`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Learner Progress Badge Pattern                              |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM012Props = {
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

## WF-LMS-COM-013 - Due Date / Deadline Display Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Due Date / Deadline Display Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/duedatedeadlinedisplaypattern.tsx`
- Screen ID reference: `SCR-LMS-COM-013`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Due Date / Deadline Display Pattern                         |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM013Props = {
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

## WF-LMS-COM-014 - Feedback / Comment Display Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Feedback / Comment Display Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/feedbackcommentdisplaypattern.tsx`
- Screen ID reference: `SCR-LMS-COM-014`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Feedback / Comment Display Pattern                          |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM014Props = {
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

## WF-LMS-COM-015 - Notification / Reminder Card Pattern

### 1. Purpose

Define a reusable UI/behavior pattern used by multiple LMS screens.

This screen is **Notification / Reminder Card Pattern**.

This wireframe is part of **Batch 0-1 - Foundation / Common LMS Patterns**.

### 2. Actor / User Context

- Primary actor: All LMS users / Product / Engineering / FE
- Secondary actor: depends on organization role, classroom position, and current learning context.
- Organization role required: depends on Core role/permission configuration.
- Classroom position required: required for classroom operation screens.
- Student context: required for student portal, learning runtime, submissions, feedback, and progress.

### 3. Route / Parent Screen

- Route: `shared-component`
- Parent screen: related LMS dashboard, list, detail, or runtime surface.
- Page component: `resources/js/modules/lms/pages/com/notificationremindercardpattern.tsx`
- Screen ID reference: `SCR-LMS-COM-015`

### 4. Access / Permission

- Required access: Depends on embedding screen; this is a shared pattern.
- Scope rule: use company scope, classroom membership, student ownership, or organization reporting permission depending on screen.
- UI rule: hide irrelevant unauthorized actions; disable state-blocked actions with clear reason.
- Backend rule: backend policy must enforce all sensitive actions.

### 5. LMS Context

```text
- company_id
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
+--------------------------------------------------------------+
| Notification / Reminder Card Pattern                        |
+--------------------------------------------------------------+
| Documentation or shared component rule                       |
+--------------------------------------------------------------+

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
| Context | Why this state/pattern/flow appears. |
| Action | What user/system can do next. |
| Message | Clear, safe, non-leaking text. |
| Reference | Related screen, flow, or business rule. |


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
type COM015Props = {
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
