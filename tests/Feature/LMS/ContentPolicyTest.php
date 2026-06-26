<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\Submission;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsContentPermissions(User $user, Permission ...$permissions): User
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

test('lms content policies deny cross company resources', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $user = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
        Permission::LmsContentArchive,
    );
    $course = Course::factory()->forCompany($otherCompany)->create();

    expect($user->can('view', $course))->toBeFalse()
        ->and($user->can('update', $course))->toBeFalse()
        ->and($user->can('publish', $course))->toBeFalse()
        ->and($user->can('archive', $course))->toBeFalse();
});

test('lms content policies enforce permissions and draft lifecycle gates', function () {
    $company = Company::factory()->create();
    $user = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
        Permission::LmsContentArchive,
    );
    $draftCourse = Course::factory()->forCompany($company)->create();
    $draftModule = CourseModule::factory()->forCourse($draftCourse)->create();
    $draftLesson = Lesson::factory()->forCourseModule($draftCourse, $draftModule)->create();
    $publishedCourse = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Published,
    ]);
    $publishedModule = CourseModule::factory()->forCourse($publishedCourse)->create([
        'status' => ContentStatus::Published,
    ]);
    $publishedLesson = Lesson::factory()->forCourseModule($publishedCourse, $publishedModule)->create([
        'status' => ContentStatus::Published,
    ]);
    $archivedCourse = Course::factory()->forCompany($company)->create([
        'status' => ContentStatus::Archived,
    ]);
    $archivedModule = CourseModule::factory()->forCourse($archivedCourse)->create([
        'status' => ContentStatus::Archived,
    ]);
    $archivedLesson = Lesson::factory()->forCourseModule($archivedCourse, $archivedModule)->create([
        'status' => ContentStatus::Archived,
    ]);
    $revision = CourseRevision::factory()->forCourse($draftCourse)->create();
    $publishedQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => ContentStatus::Published,
    ]);
    $archivedQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => ContentStatus::Archived,
    ]);
    $draftQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
    ]);

    expect($user->can('viewAny', Course::class))->toBeTrue()
        ->and($user->can('create', Course::class))->toBeTrue()
        ->and($user->can('update', $draftCourse))->toBeTrue()
        ->and($user->can('publish', $draftCourse))->toBeTrue()
        ->and($user->can('archive', $draftCourse))->toBeTrue()
        ->and($user->can('restore', $draftCourse))->toBeFalse()
        ->and($user->can('update', $draftModule))->toBeTrue()
        ->and($user->can('update', $draftLesson))->toBeTrue()
        ->and($user->can('update', $publishedCourse))->toBeTrue()
        ->and($user->can('publish', $publishedCourse))->toBeTrue()
        ->and($user->can('update', $publishedModule))->toBeTrue()
        ->and($user->can('update', $publishedLesson))->toBeTrue()
        ->and($user->can('update', $archivedCourse))->toBeFalse()
        ->and($user->can('publish', $archivedCourse))->toBeFalse()
        ->and($user->can('update', $archivedModule))->toBeFalse()
        ->and($user->can('update', $archivedLesson))->toBeFalse()
        ->and($user->can('view', $revision))->toBeTrue()
        ->and($user->can('update', $revision))->toBeFalse()
        ->and($user->can('update', $publishedQuiz))->toBeTrue()
        ->and($user->can('publish', $publishedQuiz))->toBeTrue()
        ->and($user->can('update', $archivedQuiz))->toBeFalse()
        ->and($user->can('publish', $archivedQuiz))->toBeFalse()
        ->and($user->can('publish', $draftQuestion))->toBeTrue();
});

test('lms course authoring policies deny cross company module lesson and revision resources', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $user = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentArchive,
    );
    $course = Course::factory()->forCompany($otherCompany)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create();
    $revision = CourseRevision::factory()->forCourse($course)->create();

    expect($user->can('view', $module))->toBeFalse()
        ->and($user->can('update', $module))->toBeFalse()
        ->and($user->can('archive', $module))->toBeFalse()
        ->and($user->can('view', $lesson))->toBeFalse()
        ->and($user->can('update', $lesson))->toBeFalse()
        ->and($user->can('archive', $lesson))->toBeFalse()
        ->and($user->can('view', $revision))->toBeFalse()
        ->and($user->can('archive', $revision))->toBeFalse();
});

