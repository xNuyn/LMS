<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\ClassroomStatus;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonText;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * @return array{0: User, 1: Classroom, 2: Course, 3: Lesson}
 */
function createStudentRuntimeFixture(): array
{
    $company = Company::factory()->create();
    $student = User::factory()->create(['company_id' => null]);
    $teacher = User::factory()->create(['company_id' => $company->id]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'status' => ClassroomStatus::Active,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonths(3),
        'created_by' => $teacher->id,
    ]);
    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $company->id,
        'user_id' => $student->id,
        'position_code' => ClassroomPosition::Student,
        'status' => ClassroomMemberStatus::Active,
    ]);
    $course = Course::factory()->create([
        'company_id' => $company->id,
        'status' => ContentStatus::Published,
        'published_at' => now(),
    ]);
    $module = CourseModule::factory()->forCourse($course)->create([
        'status' => ContentStatus::Published,
    ]);
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'status' => ContentStatus::Published,
        'display_order' => 1,
    ]);
    LessonText::factory()->forLesson($lesson)->create([
        'body_md' => 'Lesson text',
    ]);
    $revision = CourseRevision::factory()->forCourse($course)->create([
        'company_id' => $company->id,
        'snapshot_json' => [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'subtitle' => $course->subtitle,
                'difficulty' => $course->difficulty,
                'estimated_duration_minutes' => $course->estimated_duration_minutes,
            ],
            'modules' => [[
                'id' => $module->id,
                'title' => $module->title,
                'display_order' => $module->display_order,
                'lessons' => [[
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'lesson_type' => $lesson->lesson_type->value,
                    'display_order' => $lesson->display_order,
                    'estimated_duration_minutes' => $lesson->estimated_duration_minutes,
                    'content' => [
                        'body_md' => 'Lesson text',
                    ],
                ]],
            ]],
        ],
    ]);
    ClassroomCourse::factory()->forClassroom($classroom)->create([
        'course_id' => $course->id,
        'course_revision_id' => $revision->id,
        'course_snapshot_json' => [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
            ],
            'revision' => [
                'id' => $revision->id,
                'revision_no' => $revision->revision_no,
                'title' => $revision->title,
            ],
            'snapshot' => $revision->snapshot_json,
        ],
        'status' => ClassroomCourseStatus::Active,
    ]);

    return [$student, $classroom, $course, $lesson];
}

function studentClassroomCourse(Classroom $classroom, Course $course): ClassroomCourse
{
    return ClassroomCourse::query()
        ->where('classroom_id', $classroom->id)
        ->where('course_id', $course->id)
        ->firstOrFail();
}

function studentCurriculumCourseRoute(Classroom $classroom, Course $course, bool $absolute = true): string
{
    return route('lms.student.classes.curriculum.show', [$classroom, studentClassroomCourse($classroom, $course)], $absolute);
}

function studentCurriculumLessonRoute(Classroom $classroom, Lesson $lesson, bool $absolute = true): string
{
    $course = Course::query()->findOrFail($lesson->course_id);

    return route('lms.student.classes.curriculum.lessons.show', [$classroom, studentClassroomCourse($classroom, $course), $lesson->id], $absolute);
}

function studentCurriculumLessonCompleteRoute(Classroom $classroom, Lesson $lesson, bool $absolute = true): string
{
    $course = Course::query()->findOrFail($lesson->course_id);

    return route('lms.student.classes.curriculum.lessons.complete', [$classroom, studentClassroomCourse($classroom, $course), $lesson->id], $absolute);
}

function syncStudentRuntimeSnapshot(Classroom $classroom, Course $course): ClassroomCourse
{
    $classroomCourse = studentClassroomCourse($classroom, $course);
    $course->load([
        'modules' => fn ($query) => $query->orderBy('display_order')->orderBy('title'),
        'lessons' => fn ($query) => $query
            ->with(['textContent', 'embedContent', 'flashcardBinding', 'slideshowBinding', 'quizBinding.quizVersion'])
            ->where('status', ContentStatus::Published->value)
            ->orderBy('display_order')
            ->orderBy('title'),
    ]);

    $snapshot = [
        'course' => [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'subtitle' => $course->subtitle,
            'description' => $course->description,
            'language' => $course->language,
            'difficulty' => $course->difficulty,
            'estimated_duration_minutes' => $course->estimated_duration_minutes,
        ],
        'modules' => $course->modules
            ->map(fn (CourseModule $module): array => [
                'id' => $module->id,
                'title' => $module->title,
                'description' => $module->description,
                'display_order' => $module->display_order,
                'lessons' => $course->lessons
                    ->where('module_id', $module->id)
                    ->map(fn (Lesson $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'slug' => $lesson->slug,
                        'lesson_type' => lmsTestEnumValue($lesson->getAttribute('lesson_type')),
                        'display_order' => $lesson->display_order,
                        'estimated_duration_minutes' => $lesson->estimated_duration_minutes,
                        'is_free_preview' => $lesson->is_free_preview,
                        'content' => lmsTestLessonSnapshotContent($lesson),
                    ])
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $module): bool => $module['lessons'] !== [])
            ->values()
            ->all(),
    ];
    $revision = CourseRevision::query()->find($classroomCourse->course_revision_id);
    $revision?->forceFill(['snapshot_json' => $snapshot])->save();

    $classroomCourse->forceFill([
        'course_snapshot_json' => [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
            ],
            'revision' => [
                'id' => $revision?->id,
                'revision_no' => $revision?->revision_no,
                'title' => $revision?->title,
            ],
            'snapshot' => $snapshot,
        ],
    ])->save();

    return $classroomCourse->refresh();
}

/**
 * @return array<string, mixed>
 */
function lmsTestLessonSnapshotContent(Lesson $lesson): array
{
    return match ($lesson->getAttribute('lesson_type')) {
        LessonType::Text => [
            'body_md' => data_get($lesson->getRelationValue('textContent'), 'body_md'),
        ],
        LessonType::Embed => [
            'embed_type' => data_get($lesson->getRelationValue('embedContent'), 'embed_type'),
            'embed_url' => data_get($lesson->getRelationValue('embedContent'), 'embed_url'),
            'title' => data_get($lesson->getRelationValue('embedContent'), 'title'),
            'metadata_json' => data_get($lesson->getRelationValue('embedContent'), 'metadata_json'),
        ],
        LessonType::Flashcard => [
            'cards' => data_get($lesson->getRelationValue('flashcardBinding'), 'flashcard_snapshot_json.cards', []),
        ],
        LessonType::Slideshow => [
            'slides' => data_get($lesson->getRelationValue('slideshowBinding'), 'slides_json', []),
        ],
        LessonType::Quiz => [
            'quiz_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_id'),
            'quiz_version_id' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_version_id'),
            'quiz_snapshot_json' => data_get($lesson->getRelationValue('quizBinding'), 'quiz_snapshot_json', []),
        ],
        default => [],
    };
}

function lmsTestEnumValue(mixed $value): mixed
{
    return $value instanceof BackedEnum ? $value->value : $value;
}
