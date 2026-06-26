<?php

use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\EnrollmentSourceType;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Enrollment;
use Modules\LMS\Models\Submission;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\Models\Role as SpatieRole;

function grantLmsAuthorizationPermissions(User $user, Permission ...$permissions): User
{
    foreach ($permissions as $permission) {
        SpatiePermission::findOrCreate($permission->value);
    }

    $user->givePermissionTo(array_map(
        static fn (Permission $permission): string => $permission->value,
        $permissions,
    ));

    return $user;
}

function attachLmsClassroomMember(User $user, Classroom $classroom, ClassroomPosition $position, ClassroomMemberStatus $status = ClassroomMemberStatus::Active): ClassroomMember
{
    return ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $user->id,
        'position_code' => $position,
        'status' => $status,
    ]);
}

test('super admin can access LMS records across companies when granted LMS abilities', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $admin = grantLmsAuthorizationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
        Permission::LmsClassroomArchive,
    );
    SpatieRole::findOrCreate(Role::SuperAdmin->value);
    $admin->assignRole(Role::SuperAdmin->value);

    $course = Course::factory()->forCompany($otherCompany)->create([
        'status' => ContentStatus::Draft,
    ]);
    $classroom = Classroom::factory()->create(['company_id' => $otherCompany->id]);

    expect($admin->can('view', $course))->toBeTrue()
        ->and($admin->can('update', $course))->toBeTrue()
        ->and($admin->can('publish', $course))->toBeTrue()
        ->and($admin->can('view', $classroom))->toBeTrue()
        ->and($admin->can('update', $classroom))->toBeTrue()
        ->and($admin->can('archive', $classroom))->toBeTrue();
});

test('company admin can manage LMS records within their company only', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $admin = grantLmsAuthorizationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
        Permission::LmsAssignmentManage,
        Permission::LmsGradeManage,
    );
    $course = Course::factory()->forCompany($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();
    $grade = AssignmentGrade::factory()->create([
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'assignment_id' => $assignment->id,
    ]);
    $otherCourse = Course::factory()->forCompany($otherCompany)->create();
    $otherClassroom = Classroom::factory()->create(['company_id' => $otherCompany->id]);
    $otherAssignment = ClassroomAssignment::factory()->forClassroom($otherClassroom)->create();
    $otherGrade = AssignmentGrade::factory()->create([
        'company_id' => $otherCompany->id,
        'classroom_id' => $otherClassroom->id,
        'assignment_id' => $otherAssignment->id,
    ]);

    expect($admin->can('view', $course))->toBeTrue()
        ->and($admin->can('update', $course))->toBeTrue()
        ->and($admin->can('view', $classroom))->toBeTrue()
        ->and($admin->can('createForClassroom', [ClassroomAssignment::class, $classroom]))->toBeTrue()
        ->and($admin->can('update', $assignment))->toBeTrue()
        ->and($admin->can('update', $grade))->toBeTrue()
        ->and($admin->can('view', $otherCourse))->toBeFalse()
        ->and($admin->can('view', $otherClassroom))->toBeFalse()
        ->and($admin->can('update', $otherAssignment))->toBeFalse()
        ->and($admin->can('update', $otherGrade))->toBeFalse();
});

test('teacher can manage own classroom assignments and gradebook without organization permissions', function () {
    $company = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $course = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Draft,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Draft,
    ]);
    $submission = Submission::factory()->forAssignment($assignment, $learner)->create();
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    attachLmsClassroomMember($teacher, $classroom, ClassroomPosition::Teacher);

    expect($teacher->can('createForClassroom', [ClassroomAssignment::class, $classroom]))->toBeTrue()
        ->and($teacher->can('update', $assignment))->toBeTrue()
        ->and($teacher->can('publish', $assignment))->toBeTrue()
        ->and($teacher->can('view', $grade))->toBeTrue()
        ->and($teacher->can('update', $grade))->toBeTrue()
        ->and($teacher->can('returnFeedback', $grade))->toBeTrue()
        ->and($teacher->can('publish', $course))->toBeFalse();
});

test('assistant can support assigned classroom without changing course publication', function () {
    $company = Company::factory()->create();
    $assistant = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $course = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Draft,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Draft,
    ]);

    attachLmsClassroomMember($assistant, $classroom, ClassroomPosition::AssistantTeacher);

    expect($assistant->can('createForClassroom', [ClassroomAssignment::class, $classroom]))->toBeTrue()
        ->and($assistant->can('publish', $assignment))->toBeTrue()
        ->and($assistant->can('publish', $course))->toBeFalse();
});

test('learner can access only enrolled classroom courses', function () {
    [$student, $classroom, $course] = createStudentRuntimeFixture();
    $outsider = User::factory()->create(['company_id' => null]);

    $this->actingAs($student)
        ->get(route('lms.student.classes.courses.show', [$classroom, $course]))
        ->assertRedirect(studentCurriculumCourseRoute($classroom, $course));

    $this->actingAs($outsider)
        ->get(route('lms.student.classes.courses.show', [$classroom, $course]))
        ->assertForbidden();
});

test('direct learner can access only own direct enrollment record', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->create(['company_id' => null]);
    $otherLearner = User::factory()->create(['company_id' => null]);
    $course = Course::factory()->published()->create(['company_id' => $company->id]);
    $enrollment = Enrollment::factory()->create([
        'company_id' => null,
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'classroom_id' => null,
        'classroom_course_id' => null,
        'source_type' => EnrollmentSourceType::Direct,
    ]);

    expect($learner->can('view', $enrollment))->toBeTrue()
        ->and($otherLearner->can('view', $enrollment))->toBeFalse();
});

test('guest user cannot access LMS management endpoints', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'dashboard' => ['lms.dashboard'],
    'classrooms' => ['lms.classrooms.index'],
    'courses' => ['lms.courses.index'],
    'media' => ['lms.media.index'],
]);

test('cross-company LMS record access is forbidden through nested classroom assignment routes', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $teacher = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $otherClassroom = Classroom::factory()->create(['company_id' => $otherCompany->id]);
    $assignment = ClassroomAssignment::factory()->forClassroom($otherClassroom)->create([
        'status' => AssignmentStatus::Draft,
    ]);

    attachLmsClassroomMember($teacher, $classroom, ClassroomPosition::Teacher);

    $this->actingAs($teacher)
        ->post(route('lms.classrooms.assignments.publish', [$classroom, $assignment]))
        ->assertForbidden();

    expect($assignment->fresh()->status)->toBe(AssignmentStatus::Draft);
});

test('archived classroom mutation is forbidden except for permitted restore action', function () {
    $company = Company::factory()->create();
    $manager = grantLmsAuthorizationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomUpdate,
        Permission::LmsClassroomArchive,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Archived,
    ]);

    expect($manager->can('update', $classroom))->toBeFalse()
        ->and($manager->can('archive', $classroom))->toBeFalse()
        ->and($manager->can('restore', $classroom))->toBeTrue();
});
