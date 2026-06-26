<?php

use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Bookmark;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\Note;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\Submission;
use Spatie\Permission\Models\Permission as SpatiePermission;

if (! function_exists('grantLmsClassroomPermissions')) {
    function grantLmsClassroomPermissions(User $user, Permission ...$permissions): User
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
}

test('lms classroom policies enforce company scoped management permissions', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsClassroomView,
        Permission::LmsClassroomUpdate,
        Permission::LmsClassroomArchive,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $otherClassroom = Classroom::factory()->create(['company_id' => $otherCompany->id]);

    expect($manager->can('view', $classroom))->toBeTrue()
        ->and($manager->can('update', $classroom))->toBeTrue()
        ->and($manager->can('archive', $classroom))->toBeTrue()
        ->and($manager->can('view', $otherClassroom))->toBeFalse()
        ->and($manager->can('update', $otherClassroom))->toBeFalse();
});

test('active classroom members can access student classroom and assignment context', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $outsider = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    expect($learner->can('view', $classroom))->toBeTrue()
        ->and($learner->can('view', $assignment))->toBeTrue()
        ->and($outsider->can('view', $classroom))->toBeFalse()
        ->and($outsider->can('view', $assignment))->toBeFalse();
});

test('draft classroom is not learner visible even for active student members', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Draft,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    expect($learner->can('view', $classroom))->toBeFalse()
        ->and($learner->can('view', $assignment))->toBeFalse();
});

test('submission and grade policies protect learner ownership and teacher grading', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $otherLearner = User::factory()->for($company)->create();
    $teacher = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsGradeManage,
    );
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $teacher->id,
        'position_code' => ClassroomPosition::Teacher,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Draft,
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Pending,
    ]);

    expect($learner->can('view', $submission))->toBeTrue()
        ->and($learner->can('submit', $submission))->toBeTrue()
        ->and($otherLearner->can('view', $submission))->toBeFalse()
        ->and($otherLearner->can('submit', $submission))->toBeFalse()
        ->and($teacher->can('view', $submission))->toBeTrue()
        ->and($teacher->can('update', $grade))->toBeTrue()
        ->and($learner->can('update', $grade))->toBeFalse();
});

test('classroom scoped learner records require active membership even for the owner', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create();

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Suspended,
    ]);

    $submission = Submission::factory()->forAssignment($assignment, $learner)->create([
        'status' => SubmissionStatus::Draft,
    ]);
    $grade = AssignmentGrade::factory()->forSubmission($submission)->create([
        'status' => AssignmentGradeStatus::Returned,
    ]);
    $progress = Progress::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'classroom_id' => $classroom->id,
    ]);

    expect($learner->can('view', $submission))->toBeFalse()
        ->and($learner->can('submit', $submission))->toBeFalse()
        ->and($learner->can('cancel', $submission))->toBeFalse()
        ->and($learner->can('view', $grade))->toBeFalse()
        ->and($learner->can('view', $progress))->toBeFalse();
});

test('classroom assignment create policy supports class based authorization checks', function () {
    $company = Company::factory()->create();
    $manager = grantLmsClassroomPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsAssignmentManage,
    );
    $staff = User::factory()->for($company)->create();

    expect($manager->can('create', ClassroomAssignment::class))->toBeTrue()
        ->and($staff->can('create', ClassroomAssignment::class))->toBeFalse();
});

test('student notes and bookmarks are owner scoped to active classroom membership', function () {
    $company = Company::factory()->create();
    $learner = User::factory()->for($company)->create();
    $otherLearner = User::factory()->for($company)->create();
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create();

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'user_id' => $learner->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);

    $bookmark = Bookmark::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'lesson_id' => $lesson->id,
        'classroom_id' => $classroom->id,
    ]);
    $note = Note::factory()->create([
        'company_id' => $company->id,
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'lesson_id' => $lesson->id,
        'classroom_id' => $classroom->id,
    ]);

    expect($learner->can('view', $bookmark))->toBeTrue()
        ->and($learner->can('update', $note))->toBeTrue()
        ->and($otherLearner->can('view', $bookmark))->toBeFalse()
        ->and($otherLearner->can('update', $note))->toBeFalse();
});
