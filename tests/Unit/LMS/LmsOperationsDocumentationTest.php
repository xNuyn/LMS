<?php

test('lms deployment design documents migration and rollback commands', function () {
    $deploymentDesign = file_get_contents(dirname(__DIR__, 3).'/docs/LMS/Requirements/12_Deployment-Design.md');

    expect($deploymentDesign)->toContain('php artisan migrate --force --step')
        ->and($deploymentDesign)->toContain('php artisan db:seed --class=Database\\\\Seeders\\\\LmsMasterDataSeeder --force')
        ->and($deploymentDesign)->toContain('php artisan lms:verify-database-workflows')
        ->and($deploymentDesign)->toContain('php artisan migrate:rollback --step=1 --force')
        ->and($deploymentDesign)->toContain('php artisan migrate:status');
});

test('lms operation runbook documents deployment smoke coverage', function () {
    $runbook = file_get_contents(dirname(__DIR__, 3).'/docs/LMS/Requirements/14_Operation-Runbook.md');

    expect($runbook)->toContain('php artisan route:list --name=lms --except-vendor')
        ->and($runbook)->toContain('tests/Feature/LMS/InertiaContractTest.php')
        ->and($runbook)->toContain('tests/Feature/LMS/AuthorizationPolicyTest.php')
        ->and($runbook)->toContain('/lms/teacher/dashboard')
        ->and($runbook)->toContain('/lms/student/classes')
        ->and($runbook)->toContain('Smoke checks cover organization, teacher, and student flows.');
});

test('lms operations docs define queue and scheduler handling', function () {
    $deploymentDesign = file_get_contents(dirname(__DIR__, 3).'/docs/LMS/Requirements/12_Deployment-Design.md');
    $runbook = file_get_contents(dirname(__DIR__, 3).'/docs/LMS/Requirements/14_Operation-Runbook.md');

    expect($deploymentDesign)->toContain('php artisan queue:work redis --queue=default --tries=3 --timeout=90 --sleep=3')
        ->and($deploymentDesign)->toContain('composer queue-smoke')
        ->and($deploymentDesign)->toContain('php artisan schedule:list --no-interaction')
        ->and($runbook)->toContain('No LMS-specific queued jobs are registered for the current MVP.')
        ->and($runbook)->toContain('Queue name: `default`.')
        ->and($runbook)->toContain('If a future LMS job is added');
});

test('lms readiness checklist records final verification commands and result', function () {
    $checklist = file_get_contents(dirname(__DIR__, 3).'/docs/LMS/Requirements/23_MVP-Readiness-Checklist.md');

    expect($checklist)->toContain('vendor/bin/pint --dirty --format agent')
        ->and($checklist)->toContain('composer analyse:php')
        ->and($checklist)->toContain('php artisan test --compact')
        ->and($checklist)->toContain('pnpm lint:check')
        ->and($checklist)->toContain('pnpm types:check')
        ->and($checklist)->toContain('pnpm build')
        ->and($checklist)->toContain('MVP hardening and operations verification is **Go**');
});
