<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonFlashcardBinding;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\LessonText;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsCourseManagementPermissions(User $user, Permission ...$permissions): User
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

test('course list backend is scoped to the author company', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $visibleCourse = Course::factory()->forCompany($company)->create([
        'title' => 'Japanese N5 Foundations',
        'slug' => 'japanese-n5-foundations',
    ]);
    Course::factory()->forCompany($otherCompany)->create([
        'title' => 'Other Company Course',
    ]);

    $this->actingAs($author)
        ->get(route('lms.courses.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/courses/index', false)
            ->where('courses.data.0.id', $visibleCourse->id)
            ->where('courses.data.0.title', 'Japanese N5 Foundations')
            ->where('courses.meta.total', 1)
            ->where('can.viewCourses', true)
            ->where('can.createCourse', true)
        );
});

test('course list backend supports authoring filters and page size', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $matchingCourse = Course::factory()->forCompany($company)->create([
        'title' => 'Japanese N5 Listening',
        'language' => 'ja',
        'difficulty' => 'n5',
        'status' => 'published',
    ]);
    Course::factory()->forCompany($company)->create([
        'title' => 'Korean Beginner',
        'language' => 'ko',
        'difficulty' => 'beginner',
        'status' => 'published',
    ]);
    Course::factory()->forCompany($company)->create([
        'title' => 'Japanese N4 Reading',
        'language' => 'ja',
        'difficulty' => 'n4',
        'status' => 'draft',
    ]);

    $this->actingAs($author)
        ->get(route('lms.courses.index', [
            'q' => 'Listening',
            'status' => 'published',
            'language' => 'ja',
            'difficulty' => 'n5',
            'per_page' => 20,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/courses/index', false)
            ->where('courses.data.0.id', $matchingCourse->id)
            ->where('courses.meta.total', 1)
            ->where('courses.meta.perPage', 20)
            ->where('filters.q', 'Listening')
            ->where('filters.status', 'published')
            ->where('filters.language', 'ja')
            ->where('filters.difficulty', 'n5')
            ->where('filters.perPage', 20)
            ->where('options.languages.0.value', 'ja')
            ->where('options.languages.0.label', 'Japanese')
            ->where('options.difficulties.0.value', 'beginner')
        );
});

test('course detail backend returns ordered authoring structure and denies cross company access', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
        Permission::LmsContentArchive,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Japanese Conversation Starter',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create([
        'title' => 'Aisatsu',
        'display_order' => 1,
    ]);
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'title' => 'Greetings in class',
        'display_order' => 1,
    ]);
    $revision = CourseRevision::factory()->forCourse($course)->create([
        'revision_no' => 1,
        'title' => 'Initial publish',
        'published_by' => $author->id,
    ]);
    $otherCourse = Course::factory()->forCompany($otherCompany)->create();

    $this->actingAs($author)
        ->get(route('lms.courses.show', $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/courses/show', false)
            ->where('course.id', $course->id)
            ->where('course.modules.0.id', $module->id)
            ->where('course.lessons.0.id', $lesson->id)
            ->where('course.revisions.0.id', $revision->id)
            ->where('can.createModule', true)
            ->where('can.createLesson', true)
            ->where('can.updateThisCourse', true)
            ->where('can.publishThisCourse', true)
            ->where('can.archiveThisCourse', true)
        );

    $this->actingAs($author)
        ->get(route('lms.courses.show', $otherCourse))
        ->assertForbidden();
});

