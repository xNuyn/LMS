<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Permission as SpatiePermission;

test('core permission enum contains every accepted lms permission name', function () {
    foreach (acceptedLmsPermissionNames() as $permission) {
        expect(Permission::values())->toContain($permission);
    }
});

test('role permission seeder creates every accepted lms permission with web guard', function () {
    $this->seed(DatabaseSeeder::class);

    expect(SpatiePermission::query()
        ->whereIn('name', acceptedLmsPermissionNames())
        ->where('guard_name', 'web')
        ->pluck('name')
        ->all())->toEqualCanonicalizing(acceptedLmsPermissionNames());
});

test('super admin receives every lms permission', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    foreach (acceptedLmsPermissionNames() as $permission) {
        expect($admin->can($permission))->toBeTrue($permission);
    }
});

test('company admin receives every company scoped lms permission', function () {
    $this->seed(DatabaseSeeder::class);

    $companyAdmin = User::query()->where('email', 'company.admin@example.com')->firstOrFail();

    foreach (companyScopedLmsPermissionNames() as $permission) {
        expect($companyAdmin->can($permission))->toBeTrue($permission);
    }

    expect($companyAdmin->can(Permission::LmsAuditView->value))->toBeFalse();
});

test('manager receives dashboard content classroom member assignment grade and report permissions', function () {
    $this->seed(DatabaseSeeder::class);

    $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();

    foreach (managerLmsPermissionNames() as $permission) {
        expect($manager->can($permission))->toBeTrue($permission);
    }

    expect($manager->can(Permission::LmsReportOrganizationView->value))->toBeFalse()
        ->and($manager->can(Permission::LmsAuditView->value))->toBeFalse();
});

test('staff receives only explicit lms operational permissions assigned by admin', function () {
    $this->seed(DatabaseSeeder::class);

    $staff = User::query()->where('email', 'staff@example.com')->firstOrFail();

    foreach (acceptedLmsPermissionNames() as $permission) {
        expect($staff->can($permission))->toBeFalse($permission);
    }
});

test('guest receives no organization management lms permissions', function () {
    $this->seed(DatabaseSeeder::class);

    $guest = User::query()->where('email', 'guest@example.com')->firstOrFail();

    foreach (acceptedLmsPermissionNames() as $permission) {
        expect($guest->can($permission))->toBeFalse($permission);
    }
});

test('lms permission names stay stable and use lms dot prefix', function () {
    foreach (acceptedLmsPermissionNames() as $permission) {
        expect($permission)->toStartWith('lms.');
    }
});

test('lms permission matrix contains no optional unresolved mvp permission', function () {
    expect(acceptedLmsPermissionNames())->toHaveCount(17);
});

test('classroom position seed covers every accepted position code', function () {
    $this->seed(DatabaseSeeder::class);

    $classroomId = DB::table('lms_classrooms')->where('code', 'JPN-N5-MORNING')->value('id');

    expect(DB::table('lms_classroom_members')
        ->where('classroom_id', $classroomId)
        ->pluck('position_code')
        ->unique()
        ->values()
        ->all())->toEqualCanonicalizing([
            'assistant_teacher',
            'class_monitor',
            'observer',
            'student',
            'supervisor',
            'teacher',
        ]);
});

todo('student learning access does not require organization management lms permissions');
todo('classroom position teacher has classroom home member invitation curriculum assignment grade and dashboard capabilities');
todo('classroom position assistant teacher can support operations without managing member positions');
todo('classroom position supervisor can review classroom dashboard and submissions without grading');
todo('classroom position class monitor has limited member visibility and no management mutation');
todo('classroom position student can learn submit assignments and view own feedback only');
todo('classroom position observer can view classroom dashboard without learner mutation access');
todo('unknown classroom position denies all non-public classroom capabilities');
todo('inactive classroom member loses classroom position capabilities');
todo('removed classroom member cannot access classroom runtime through stale membership');
todo('mixed role user resolves permission from current classroom context not global position leakage');
todo('organization permission can authorize company scoped classroom management without classroom membership');
todo('classroom position can authorize assigned classroom operation without organization management permission');
todo('route middleware protects every lms management route with auth and authorization');
todo('public invitation route allows token validation before authenticated classroom membership creation');
todo('policy result and inertia can props match for course authoring actions');
todo('policy result and inertia can props match for classroom member actions');
todo('policy result and inertia can props match for assignment gradebook actions');
todo('policy result and inertia can props match for student learning actions');
todo('policy result and inertia can props match for organization reporting actions');
todo('cross company user cannot gain access through matching permission name alone');
todo('company null direct learner can only access own direct learning records');
todo('audit or security permission is required before viewing lms audit records');

/**
 * @return list<string>
 */
function acceptedLmsPermissionNames(): array
{
    return [
        Permission::LmsDashboardView->value,
        Permission::LmsContentView->value,
        Permission::LmsContentCreate->value,
        Permission::LmsContentUpdate->value,
        Permission::LmsContentPublish->value,
        Permission::LmsContentArchive->value,
        Permission::LmsMediaManage->value,
        Permission::LmsClassroomView->value,
        Permission::LmsClassroomCreate->value,
        Permission::LmsClassroomUpdate->value,
        Permission::LmsClassroomArchive->value,
        Permission::LmsMemberManage->value,
        Permission::LmsAssignmentManage->value,
        Permission::LmsGradeManage->value,
        Permission::LmsReportTeacherView->value,
        Permission::LmsReportOrganizationView->value,
        Permission::LmsAuditView->value,
    ];
}

/**
 * @return list<string>
 */
function companyScopedLmsPermissionNames(): array
{
    return array_values(array_diff(acceptedLmsPermissionNames(), [
        Permission::LmsAuditView->value,
    ]));
}

/**
 * @return list<string>
 */
function managerLmsPermissionNames(): array
{
    return array_values(array_diff(companyScopedLmsPermissionNames(), [
        Permission::LmsReportOrganizationView->value,
    ]));
}
