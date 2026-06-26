# 17_Permission-Policy-Spec.md - LMS Permission and Policy Specification

Project: LMS Rebuild
Document Type: Permission / Policy Design
Version: v1.0
Status: Accepted
Created: 2026-05-20
Updated: 2026-05-21

---

## 1. Purpose

This document turns the permission matrix into code-ready policy rules.

Core owns users, companies, global roles, and seeded global permissions. LMS owns classroom positions and LMS resource policies.

## 2. Authorization Surfaces

| Surface | Scope source | Authorization source |
|---|---|---|
| Organization LMS management | `users.company_id` or active company context | Core role/permission plus LMS policy |
| Classroom operation | `lms_classroom_members` | Classroom position plus LMS policy |
| Student learning | active classroom membership and learner ownership | LMS policy; no organization-management permission required |
| Organization reporting | company scope | Core role/permission plus report policy |
| Public invitation landing | invitation token | token validation, then auth/register flow |

## 3. Accepted MVP Permission Names

These permission names are part of the Core permission enum/seeder baseline for LMS.

| Permission | Purpose |
|---|---|
| `lms.dashboard.view` | Access organization LMS dashboard |
| `lms.content.view` | View LMS content owned by the company |
| `lms.content.create` | Create courses, modules, lessons, quizzes, question bank items |
| `lms.content.update` | Update draft content |
| `lms.content.publish` | Publish course or quiz revisions |
| `lms.content.archive` | Archive content |
| `lms.media.manage` | Upload and manage LMS media assets |
| `lms.classroom.view` | View company classrooms |
| `lms.classroom.create` | Create classrooms |
| `lms.classroom.update` | Update classroom settings |
| `lms.classroom.archive` | Close or archive classrooms |
| `lms.member.manage` | Add, invite, suspend, remove, or change classroom members |
| `lms.assignment.manage` | Create and manage classroom assignments |
| `lms.grade.manage` | Review submissions, grade, and return feedback |
| `lms.report.teacher.view` | View teacher/class dashboards |
| `lms.report.organization.view` | View organization reports |
| `lms.audit.view` | View LMS audit records if exposed |

## 4. Core Role Baseline

Use existing Core roles as the baseline. Do not introduce a new role without updating Core enum, seeder, tests, and docs.

| Core role | Default LMS permission set |
|---|---|
| `super_admin` | All LMS permissions |
| `company_admin` | All company-scoped LMS permissions |
| `manager` | Dashboard, content, classroom, member, assignment, grade, teacher/class reporting |
| `staff` | Limited operational permissions assigned explicitly |

`Content Manager` remains a product persona, not a required Core role. Map that persona to `company_admin`, `manager`, or explicit LMS permissions. `Guest` is not an organization role; guest access is limited to public invitation landing before authentication.

Organization-wide reporting is excluded from the default `manager` role. Grant `lms.report.organization.view` explicitly or use `company_admin` / `super_admin` when organization-wide reporting is promoted.

## 5. Classroom Position Capabilities

Classroom positions are not Core roles. They are stored in `lms_classroom_members.position_code`.

| Capability | teacher | assistant_teacher | supervisor | class_monitor | student | observer |
|---|---:|---:|---:|---:|---:|---:|
| View classroom home | Yes | Yes | Yes | Yes | Yes | Yes |
| View members | Yes | Yes | Yes | Limited | No | Yes |
| Invite learners | Yes | Yes | No | No | No | No |
| Manage positions | Yes | No | No | No | No | No |
| View curriculum | Yes | Yes | Yes | Yes | Yes | Yes |
| Create assignments | Yes | Yes | No | No | No | No |
| Review submissions | Yes | Yes | Yes | No | No | No |
| Grade submissions | Yes | Yes | No | No | No | No |
| Submit assignment | No | No | No | Only if also learner | Yes | No |
| View own feedback | Only if learner | Only if learner | Only if learner | Only if learner | Yes | No |
| View class dashboard | Yes | Yes | Yes | No | No | Yes |

No MVP classroom capability contains unresolved optional behavior.

## 6. Policy Rule Templates

Organization-owned content:

```text
authenticated
AND resource.company_id == current company context
AND user has required `lms.content.*` permission
AND resource lifecycle allows action
```

Classroom-owned operation:

```text
authenticated
AND classroom belongs to visible company OR user has active classroom membership
AND position or organization permission allows action
AND resource lifecycle allows action
```

Student-owned learning:

```text
authenticated
AND active membership exists for classroom
AND subject user_id == authenticated user id
AND content is available in classroom context
```

Invitation acceptance:

```text
token exists
AND token_hash matches
AND status == pending
AND expires_at is in the future
AND duplicate active membership does not exist
AND email policy passes
```

## 7. Required Policy Tests

- Company user cannot access another company's LMS content.
- Student with `users.company_id = null` can access own active classroom.
- Student cannot access another learner's submission or feedback.
- Teacher cannot operate a classroom without active membership or organization permission.
- Suspended/removed classroom member cannot access classroom runtime.
- Expired, revoked, accepted, and invalid invitation tokens are rejected.
- Frontend `can` props match backend policy outcomes.

## 8. Acceptance Criteria

- No MVP policy contains unresolved `Optional` behavior.
- Every permission name maps to a Core enum/seeder entry.
- Every user-facing LMS model has a policy.
- Student authorization is explicitly independent from organization-management permission.

## 9. Enum / Seeder Alignment

The accepted permission list maps to `Modules\Core\Enums\Permission` and `database/seeders/RolePermissionSeeder.php`.

| Permission | Core enum case | Default roles |
|---|---|---|
| `lms.dashboard.view` | `LmsDashboardView` | `super_admin`, `company_admin`, `manager` |
| `lms.content.view` | `LmsContentView` | `super_admin`, `company_admin`, `manager` |
| `lms.content.create` | `LmsContentCreate` | `super_admin`, `company_admin`, `manager` |
| `lms.content.update` | `LmsContentUpdate` | `super_admin`, `company_admin`, `manager` |
| `lms.content.publish` | `LmsContentPublish` | `super_admin`, `company_admin`, `manager` |
| `lms.content.archive` | `LmsContentArchive` | `super_admin`, `company_admin`, `manager` |
| `lms.media.manage` | `LmsMediaManage` | `super_admin`, `company_admin`, `manager` |
| `lms.classroom.view` | `LmsClassroomView` | `super_admin`, `company_admin`, `manager` |
| `lms.classroom.create` | `LmsClassroomCreate` | `super_admin`, `company_admin`, `manager` |
| `lms.classroom.update` | `LmsClassroomUpdate` | `super_admin`, `company_admin`, `manager` |
| `lms.classroom.archive` | `LmsClassroomArchive` | `super_admin`, `company_admin`, `manager` |
| `lms.member.manage` | `LmsMemberManage` | `super_admin`, `company_admin`, `manager` |
| `lms.assignment.manage` | `LmsAssignmentManage` | `super_admin`, `company_admin`, `manager` |
| `lms.grade.manage` | `LmsGradeManage` | `super_admin`, `company_admin`, `manager` |
| `lms.report.teacher.view` | `LmsReportTeacherView` | `super_admin`, `company_admin`, `manager` |
| `lms.report.organization.view` | `LmsReportOrganizationView` | `super_admin`, `company_admin` |
| `lms.audit.view` | `LmsAuditView` | `super_admin` |