test('lesson create page preselects a requested module from the current course', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $firstModule = CourseModule::factory()->forCourse($course)->create([
        'title' => 'First module',
        'display_order' => 1,
    ]);
    $secondModule = CourseModule::factory()->forCourse($course)->create([
        'title' => 'Second module',
        'display_order' => 2,
    ]);
    $otherCourse = Course::factory()->forCompany($otherCompany)->create();
    $foreignModule = CourseModule::factory()->forCourse($otherCourse)->create();
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'N5 Checkpoint',
    ]);
    $series = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'Minna no Nihongo',
    ]);
    $quiz->contentSeries()->attach($series->id, [
        'id' => (string) Str::uuid(),
        'company_id' => $company->id,
        'display_order' => 1,
        'is_primary' => true,
        'question_count' => 2,
        'metadata_json' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $quizVersion = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'items' => [
                ['id' => 'question-one'],
                ['id' => 'question-two'],
            ],
        ],
    ]);

    $this->actingAs($author)
        ->get(route('lms.courses.lessons.create', [
            'course' => $course,
            'module_id' => $secondModule->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/lessons/create', false)
            ->where('defaults.module_id', $secondModule->id)
            ->where('options.modules.0.value', $firstModule->id)
            ->where('options.modules.1.value', $secondModule->id)
            ->has('options.lessonTypes', 4)
            ->where('options.lessonTypes.0.value', 'text')
            ->where('options.lessonTypes.1.value', 'embed')
            ->where('options.lessonTypes.2.value', 'quiz')
            ->where('options.lessonTypes.3.value', 'flashcard')
            ->where('options.embedTypes.0.value', 'video')
            ->where('options.embedTypes.1.value', 'audio')
            ->where('options.embedTypes.2.value', 'iframe')
            ->where('options.quizVersions.0.value', $quizVersion->id)
            ->where('options.quizVersions.0.sourceTitle', 'N5 Checkpoint')
            ->where('options.quizVersions.0.questionCount', 2)
            ->where('options.quizVersions.0.series.0.value', $series->id)
            ->where('options.quizVersions.0.series.0.label', 'Minna no Nihongo')
        );

    $this->actingAs($author)
        ->get(route('lms.courses.lessons.create', [
            'course' => $course,
            'module_id' => $foreignModule->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/lessons/create', false)
            ->where('defaults.module_id', $firstModule->id)
        );
});

test('course edit page returns form defaults with summary counts', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Japanese Conversation Starter',
        'estimated_duration_minutes' => 180,
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    Lesson::factory()->forCourseModule($course, $module)->create();
    CourseRevision::factory()->forCourse($course)->create();

    $this->actingAs($author)
        ->get(route('lms.courses.edit', $course))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/courses/edit', false)
            ->where('course.id', $course->id)
            ->where('course.modulesCount', 1)
            ->where('course.lessonsCount', 1)
            ->where('course.revisionsCount', 1)
            ->where('defaults.title', 'Japanese Conversation Starter')
            ->where('defaults.estimated_duration_minutes', '180')
            ->where('can.updateThisCourse', true)
        );
});

test('course author can create a Japanese course draft scoped to their company', function () {
    Storage::fake('local');

    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $coverImage = UploadedFile::fake()->image('n5-cover.png', 1200, 630);

    $this->actingAs($author)
        ->post(route('lms.courses.store'), [
            'title' => 'Japanese N5 Kana Foundations',
            'subtitle' => 'Start reading Japanese',
            'description' => 'Hiragana and katakana essentials.',
            'language' => 'ja',
            'difficulty' => 'n5',
            'estimated_duration_minutes' => 180,
            'cover_image' => $coverImage,
        ])
        ->assertRedirect();

    $course = Course::query()
        ->where('company_id', $company->id)
        ->where('slug', 'japanese-n5-kana-foundations')
        ->firstOrFail();
    $cover = MediaAsset::query()->findOrFail($course->cover_media_id);

    Storage::disk('local')->assertExists($cover->path);

    expect($cover->company_id)->toBe($company->id)
        ->and($cover->asset_type)->toBe('image')
        ->and($cover->mime_type)->toBe('image/png')
        ->and($cover->uploaded_by)->toBe($author->id);

    $this->assertDatabaseHas('lms_courses', [
        'company_id' => $company->id,
        'title' => 'Japanese N5 Kana Foundations',
        'slug' => 'japanese-n5-kana-foundations',
        'cover_media_id' => $cover->id,
        'created_by' => $author->id,
        'updated_by' => $author->id,
        'status' => 'draft',
    ]);
});

