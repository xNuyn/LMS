<?php

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\CourseRevision;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonFlashcardBinding;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsFlashcardPermissions(User $user, Permission ...$permissions): User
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

test('content user can create publish and archive flashcard deck', function () {
    $company = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
        Permission::LmsContentArchive,
    );

    $this->actingAs($author)
        ->post(route('lms.flashcards.store'), [
            'title' => 'N5 Greeting Cards',
            'slug' => 'n5-greeting-cards',
            'description' => 'Reusable greetings.',
            'language' => 'ja',
            'visibility' => 'company',
        ])
        ->assertRedirect();

    $deck = FlashcardDeck::query()->where('slug', 'n5-greeting-cards')->firstOrFail();

    $this->actingAs($author)
        ->post(route('lms.flashcards.cards.store', $deck), [
            'front_md' => 'こんにちは',
            'back_md' => 'Hello',
            'hint_md' => 'Greeting',
            'display_order' => 0,
        ])
        ->assertRedirect(route('lms.flashcards.show', $deck));

    $this->actingAs($author)
        ->post(route('lms.flashcards.publish', $deck), ['confirm_publish' => true])
        ->assertRedirect(route('lms.flashcards.show', $deck));

    $version = FlashcardDeckVersion::query()->where('deck_id', $deck->id)->firstOrFail();

    expect($version->snapshot_json['cards'][0]['front'])->toBe('こんにちは')
        ->and($deck->refresh()->status)->toBe(ContentStatus::Published);

    $this->actingAs($author)
        ->post(route('lms.flashcards.archive', $deck))
        ->assertRedirect(route('lms.flashcards.show', $deck));

    expect($deck->refresh()->status)->toBe(ContentStatus::Archived);
});

test('flashcard publish snapshots are immutable after card edits', function () {
    $company = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentPublish,
        Permission::LmsContentUpdate,
    );
    $deck = FlashcardDeck::factory()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $card = FlashcardCard::factory()->forDeck($deck)->create([
        'front_md' => '古い',
        'back_md' => 'Old',
        'display_order' => 0,
    ]);

    $this->actingAs($author)
        ->post(route('lms.flashcards.publish', $deck), ['confirm_publish' => true])
        ->assertRedirect();

    $card->update(['front_md' => '新しい']);

    $version = FlashcardDeckVersion::query()->where('deck_id', $deck->id)->firstOrFail();

    expect($version->snapshot_json['cards'][0]['front'])->toBe('古い');
});

test('lesson flashcard binding stores selected deck version snapshot and rejects other company version', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    [$deck, $version] = flashcardBankTestPublishedVersion($company, $author, '表', 'Back');
    [, $otherVersion] = flashcardBankTestPublishedVersion($otherCompany, User::factory()->for($otherCompany)->create(), '別', 'Other');

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Flashcard lesson',
            'lesson_type' => 'flashcard',
            'estimated_duration_minutes' => 10,
            'is_free_preview' => false,
            'flashcard_deck_id' => $deck->id,
            'flashcard_deck_version_id' => $version->id,
        ])
        ->assertRedirect();

    $lesson = Lesson::query()->where('course_id', $course->id)->firstOrFail();
    $binding = LessonFlashcardBinding::query()->where('lesson_id', $lesson->id)->firstOrFail();

    expect($binding->flashcard_deck_version_id)->toBe($version->id)
        ->and($binding->flashcard_snapshot_json['cards'][0]['front'])->toBe('表');

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Broken flashcards',
            'lesson_type' => 'flashcard',
            'estimated_duration_minutes' => 10,
            'is_free_preview' => false,
            'flashcard_deck_id' => $deck->id,
            'flashcard_deck_version_id' => $otherVersion->id,
        ])
        ->assertSessionHasErrors(['flashcard_deck_version_id']);
});

test('course publish uses selected flashcard deck version and keeps v1 after deck v2 exists', function () {
    $company = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    [$deck, $versionOne, $card] = flashcardBankTestPublishedVersion($company, $author, 'v1 front', 'v1 back');
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'flashcard',
    ]);
    LessonFlashcardBinding::factory()->forLesson($lesson)->create([
        'company_id' => $company->id,
        'flashcard_deck_id' => $deck->id,
        'flashcard_deck_version_id' => $versionOne->id,
        'flashcard_snapshot_json' => $versionOne->snapshot_json,
    ]);

    $card->update(['front_md' => 'v2 front']);
    $this->actingAs($author)
        ->post(route('lms.flashcards.publish', $deck), ['confirm_publish' => true])
        ->assertRedirect();

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertRedirect(route('lms.courses.show', $course));

    $revision = CourseRevision::query()->where('course_id', $course->id)->firstOrFail();

    expect(data_get($revision->snapshot_json, 'modules.0.lessons.0.content.cards.0.front'))->toBe('v1 front');
});

test('course publish blocks flashcard lesson missing deck version', function () {
    $company = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentPublish,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create([
        'lesson_type' => 'flashcard',
    ]);
    LessonFlashcardBinding::query()->create([
        'company_id' => $company->id,
        'lesson_id' => $lesson->id,
        'flashcard_snapshot_json' => ['cards' => [['front' => 'legacy', 'back' => 'Legacy']]],
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.publish', $course), ['confirm_publish' => true])
        ->assertSessionHasErrors(['flashcards']);
});

test('flashcard index exposes filters and deck rows', function () {
    $company = Company::factory()->create();
    $author = grantLmsFlashcardPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    FlashcardDeck::factory()->published()->create([
        'company_id' => $company->id,
        'title' => 'N4 Vocabulary',
        'visibility' => 'company',
    ]);

    $this->actingAs($author)
        ->get(route('lms.flashcards.index', ['q' => 'Vocabulary']))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/flashcards/index', false)
            ->where('decks.data.0.title', 'N4 Vocabulary')
            ->where('filters.q', 'Vocabulary')
            ->where('can.createFlashcardDeck', true)
        );
});

/**
 * @return array{0: FlashcardDeck, 1: FlashcardDeckVersion, 2: FlashcardCard}
 */
function flashcardBankTestPublishedVersion(Company $company, User $author, string $front, string $back): array
{
    $deck = FlashcardDeck::factory()->published()->create([
        'company_id' => $company->id,
        'created_by' => $author->id,
    ]);
    $card = FlashcardCard::factory()->forDeck($deck)->create([
        'front_md' => $front,
        'back_md' => $back,
        'display_order' => 0,
    ]);
    $snapshot = [
        'deck' => ['id' => $deck->id, 'title' => $deck->title],
        'cards' => [
            ['id' => $card->id, 'front' => $front, 'back' => $back, 'hint' => null, 'media' => [], 'display_order' => 0],
        ],
    ];
    $version = FlashcardDeckVersion::factory()->forDeck($deck)->create([
        'company_id' => $company->id,
        'version_no' => 1,
        'snapshot_json' => $snapshot,
        'created_by' => $author->id,
    ]);

    return [$deck, $version, $card];
}
