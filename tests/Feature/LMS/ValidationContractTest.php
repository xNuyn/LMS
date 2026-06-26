<?php

use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionSubject;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsValidationPermissions(User $user, Permission ...$permissions): User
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

test('course create request validates title slug language difficulty and controlled status', function () {
    $company = Company::factory()->create();
    $author = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
    );
    Course::factory()->forCompany($company)->create(['slug' => 'n5-basics']);

    $this->actingAs($author)
        ->post(route('lms.courses.store'), [
            'title' => '',
            'slug' => 'n5-basics',
            'language' => str_repeat('j', 21),
            'difficulty' => str_repeat('n', 51),
            'estimated_duration_minutes' => 0,
            'status' => 'published',
        ])
        ->assertSessionHasErrors([
            'title',
            'slug',
            'language',
            'difficulty',
            'estimated_duration_minutes',
        ]);

    $this->assertDatabaseMissing('lms_courses', [
        'status' => 'published',
        'created_by' => $author->id,
    ]);
});

test('module create request validates course ownership and display order', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $otherCourse = Course::factory()->forCompany($otherCompany)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.modules.store', $course), [
            'title' => 'Invalid module',
            'display_order' => -1,
        ])
        ->assertSessionHasErrors(['display_order']);

    $this->actingAs($author)
        ->post(route('lms.courses.modules.store', $otherCourse), [
            'title' => 'Cross company module',
        ])
        ->assertForbidden();
});

test('lesson create request validates lesson type specific payload', function () {
    $company = Company::factory()->create();
    $author = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Reading lesson',
            'lesson_type' => 'text',
            'is_free_preview' => false,
        ])
        ->assertSessionHasErrors(['body_md']);

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Quiz lesson',
            'lesson_type' => 'quiz',
            'is_free_preview' => false,
        ])
        ->assertSessionHasErrors(['quiz_id', 'quiz_version_id']);
});

test('media attach request validates asset ownership and attachable target', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $manager = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsMediaManage,
    );
    $asset = MediaAsset::factory()->create(['company_id' => $company->id]);
    $otherCourse = Course::factory()->forCompany($otherCompany)->create();

    $this->actingAs($manager)
        ->post(route('lms.media.attach', $asset), [
            'attachable_type' => Course::class,
            'attachable_id' => $otherCourse->id,
            'confirm_attachable_exists' => true,
        ])
        ->assertSessionHasErrors(['attachable_id']);

    $this->actingAs($manager)
        ->post(route('lms.media.attach', $asset), [
            'attachable_type' => User::class,
            'attachable_id' => $manager->id,
            'confirm_attachable_exists' => true,
        ])
        ->assertSessionHasErrors(['attachable_type']);
});

todo('classroom create request validates code dates status and owner company');
todo('invitation request validates normalized email uniqueness while pending');

test('question request validates type choices answer key and taxonomy ownership', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
    );
    $otherSubject = QuestionSubject::factory()->forCompany($otherCompany)->create();

    $this->actingAs($author)
        ->post(route('lms.question-bank.store'), [
            'subject_id' => $otherSubject->id,
            'question_type' => 'single_choice',
            'prompt_md' => '',
            'points' => -1,
            'grading_method' => 'robot',
            'visibility' => 'secret',
        ])
        ->assertSessionHasErrors([
            'subject_id',
            'prompt_md',
            'choices_json',
            'points',
            'grading_method',
            'visibility',
        ]);
});

test('quiz settings request validates pass score time limit and attempt limit', function () {
    $company = Company::factory()->create();
    $author = grantLmsValidationPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
    );

    $this->actingAs($author)
        ->post(route('lms.quizzes.store'), [
            'title' => '',
            'quiz_type' => 'unknown',
            'visibility' => 'private',
            'time_limit_minutes' => 0,
            'attempt_limit' => 0,
            'available_from' => '2026-06-10 10:00:00',
            'available_until' => '2026-06-01 10:00:00',
            'pass_score' => -1,
            'grading_mode' => 'robot',
            'question_selection_mode' => 'fixed',
            'show_result_policy' => 'after_submit',
        ])
        ->assertSessionHasErrors([
            'title',
            'quiz_type',
            'time_limit_minutes',
            'attempt_limit',
            'available_until',
            'pass_score',
            'grading_mode',
        ]);
});

todo('assignment request validates source type source version due date and score bounds');
todo('submission request validates current attempt file limits and markdown body');
todo('grade request validates score bounds status and rubric consistency');
todo('checkin request validates question schema open close dates and target context');
todo('report request validates filters date ranges and allowed dimensions');