test('course author can update course metadata without changing another company course', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Original Japanese Course',
        'slug' => 'original-japanese-course',
    ]);
    $otherCourse = Course::factory()->forCompany($otherCompany)->create([
        'title' => 'Other Course',
        'slug' => 'other-course',
    ]);

    $this->actingAs($author)
        ->patch(route('lms.courses.update', $course), [
            'title' => 'Updated Japanese Course',
            'slug' => 'updated-japanese-course',
            'subtitle' => 'Updated subtitle',
            'description' => 'Updated description',
            'language' => 'ja',
            'difficulty' => 'n4',
            'estimated_duration_minutes' => 240,
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $this->assertDatabaseHas('lms_courses', [
        'id' => $course->id,
        'title' => 'Updated Japanese Course',
        'slug' => 'updated-japanese-course',
        'updated_by' => $author->id,
    ]);

    $this->actingAs($author)
        ->patch(route('lms.courses.update', $otherCourse), [
            'title' => 'Forbidden Update',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('lms_courses', [
        'id' => $otherCourse->id,
        'title' => 'Other Course',
    ]);
});

test('course slug is unique per company and reusable across companies', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
    );
    Course::factory()->forCompany($company)->create(['slug' => 'shared-slug']);
    Course::factory()->forCompany($otherCompany)->create(['slug' => 'shared-slug']);

    $this->actingAs($author)
        ->post(route('lms.courses.store'), [
            'title' => 'Duplicate',
            'slug' => 'shared-slug',
        ])
        ->assertSessionHasErrors('slug');

    $this->actingAs($author)
        ->post(route('lms.courses.store'), [
            'title' => 'Unique',
            'slug' => 'company-unique-slug',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_courses', [
        'company_id' => $company->id,
        'slug' => 'company-unique-slug',
    ]);
});

test('course author can attach replace and archive course without deleting learner history', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentArchive,
    );
    $course = Course::factory()->forCompany($company)->create();
    $replacementCover = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'image',
    ]);

    $this->actingAs($author)
        ->patch(route('lms.courses.update', $course), [
            'title' => $course->title,
            'slug' => $course->slug,
            'cover_media_id' => $replacementCover->id,
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $this->assertDatabaseHas('lms_courses', [
        'id' => $course->id,
        'cover_media_id' => $replacementCover->id,
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.archive', $course), [
            'confirm_archive' => true,
        ])
        ->assertRedirect(route('lms.courses.index'));

    $this->assertDatabaseHas('lms_courses', [
        'id' => $course->id,
        'status' => 'archived',
    ]);
    expect($course->fresh())->not->toBeNull();
});
test('course author can add modules and reorder them deterministically', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.modules.store', $course), [
            'title' => 'Kana Basics',
            'description' => 'Hiragana and katakana',
            'display_order' => 2,
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $first = CourseModule::factory()->forCourse($course)->create([
        'title' => 'Greetings',
        'display_order' => 1,
    ]);
    $second = CourseModule::query()->where('title', 'Kana Basics')->firstOrFail();

    $this->actingAs($author)
        ->patch(route('lms.courses.modules.reorder', $course), [
            'modules' => [
                ['id' => $second->id, 'display_order' => 1],
                ['id' => $first->id, 'display_order' => 2],
            ],
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    expect($second->fresh()->display_order)->toBe(1)
        ->and($first->fresh()->display_order)->toBe(2);
});

test('course author can create supported lesson content types', function (string $lessonType, array $content, string $table) {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $content = $lessonType === 'flashcard'
        ? flashcardLessonPayload($company, $author)
        : $content;

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => "Lesson {$lessonType}",
            'lesson_type' => $lessonType,
            'estimated_duration_minutes' => 15,
            'is_free_preview' => false,
            ...$content,
        ])
        ->assertRedirect();

    $lesson = Lesson::query()
        ->where('course_id', $course->id)
        ->where('lesson_type', $lessonType)
        ->firstOrFail();

    $this->assertDatabaseHas($table, [
        'company_id' => $company->id,
        'lesson_id' => $lesson->id,
    ]);
})->with([
    'text' => ['text', ['body_md' => '# Aisatsu'], 'lms_lesson_texts'],
    'embed' => [
        'embed',
        [
            'embed_type' => 'video',
            'embed_url' => 'https://example.com/japanese-greetings.mp4',
            'embed_title' => 'Greetings video',
        ],
        'lms_lesson_embeds',
    ],
    'flashcard' => [
        'flashcard',
        [],
        'lms_lesson_flashcard_bindings',
    ],
]);

