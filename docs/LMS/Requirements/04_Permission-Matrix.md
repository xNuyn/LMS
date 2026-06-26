# 04_Permission-Matrix.md - LMS Permission Matrix

Project: LMS Rebuild  
Document Type: Permission Matrix  
Version: v1.1 Accepted Baseline
Status: Accepted
Created: 2026-05-19
Updated: 2026-05-21

---

## 1. Purpose

This document defines LMS access control rules.

It separates organization-level permissions from classroom positions.

## 2. Core Authorization Rules

```text
Organization data/content access:
users.company_id == resource.company_id
AND organization permission allows action

Classroom learning/operation access:
exists active lms_classroom_members record
AND classroom position allows action
```

UI visibility is only a usability layer. Backend authorization must enforce all sensitive actions.

## 3. Organization Roles

The actual role engine is owned by Core. LMS uses role/permission outcomes.

Default Core role baseline:

| Role | Description |
|---|---|
| Super Admin | Platform-level access |
| Company Admin | Organization administrator |
| Manager | Organization LMS manager |
| Staff | Operational user without LMS management permissions by default |

`Content Manager` is a product persona in stories and wireframes, not a required Core role. Map it to a Core role plus explicit LMS permissions during implementation.

Guest users do not receive organization management permissions. They only interact with public invitation landing routes before login/register.

## 4. Classroom Positions

Classroom positions are stored in LMS and are scoped to a classroom.

Suggested positions:

| Position | Description |
|---|---|
| teacher | Main teacher/operator |
| assistant_teacher | Teaching support |
| supervisor | Observation/support position |
| class_monitor | Student or assistant position supporting class operation |
| vice_monitor | Supporting class monitor |
| treasurer | Class fee/logistics position if needed |
| student | Learner |
| observer | Read-only observer |

## 5. Organization Permission Matrix

| Action | Super Admin | Company Admin | Manager | Staff |
|---|---:|---:|---:|---:|
| View organization LMS dashboard | Yes | Yes | Yes | No |
| Create course | Yes | Yes | Yes | No |
| Update course | Yes | Yes | Yes | No |
| Publish course | Yes | Yes | Yes | No |
| Archive course | Yes | Yes | Yes | No |
| Manage lesson | Yes | Yes | Yes | No |
| Manage quiz | Yes | Yes | Yes | No |
| Manage question bank | Yes | Yes | Yes | No |
| Manage media library | Yes | Yes | Yes | No |
| Create classroom | Yes | Yes | Yes | No |
| Update classroom | Yes | Yes | Yes | No |
| Close/archive classroom | Yes | Yes | Yes | No |
| View teacher/class dashboard | Yes | Yes | Yes | No |
| View organization reports | Yes | Yes | No | No |

## 6. Classroom Permission Matrix

| Action | Teacher | Assistant Teacher | Supervisor | Monitor | Student | Observer |
|---|---:|---:|---:|---:|---:|---:|
| View classroom home | Yes | Yes | Yes | Yes | Yes | Yes |
| View classroom members | Yes | Yes | Yes | Limited | No | Yes |
| Invite learner | Yes | Yes | No | No | No | No |
| Manage member position | Yes | No | No | No | No | No |
| View classroom curriculum | Yes | Yes | Yes | Yes | Yes | Yes |
| Create assignment | Yes | Yes | No | No | No | No |
| Review submissions | Yes | Yes | Yes | No | No | No |
| Grade submission | Yes | Yes | No | No | No | No |
| Return feedback | Yes | Yes | No | No | No | No |
| Submit assignment | No | No | No | Only if also student | Yes | No |
| View own grade/feedback | If learner | If learner | If learner | If learner | Yes | No |
| View class dashboard | Yes | Yes | Yes | No | No | Yes |
| View learner attention list | Yes | Yes | No | No | No | No |

## 7. Learner Access Rules

| Scenario | Allowed? | Rule |
|---|---:|---|
| Learner joins class from own default company | Yes | Active classroom membership |
| Learner joins class from another company | Yes | Active classroom membership |
| Learner views classroom course | Yes | Active membership and classroom course available |
| Learner submits assignment | Yes | Active membership and assignment open |
| Learner views another learner submission | No | Unless explicit classroom policy |
| Learner views official feedback | Yes | After feedback returned/published |
| Learner edits official grade | No | Never allowed |

## 8. Invitation Rules

| Rule | Description |
|---|---|
| INV-001 | Invitation must have token. |
| INV-002 | Token must expire. |
| INV-003 | Token must be revocable. |
| INV-004 | Token should be hashed at rest. |
| INV-005 | If user is not logged in, preserve invitation token through login/register flow. |
| INV-006 | Acceptance creates classroom membership. |
| INV-007 | Duplicate active membership is blocked. |
| INV-008 | Acceptance user email must match invitation email after lowercase/trim normalization. |

## 9. Backend Authorization Checklist

For every sensitive LMS route/action:

- Check authentication.
- Check company scope if organization resource.
- Check classroom membership/position if classroom operation.
- Check resource status.
- Check ownership/visibility.
- Check action permission.
- Log audit event if high-risk.
- Return safe error.
