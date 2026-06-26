# 13_Test-Plan.md - LMS Test Plan

Project: LMS Rebuild  
Document Type: Test Plan  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines the test strategy for the LMS rebuild.

## 2. Test Scope

In scope:

- Unit tests.
- Feature tests.
- Policy tests.
- Inertia response tests.
- Database relation tests.
- Form validation tests.
- Manual acceptance tests.
- Security test cases.
- Regression tests.

## 3. High-Risk Test Areas

| Area | Risk |
|---|---|
| Organization vs classroom authorization | Data leakage or blocked users |
| Learner multi-organization participation | Incorrect tenant logic |
| Course publish revision | Classroom content mutation |
| Invitation flow | Invalid join/access |
| Assignment/submission/gradebook | Incorrect grade ownership |
| Dashboard/reporting scope | Wrong metrics or unauthorized data |
| Media access | File leak |
| Reminder/check-in | Duplicate or missing notifications |

## 4. Unit Test Scope

- Enum/state transitions.
- DTO/value objects if used.
- Service methods.
- Rule calculation.
- Progress calculation.
- Engagement summary calculation.
- Next-action generation.

## 5. Feature Test Scope

### Course

- Create course.
- Update course.
- Publish course revision.
- Archive course.
- Unauthorized access blocked.

### Quiz / Question Bank / Media

- Create and update basic quiz.
- Attach question bank question to quiz.
- Validate quiz settings.
- Create question bank question.
- Upload media with file type and size validation.
- Block cross-company quiz, question, and media access.

### Classroom

- Create classroom.
- Add/invite members.
- Accept invitation.
- Attach course revision.
- Update classroom status.
- Cross-company access blocked.

### Assignment

- Create assignment.
- Publish assignment.
- Learner submit.
- Teacher review.
- Return feedback.
- Learner sees feedback after return.

### Learner Runtime

- Learner dashboard.
- My classes.
- Lesson access.
- Progress update.
- My assignments.
- My grades.

### Reporting

- Teacher dashboard scoped to class.
- Organization dashboard scoped to company if promoted.
- Learner cannot access other learner report.

## 6. Policy Test Matrix

| Scenario | Expected |
|---|---|
| Staff without course permission creates course | Denied |
| Teacher in class but no org content permission edits course | Denied |
| Teacher views assigned class dashboard | Allowed |
| Learner views own class | Allowed |
| Learner views another class without membership | Denied |
| Learner from company A joins class of company B by invite | Allowed through membership |
| Learner sets own grade | Denied |
| Manager views organization report | Allowed if permission |
| Guest accepts valid invitation after register | Allowed |
| Expired invitation accept | Denied |

## 7. Inertia Response Tests

Each major page should verify:

- Correct component name.
- Required props exist.
- `can` props exist.
- List data is scoped.
- Filters are preserved.
- Forbidden access returns expected response.

## 8. Validation Test Scope

- Required fields.
- Enum values.
- Company scope.
- Duplicate slug/code.
- Duplicate classroom membership.
- Invalid invitation token.
- Expired invitation.
- Assignment due date/state.
- Submission after close/deadline.
- Score max/min.
- Media file type/size.

## 9. Manual Acceptance Test Scenarios

### Scenario 1 - Create and Publish Course

1. Login as content manager.
2. Create course.
3. Add module.
4. Add lesson.
5. Publish course.
6. Verify revision created.

### Scenario 2 - Create Classroom and Invite Learner

1. Login as manager.
2. Create classroom.
3. Invite learner by email.
4. Login/register as learner.
5. Accept invitation.
6. Verify membership.

### Scenario 3 - Assignment and Feedback

1. Teacher creates assignment.
2. Learner submits.
3. Teacher grades.
4. Teacher returns feedback.
5. Learner views feedback.

### Scenario 4 - Reporting Scope

1. Teacher views dashboard.
2. Verify only allowed classes appear.
3. Manager views organization dashboard.
4. Verify organization-wide data appears.
5. Learner cannot access teacher dashboard.

## 10. Security Test Cases

- Cross-company resource ID guessing.
- Direct URL to unauthorized classroom.
- Direct URL to unauthorized media.
- Submission access by another learner.
- Grade mutation by learner.
- Invitation token replay.
- Revoked token accept.
- Expired token accept.
- Report data export without permission.

## 11. Acceptance Criteria

- All Must functional test cases pass.
- All policy tests pass.
- Security-sensitive flows are tested.
- Regression suite covers core LMS flows.
- Manual test checklist is executable.