test('lesson type validation requires matching content payload', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Broken Embed',
            'lesson_type' => 'embed',
            'is_free_preview' => false,
        ])
        ->assertSessionHasErrors(['embed_type', 'embed_url']);

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Broken Audio Embed',
            'lesson_type' => 'embed',
            'embed_type' => 'audio',
            'embed_url' => 'https://www.youtube.com/watch?v=abc123',
            'is_free_preview' => false,
        ])
        ->assertSessionHasErrors(['embed_url']);

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Future Slideshow',
            'lesson_type' => 'slideshow',
            'slides' => [['title' => 'Kana', 'body_md' => 'あいうえお']],
            'is_free_preview' => false,
        ])
        ->assertSessionHasErrors(['lesson_type']);
});

test('lesson slug is generated from title and ignores submitted slug', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Auto Generated Lesson Slug',
            'slug' => 'manual-slug-should-be-ignored',
            'lesson_type' => 'text',
            'body_md' => 'Body',
            'is_free_preview' => false,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_lessons', [
        'course_id' => $course->id,
        'title' => 'Auto Generated Lesson Slug',
        'slug' => 'auto-generated-lesson-slug',
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Auto Generated Lesson Slug',
            'lesson_type' => 'text',
            'body_md' => 'Body 2',
            'is_free_preview' => false,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_lessons', [
        'course_id' => $course->id,
        'title' => 'Auto Generated Lesson Slug',
        'slug' => 'auto-generated-lesson-slug-2',
    ]);
});

test('course author can update lesson type content and preview it', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'text',
    ]);
    LessonText::factory()->forLesson($lesson)->create(['body_md' => 'Old body']);
    $flashcardPayload = flashcardLessonPayload($company, $author, [
        ['front' => 'ありがとう', 'back' => 'Thank you'],
    ]);

    $this->actingAs($author)
        ->patch(route('lms.courses.lessons.update', [$course, $lesson]), [
            'module_id' => $module->id,
            'title' => 'Updated flashcards',
            'slug' => 'updated-flashcards',
            'lesson_type' => 'flashcard',
            'display_order' => 3,
            'estimated_duration_minutes' => 20,
            'is_free_preview' => true,
            ...$flashcardPayload,
        ])
        ->assertRedirect(route('lms.courses.lessons.preview', [$course, $lesson]));

    expect(LessonText::query()->where('lesson_id', $lesson->id)->exists())->toBeFalse()
        ->and(LessonFlashcardBinding::query()->where('lesson_id', $lesson->id)->exists())->toBeTrue();

    $this->actingAs($author)
        ->get(route('lms.courses.lessons.preview', [$course, $lesson]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/lessons/preview', false)
            ->where('lesson.title', 'Updated flashcards')
            ->where('lesson.lessonType', 'flashcard')
            ->where('lesson.content.cards.0.front', 'ありがとう')
        );
});

/**
 * @param  list<array{front: string, back: string}>  $cards
 * @return array{flashcard_deck_id: string, flashcard_deck_version_id: string}
 */
