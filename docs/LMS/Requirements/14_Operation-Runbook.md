# 14_Operation-Runbook.md - LMS Operation Runbook

Project: LMS Rebuild  
Document Type: Operation Runbook  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This runbook defines operational procedures for maintaining and troubleshooting the LMS module.

## 2. Common Health Checks

Check:

- Application status.
- Database connectivity.
- Queue worker status.
- Scheduler status.
- Storage availability.
- Mail/notification delivery.
- Error logs.
- Failed jobs.
- Slow queries for dashboards.

## 3. Queue Job Checks

Potential LMS jobs:

```text
SendClassroomInvitation
SendLmsReminder
RefreshLearnerEngagementSummary
RefreshClassroomStats
RefreshOrganizationReport
ProcessMediaUpload
```

Troubleshooting:

1. Check failed jobs.
2. Check job payload.
3. Check related LMS record.
4. Check notification/mail settings.
5. Retry only if idempotent.

MVP queue/scheduler status:

- No LMS-specific queued jobs are registered for the current MVP.
- No LMS-specific scheduled tasks are registered for the current MVP.
- The default queue worker must still be operational for framework/application jobs and smoke verification.
- Queue name: `default`.
- Worker command: `php artisan queue:work redis --queue=default --tries=3 --timeout=90 --sleep=3`.
- Smoke command: `composer queue-smoke`.
- Failure check: `php artisan queue:failed`.
- Scheduler check: `php artisan schedule:list --no-interaction`.

If a future LMS job is added, document the job class, queue name, retry policy, idempotency rule, and scheduler frequency in this section before release.

## 4. Invitation Troubleshooting

Common issues:

| Issue | Check |
|---|---|
| Learner did not receive email | Mail queue, spam, email address |
| Token expired | invitation.expires_at |
| Token revoked | invitation.status |
| Already accepted | invitation.accepted_at |
| Wrong user accepted | Email match policy |
| Membership not created | classroom member constraints/logs |

## 5. Classroom Access Troubleshooting

Check:

- User authentication.
- Classroom exists.
- Classroom status.
- User has active membership.
- User position.
- Organization permission if management action.
- Route policy logs if available.

## 6. Assignment / Submission Troubleshooting

Check:

- Assignment status.
- Due date.
- Classroom membership.
- Learner ID.
- Submission status.
- File upload status if used.
- Validation errors.
- Grade/feedback visibility state.

## 7. Gradebook Troubleshooting

| Issue | Check |
|---|---|
| Learner cannot see feedback | Grade status / returned_at |
| Teacher cannot grade | Classroom position / permission |
| Score invalid | max_score / validation |
| Feedback missing | review/grade record |
| Duplicate grade | unique assignment + learner strategy |

## 8. Dashboard / Report Troubleshooting

Check:

- Permission scope.
- Filter values.
- Summary/read model freshness.
- Cache.
- Queue/scheduler refresh jobs.
- Underlying assignment/submission/progress data.

If reports are stale:

1. Clear report cache.
2. Rebuild summary table if available.
3. Re-run scheduled summary job.
4. Verify source data.

## 9. Media Troubleshooting

Check:

- Disk config.
- File path exists.
- Permission to media owner/resource.
- Temporary URL generation.
- MIME validation.
- Storage quota/permissions.

## 10. Data Correction Guidelines

Data correction should be cautious for:

- Grades.
- Submissions.
- Invitations.
- Classroom memberships.
- Course revisions.

Recommended process:

1. Identify affected records.
2. Export backup of affected rows.
3. Apply correction through admin/tooling if available.
4. Write audit note.
5. Verify UI and reports.

## 11. Incident Response

For LMS incidents:

1. Identify impacted actor and scope.
2. Confirm whether data leakage is possible.
3. Disable affected feature if needed.
4. Preserve logs.
5. Notify responsible team.
6. Fix root cause.
7. Run regression tests.
8. Document incident.

## 12. Deployment Smoke Checklist

Run this checklist after deployment, migration, seed, queue restart, and cache clear.

Automated smoke commands:

```bash
php artisan route:list --name=lms --except-vendor
php artisan test --compact tests/Feature/LMS/InertiaContractTest.php
php artisan test --compact tests/Feature/LMS/AuthorizationPolicyTest.php
php artisan test --compact tests/Feature/LMS/LearnerRuntimeTest.php
php artisan test --compact tests/Feature/LMS/ClassroomManagementTest.php --filter="teacher assignment management page creates and transitions assignments"
php artisan test --compact tests/Feature/LMS/ClassroomManagementTest.php --filter="grade manager can update and return learner feedback from gradebook"
php artisan test --compact tests/Feature/LMS/LmsAuditEventTest.php
```

Manual browser smoke, organization/admin:

1. Sign in as an LMS manager or company admin.
2. Open `/lms/dashboard` and confirm dashboard cards render.
3. Open `/lms/courses` and confirm course list, create action, and published/draft status labels render.
4. Open `/lms/classrooms` and confirm class list, filters, and create action render.
5. Open one classroom detail page and confirm curriculum, members, assignments, and actions respect permissions.

Manual browser smoke, teacher/operator:

1. Open `/lms/teacher/dashboard` and confirm assigned classroom data only.
2. Open `/lms/teacher/submissions/ungraded` and confirm ungraded queue renders with empty state or records.
3. Open `/lms/teacher/assignments/overdue` and confirm overdue queue renders.
4. Open classroom assignment management, create a draft assignment, publish it, then close it in a staging dataset.
5. Open classroom gradebook, update a score, and return feedback.

Manual browser smoke, student:

1. Sign in as an active learner.
2. Open `/lms/student` and confirm continue-learning, classes, assignments, and progress widgets render.
3. Open `/lms/student/classes`, then one classroom, then one course.
4. Open one lesson, create a note/bookmark if available, and mark the lesson complete.
5. Open `/lms/student/assignments`, submit a published assignment in staging, and confirm the assignment state changes.
6. Open `/lms/student/feedback` and `/lms/student/progress` and confirm empty/returned states render without console errors.

Failure handling:

- If a page returns 403, verify role permissions and classroom membership before treating it as a deployment fault.
- If a page returns 404 after migration, verify route cache and current artifact.
- If assignment or gradebook actions fail, check audit logs and validation errors before retrying.

## 13. Runbook Acceptance Criteria

- Common failures have clear checks.
- Queue/scheduler operations are documented.
- Sensitive data correction has controlled process.
- Report rebuild is documented.
- Invitation and gradebook troubleshooting are covered.
- Smoke checks cover organization, teacher, and student flows.