test('lms media policy separates content view from media management', function () {
    $company = Company::factory()->create();
    $viewer = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $manager = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $asset = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'uploaded_by' => $manager->id,
    ]);

    expect($viewer->can('view', $asset))->toBeTrue()
        ->and($viewer->can('update', $asset))->toBeFalse()
        ->and($manager->can('view', $asset))->toBeTrue()
        ->and($manager->can('update', $asset))->toBeTrue()
        ->and($manager->can('delete', $asset))->toBeTrue();
});

test('lms assessment policies deny cross company quiz and version resources', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $user = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create(['company_id' => $otherCompany->id]);
    $question = QuestionBankQuestion::factory()->create(['company_id' => $otherCompany->id]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create();
    $quizVersion = QuizVersion::factory()->forQuiz($quiz)->create();
    $item = QuizQuestionItem::factory()->forQuiz($quiz)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
    ]);

    expect($user->can('view', $quiz))->toBeFalse()
        ->and($user->can('update', $quiz))->toBeFalse()
        ->and($user->can('publish', $quiz))->toBeFalse()
        ->and($user->can('view', $question))->toBeFalse()
        ->and($user->can('view', $questionVersion))->toBeFalse()
        ->and($user->can('view', $quizVersion))->toBeFalse()
        ->and($user->can('update', $item))->toBeFalse();
});

test('lms dashboard can props match content policies', function () {
    $company = Company::factory()->create();
    $user = grantLmsContentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsDashboardView,
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsMediaManage,
        Permission::LmsClassroomView,
        Permission::LmsClassroomCreate,
        Permission::LmsAssignmentManage,
        Permission::LmsGradeManage,
        Permission::LmsReportTeacherView,
    );
    Course::factory()->forCompany($company)->published()->create();
    Course::factory()->forCompany($company)->create();
    Quiz::factory()->create(['company_id' => $company->id]);
    QuestionBankQuestion::factory()->create(['company_id' => $company->id]);
    MediaAsset::factory()->create(['company_id' => $company->id, 'uploaded_by' => $user->id]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'status' => AssignmentStatus::Published,
        'due_at' => now()->subDay(),
    ]);
    Submission::factory()->forAssignment($assignment, $user)->create([
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('lms.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/dashboard/index', false)
            ->where('can.viewDashboard', true)
            ->where('can.viewCourses', $user->can('viewAny', Course::class))
            ->where('can.createCourses', $user->can('create', Course::class))
            ->where('can.viewClassrooms', $user->can('viewAny', Classroom::class))
            ->where('can.createClassrooms', $user->can('create', Classroom::class))
            ->where('can.manageAssignments', $user->can('create', ClassroomAssignment::class))
            ->where('can.manageGrades', true)
            ->where('can.viewQuizzes', $user->can('viewAny', Quiz::class))
            ->where('can.createQuizzes', $user->can('create', Quiz::class))
            ->where('can.viewQuestionBank', $user->can('viewAny', QuestionBankQuestion::class))
            ->where('can.createQuestionBank', $user->can('create', QuestionBankQuestion::class))
            ->where('can.viewMedia', $user->can('viewAny', MediaAsset::class))
            ->where('can.manageMedia', $user->can('create', MediaAsset::class))
            ->where('can.viewTeacherReports', true)
            ->where('can.viewOrganizationReports', false)
            ->where('summary.courses', 2)
            ->where('summary.publishedCourses', 1)
            ->where('summary.classrooms', 1)
            ->where('summary.activeClassrooms', 1)
            ->where('summary.assignments', 1)
            ->where('summary.openAssignments', 1)
            ->where('summary.overdueAssignments', 1)
            ->where('summary.quizzes', 1)
            ->where('summary.questionBank', 1)
            ->where('summary.mediaAssets', 1)
            ->where('summary.ungradedSubmissions', 1)
        );
});