function flashcardLessonPayload(Company $company, User $author, array $cards = [['front' => 'こんにちは', 'back' => 'Hello']]): array
{
    $deck = FlashcardDeck::factory()->published()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $snapshotCards = collect($cards)
        ->map(function (array $card, int $index) use ($company, $deck): array {
            $cardModel = FlashcardCard::factory()->forDeck($deck)->create([
                'company_id' => $company->id,
                'front_md' => $card['front'],
                'back_md' => $card['back'],
                'display_order' => $index,
            ]);

            return [
                'id' => $cardModel->id,
                'front' => $card['front'],
                'back' => $card['back'],
                'hint' => null,
                'media' => [],
                'display_order' => $index,
            ];
        })
        ->values()
        ->all();
    $version = FlashcardDeckVersion::factory()->forDeck($deck)->create([
        'company_id' => $company->id,
        'version_no' => 1,
        'snapshot_json' => [
            'deck' => ['id' => $deck->id, 'title' => $deck->title],
            'cards' => $snapshotCards,
        ],
        'created_by' => $author->id,
    ]);

    return [
        'flashcard_deck_id' => $deck->id,
        'flashcard_deck_version_id' => $version->id,
    ];
}

test('course author can publish a course revision snapshot', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Japanese N5 Course',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create([
        'title' => 'Kana',
    ]);
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'title' => 'Hiragana',
        'lesson_type' => 'text',
    ]);
    LessonText::factory()->forLesson($lesson)->create([
        'body_md' => 'Hiragana snapshot body',
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), [
            'confirm_publish' => true,
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $revision = CourseRevision::query()->where('course_id', $course->id)->firstOrFail();

    expect($revision->revision_no)->toBe(1)
        ->and($revision->snapshot_json['course']['title'])->toBe('Japanese N5 Course')
        ->and($revision->snapshot_json['modules'][0]['lessons'][0]['content']['body_md'])->toBe('Hiragana snapshot body')
        ->and($course->fresh()->status->value)->toBe('published')
        ->and($module->fresh()->status->value)->toBe('published')
        ->and($lesson->fresh()->status->value)->toBe('published');
});

test('course revision snapshot includes pinned quiz lesson version content', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Quiz Course',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'quiz',
    ]);
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
        'title' => 'Checkpoint Quiz',
    ]);
    $quizVersion = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'quiz' => ['title' => 'Checkpoint Quiz'],
            'items' => [['id' => 'item-1']],
        ],
    ]);
    LessonQuizBinding::factory()->create([
        'company_id' => $company->id,
        'lesson_id' => $lesson->id,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $quizVersion->id,
        'quiz_snapshot_json' => $quizVersion->snapshot_json,
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), [
            'confirm_publish' => true,
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $revision = CourseRevision::query()->where('course_id', $course->id)->firstOrFail();
    $content = $revision->snapshot_json['modules'][0]['lessons'][0]['content'];

    expect($content['quiz_id'])->toBe($quiz->id)
        ->and($content['quiz_version_id'])->toBe($quizVersion->id)
        ->and($content['quiz_snapshot_json']['quiz']['title'])->toBe('Checkpoint Quiz');
});

test('published course revision is immutable after draft data changes', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Immutable Course',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'text',
    ]);
    LessonText::factory()->forLesson($lesson)->create(['body_md' => 'Original body']);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertRedirect(route('lms.courses.show', $course));

    $revision = CourseRevision::query()->where('course_id', $course->id)->firstOrFail();
    $course->forceFill(['title' => 'Mutated Draft Data'])->save();
    $lesson->textContent?->update(['body_md' => 'Mutated body']);

    expect($revision->fresh()->snapshot_json['course']['title'])->toBe('Immutable Course')
        ->and($revision->fresh()->snapshot_json['modules'][0]['lessons'][0]['content']['body_md'])->toBe('Original body');
});

