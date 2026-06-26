# 12_Deployment-Design.md - LMS Deployment Design

Project: LMS Rebuild  
Document Type: Deployment Design  
Version: v1.0 Production Draft  
Status: Draft for Review  
Created: 2026-05-19

---

## 1. Purpose

This document defines deployment considerations for the LMS module.

It assumes the base Laravel/Inertia application already has deployment flow.

## 2. Required Services

Depending on enabled features, LMS may require:

- Database.
- Queue worker.
- Scheduler.
- File storage.
- Cache.
- Mail/notification service.

No AI/RAG service is required for LMS baseline.

## 3. Environment Variables

Potential LMS-related environment settings:

```text
LMS_ENABLED=true
LMS_MEDIA_DISK=private
LMS_INVITATION_EXPIRE_DAYS=7
LMS_REMINDER_ENABLED=true
LMS_CHECKIN_ENABLED=true
LMS_REPORT_CACHE_TTL=300
LMS_MAX_MEDIA_UPLOAD_MB=50
```

Exact names should follow project conventions.

## 4. Migration Strategy

Deployment steps:

1. Put application in maintenance mode if required.
2. Backup database.
3. Deploy code.
4. Run LMS migrations.
5. Run seeders for LMS system values if needed.
6. Clear config/cache/routes.
7. Restart queue workers.
8. Run smoke checks.
9. Disable maintenance mode if used.

Production command checklist:

```bash
php artisan down --render="errors::503" --retry=60
php artisan config:cache
php artisan route:cache
php artisan event:cache
php artisan migrate --force --step
php artisan db:seed --class=Database\\Seeders\\LmsMasterDataSeeder --force
php artisan optimize:clear
php artisan queue:restart
php artisan lms:verify-database-workflows
php artisan up
```

Notes:

- Run the seed command only for LMS master data and permissions. Demo data seeders must not run in production unless explicitly approved for a non-production environment.
- Use `--step` for LMS release migrations so a targeted rollback is possible if verification fails before user traffic resumes.
- Take a database snapshot before `php artisan migrate --force --step`; rollback commands do not remove data written after deployment.

## 5. Seeder Strategy

Potential seeders:

- LMS classroom positions.
- LMS content statuses.
- LMS lesson types.
- LMS question types.
- LMS default feedback templates.
- LMS permission definitions if permissions are seeded by module.

## 6. Queue / Scheduler Usage

Queue jobs may include:

- Send classroom invitation email.
- Send reminders.
- Refresh reporting summaries.
- Process media uploads if async.
- Rebuild engagement summaries.

Scheduler may include:

- Reminder scan.
- Engagement summary refresh.
- Report summary refresh.
- Expire old invitations.

MVP queue/scheduler configuration:

- Current LMS MVP does not register LMS-specific queued jobs.
- Current scheduler output is expected to be `No scheduled tasks have been defined.` until reminders, engagement refresh, or report snapshots are promoted.
- Keep the default queue worker enabled because the application provides a queue smoke job and future LMS notifications may use the `default` queue.
- Production worker command:

```bash
php artisan queue:work redis --queue=default --tries=3 --timeout=90 --sleep=3
```

- Local smoke command:

```bash
composer queue-smoke
php artisan queue:failed
php artisan schedule:list --no-interaction
```

Failure handling:

```bash
php artisan queue:failed
php artisan queue:retry all
php artisan queue:forget <failed-job-id>
php artisan queue:restart
```

Do not add scheduler entries for LMS reminders, engagement summaries, or report snapshots until the corresponding jobs are implemented and have idempotency tests.

## 7. Storage Usage

Media storage:

- Use private disk by default.
- Validate file size.
- Validate MIME type.
- Use temporary URLs or controlled download route.
- Avoid public paths for private learning material.

## 8. Cache Usage

Cache may be used for:

- Dashboard metrics.
- Permission-derived navigation.
- Report summaries.
- Static options such as lesson types and question types.

Cache invalidation should be defined when:

- Assignment submitted.
- Grade returned.
- Classroom member changes.
- Course published.
- Engagement event recorded.

## 9. Rollback Considerations

Rollback should consider:

- Database migration rollback safety.
- Whether new data was written after migration.
- Whether queues are running new job classes.
- Whether frontend route references changed.
- Whether seeded enum/code values are required by app.

High-risk rollback areas:

- Gradebook.
- Submissions.
- Invitations.
- Published course revisions.

Rollback decision tree:

1. If migrations have not run, redeploy the previous artifact and skip database rollback.
2. If migrations ran and smoke checks failed before traffic resumed, run the rollback command for the exact release step count.
3. If users or queue workers wrote LMS data after migrations, prefer a forward fix or restore from snapshot after incident approval.

Rollback command checklist:

```bash
php artisan down --render="errors::503" --retry=60
php artisan queue:restart
php artisan migrate:rollback --step=1 --force
php artisan optimize:clear
php artisan lms:verify-database-workflows
php artisan up
```

Rollback verification must confirm:

- `php artisan migrate:status` matches the expected previous release.
- `php artisan route:list --name=lms --except-vendor` still resolves LMS routes in the deployed artifact.
- Existing course revisions, classroom memberships, invitations, submissions, and grades remain readable.
- New queue workers have stopped before the previous artifact is restored.

## 10. Post-Deployment Verification

Smoke checks:

- LMS dashboard loads.
- Course list loads.
- Classroom list loads.
- Create course permission works.
- Create classroom permission works.
- Invite flow can send email or queue job.
- Learner can accept invitation in test environment.
- Assignment create/submit/grade happy path works.
- Teacher dashboard loads with scoped data.
- Organization dashboard loads with scoped data.

## 11. Monitoring

Monitor:

- Application errors.
- Queue failures.
- Mail failures.
- Scheduler failures.
- Slow dashboard queries.
- Failed media access.
- Failed invitation accept attempts.
- Permission denied spikes.

## 12. Acceptance Criteria

- LMS deployment has checklist.
- Migrations and seeders are documented.
- Queue/scheduler dependencies are documented.
- Rollback risks are known.
- Smoke checks are executable.
