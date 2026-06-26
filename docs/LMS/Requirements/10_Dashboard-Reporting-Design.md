# 10_Dashboard-Reporting-Design.md - Dashboard and Reporting Design

Project: LMS Rebuild  
Document Type: Dashboard and Reporting Design  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines LMS dashboards and reports for teachers, class operators, organization managers, and learners.

## 2. Dashboard Principles

- Dashboards must be permission-scoped.
- Teacher dashboard focuses on classes the user operates.
- Organization dashboard focuses on organization-wide metrics.
- Learner dashboard focuses on next actions and personal progress.
- Metrics must be explainable and traceable.
- Reports must not expose unauthorized learner/class data.

## 3. Dashboard Types

| Dashboard | Actor | Priority | Purpose |
|---|---|---|---|
| Learner Dashboard | Learner | Must | Know what to do next and view progress |
| Teacher Dashboard | Teacher/Class Operator | Must | Monitor class and learner status |
| Organization Dashboard | Manager/Admin | Should | View organization-wide LMS health |
| Content Dashboard | Content Manager persona | Should | Review content usage/effectiveness |

## 4. Learner Dashboard

### Main Blocks

- My classes.
- Continue learning.
- Next actions.
- Due soon assignments.
- Recent feedback.
- Progress summary.
- Check-ins/reminders if engagement scope is promoted.

### Metrics

```text
active_classes_count
pending_assignments_count
overdue_assignments_count
completed_lessons_count
feedback_unread_count
next_action_count
```

## 5. Teacher Dashboard

### Main Blocks

- Class selector.
- Class overview metrics.
- Learner attention list.
- Assignment status.
- Submission status.
- Progress table.
- Engagement summary if engagement scope is promoted.
- Reminder/check-in history if engagement scope is promoted.

### Metrics

```text
learner_count
active_learner_count
completion_rate
pending_submission_count
overdue_assignment_count
ungraded_submission_count
checkin_response_rate (Should)
learners_needing_attention (Should)
```

## 6. Organization Dashboard

### Main Blocks

- Organization summary.
- Class comparison.
- Course effectiveness.
- Learner drilldown.
- Assignment workload.
- Engagement trends.
- Filters.

### Metrics

```text
classroom_count
active_classroom_count
learner_count
active_learner_rate
average_completion_rate
assignment_submission_rate
feedback_return_rate
at_risk_learner_count
course_completion_rate
```

## 7. Report Filters

Common filters:

```text
company_id implicit
classroom_id
course_id
learner_id
date_from
date_to
status
teacher_id
assignment_id
```

## 8. Report Data Scope

### Teacher

Teacher can view:

- Classes they operate.
- Learners in those classes.
- Assignments and submissions in those classes.
- Engagement summary in those classes.

### Organization Manager

Organization manager can view:

- All classes under their organization according to permission.
- Course statistics under organization.
- Learner summaries under organization scope.
- Cross-class comparison.

### Learner

Learner can view only own data.

## 9. Read Model Strategy

MVP may use direct queries for simple metrics.

Read models are recommended when:

- Query is expensive.
- Dashboard loads slowly.
- Metrics are used frequently.
- Aggregation spans many classes and learners.

Candidate read models:

```text
lms_classroom_stats
lms_course_stats
lms_learner_stats
lms_report_snapshots
```

## 10. Refresh Policy

| Metric Type | Recommended Refresh |
|---|---|
| Assignment/submission status | Real-time or near real-time |
| Lesson progress | Near real-time |
| Class overview | Near real-time or cached |
| Organization comparison | Cached / scheduled |
| Historical report | Snapshot or batch |

## 11. Export Strategy

Export should be optional or phase 2.

If enabled:

- Check permission.
- Scope data by company.
- Mask sensitive fields where needed.
- Audit export event.
- Use async export for large reports.

## 12. Acceptance Criteria

- Teacher dashboard does not show unauthorized classes.
- Organization dashboard does not cross company boundaries.
- Learner dashboard shows only own data.
- Metrics have documented definitions.
- Empty/loading/error states are handled.
- Report filters are consistent with UI sitemap and API contract.