test('course author can publish a new revision from a published working copy', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Versioned Course',
        'slug' => 'versioned-course',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'text',
    ]);
    LessonText::factory()->forLesson($lesson)->create(['body_md' => 'Version one body']);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertRedirect(route('lms.courses.show', $course));

    $firstRevision = CourseRevision::query()
        ->where('course_id', $course->id)
        ->where('revision_no', 1)
        ->firstOrFail();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $classroomCourse = ClassroomCourse::factory()->forClassroom($classroom)->create([
        'company_id' => $company->id,
        'course_id' => $course->id,
        'course_revision_id' => $firstRevision->id,
        'course_snapshot_json' => [
            'course' => ['id' => $course->id, 'title' => 'Versioned Course'],
            'revision' => ['id' => $firstRevision->id, 'revision_no' => 1, 'title' => $firstRevision->title],
            'snapshot' => $firstRevision->snapshot_json,
        ],
    ]);

    $this->actingAs($author)
        ->patch(route('lms.courses.update', $course), [
            'title' => 'Versioned Course v2',
            'slug' => 'versioned-course',
        ])
        ->assertRedirect(route('lms.courses.show', $course));

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertRedirect(route('lms.courses.show', $course));

    $secondRevision = CourseRevision::query()
        ->where('course_id', $course->id)
        ->where('revision_no', 2)
        ->firstOrFail();

    expect($firstRevision->fresh()->status->value)->toBe('superseded')
        ->and($secondRevision->status->value)->toBe('active')
        ->and($secondRevision->snapshot_json['course']['title'])->toBe('Versioned Course v2')
        ->and($classroomCourse->fresh()->course_revision_id)->toBe($firstRevision->id)
        ->and($classroomCourse->fresh()->course_snapshot_json['snapshot']['course']['title'])->toBe('Versioned Course')
        ->and($course->fresh()->status->value)->toBe('published')
        ->and(CourseRevision::query()->where('course_id', $course->id)->count())->toBe(2);
});

test('active classroom course consumes immutable published revision snapshot only', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create([
        'title' => 'Classroom Snapshot Course',
    ]);
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'text',
    ]);
    LessonText::factory()->forLesson($lesson)->create(['body_md' => 'Runtime body']);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertRedirect(route('lms.courses.show', $course));

    $revision = CourseRevision::query()->where('course_id', $course->id)->firstOrFail();
    $classroom = Classroom::factory()->create(['company_id' => $company->id]);
    $classroomCourse = ClassroomCourse::factory()->create([
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'course_id' => $course->id,
        'course_revision_id' => $revision->id,
        'course_snapshot_json' => $revision->snapshot_json,
    ]);

    $course->forceFill(['title' => 'Unsafe Mutable Draft'])->save();

    expect($classroomCourse->fresh()->course_revision_id)->toBe($revision->id)
        ->and($classroomCourse->fresh()->course_snapshot_json['course']['title'])->toBe('Classroom Snapshot Course');
});
test('course author can archive and restore course visibility without deleting learner history', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentArchive,
    );
    $course = Course::factory()->forCompany($company)->create();

    $this->actingAs($author)
        ->post(route('lms.courses.archive', $course), ['confirm_archive' => true])
        ->assertRedirect(route('lms.courses.index'));

    expect($course->fresh()->status->value)->toBe('archived')
        ->and($course->fresh()->archived_at)->not->toBeNull();

    $this->actingAs($author)
        ->post(route('lms.courses.restore', $course))
        ->assertRedirect(route('lms.courses.show', $course));

    expect($course->fresh()->status->value)->toBe('draft')
        ->and($course->fresh()->archived_at)->toBeNull();
});

test('soft-deleted course content is hidden from authoring lists by default', function () {
    $company = Company::factory()->create();
    $author = grantLmsCourseManagementPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $visibleCourse = Course::factory()->forCompany($company)->create([
        'title' => 'Visible Course',
    ]);
    $deletedCourse = Course::factory()->forCompany($company)->create([
        'title' => 'Deleted Course',
    ]);
    $deletedCourse->delete();

    $this->actingAs($author)
        ->get(route('lms.courses.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/courses/index', false)
            ->where('courses.meta.total', 1)
            ->where('courses.data.0.id', $visibleCourse->id)
        );
});
