<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Core\Enums\Permission;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\MediaAttachment;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionLevel;
use Modules\LMS\Models\QuestionSubject;
use Modules\LMS\Models\QuestionTopic;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizSetting;
use Modules\LMS\Models\QuizVersion;
use Spatie\Permission\Models\Permission as SpatiePermission;

function grantLmsAssessmentPermissions(User $user, Permission ...$permissions): User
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

test('question bank seed covers accepted japanese assessment question types', function () {
    $this->seed(DatabaseSeeder::class);

    $questionTypes = DB::table('lms_question_bank_questions')
        ->distinct()
        ->orderBy('question_type')
        ->pluck('question_type')
        ->all();

    expect($questionTypes)->toBe([
        'audio_response',
        'essay',
        'file_upload',
        'fill_blank',
        'listening',
        'matching',
        'multiple_choice',
        'numeric',
        'ordering',
        'short_answer',
        'single_choice',
        'true_false',
    ]);
});

test('quiz seed covers common quiz types and random pool items', function () {
    $this->seed(DatabaseSeeder::class);

    $quizTypes = DB::table('lms_quizzes')
        ->distinct()
        ->orderBy('quiz_type')
        ->pluck('quiz_type')
        ->all();

    expect($quizTypes)->toBe([
        'checkpoint',
        'exam',
        'graded_quiz',
        'homework',
        'placement_test',
        'practice',
        'survey',
    ])
        ->and(DB::table('lms_quiz_question_items')->where('item_type', 'fixed_question')->count())->toBeGreaterThanOrEqual(2)
        ->and(DB::table('lms_quiz_question_items')->where('item_type', 'question_pool')->whereNotNull('pool_filter_json')->where('draw_count', 2)->count())->toBe(1)
        ->and(DB::table('lms_quiz_settings')->where('question_selection_mode', 'random_pool')->count())->toBeGreaterThanOrEqual(1)
        ->and(DB::table('lms_quiz_settings')->where('grading_mode', 'mixed')->count())->toBeGreaterThanOrEqual(1);
});

test('question manager receives Japanese subject level and topic taxonomy selectors', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create(['name' => 'Japanese']);
    $level = QuestionLevel::factory()->forCompany($company)->create(['name' => 'JLPT N5']);
    $topic = QuestionTopic::factory()->forSubject($subject)->create(['name' => 'Greetings']);

    $this->actingAs($author)
        ->get(route('lms.question-bank.create'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/question-bank/create', false)
            ->where('options.subjects.0.value', $subject->id)
            ->where('options.levels.0.value', $level->id)
            ->where('options.topics.0.value', $topic->id)
            ->where('options.difficulties.0.value', 'easy')
            ->where('defaults.difficulty', 'easy')
        );
});

test('question manager can create single choice question with choices and answer key', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create();
    $level = QuestionLevel::factory()->forCompany($company)->create();
    $topic = QuestionTopic::factory()->forSubject($subject)->create();

    $this->actingAs($author)
        ->post(route('lms.question-bank.store'), [
            'subject_id' => $subject->id,
            'level_id' => $level->id,
            'topic_id' => $topic->id,
            'question_type' => 'single_choice',
            'prompt_md' => 'こんにちは means?',
            'choices_json' => [
                ['key' => 'a', 'text' => 'Hello'],
                ['key' => 'b', 'text' => 'Goodbye'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'points' => 1,
            'difficulty' => 'n5',
            'grading_method' => 'auto',
            'visibility' => 'company',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_question_bank_questions', [
        'company_id' => $company->id,
        'subject_id' => $subject->id,
        'question_type' => 'single_choice',
        'prompt_md' => 'こんにちは means?',
        'status' => 'draft',
    ]);
});

test('question manager can attach image audio and video stimulus media to a question', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $image = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'image',
        'mime_type' => 'image/png',
    ]);
    $audio = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'audio',
        'mime_type' => 'audio/mpeg',
    ]);
    $video = MediaAsset::factory()->create([
        'company_id' => $company->id,
        'asset_type' => 'video',
        'mime_type' => 'video/mp4',
    ]);

    $this->actingAs($author)
        ->post(route('lms.question-bank.store'), [
            'question_type' => 'single_choice',
            'prompt_md' => 'Review the media and choose the greeting.',
            'stimulus_json' => [
                'media' => [
                    ['type' => 'image', 'source' => 'media_asset', 'media_asset_id' => $image->id, 'alt' => 'Greeting card'],
                    ['type' => 'audio', 'source' => 'media_asset', 'media_asset_id' => $audio->id, 'transcript' => 'おはようございます'],
                    ['type' => 'video', 'source' => 'media_asset', 'media_asset_id' => $video->id, 'caption' => 'Greeting scene'],
                ],
            ],
            'choices_json' => [
                ['key' => 'a', 'text' => 'おはようございます'],
                ['key' => 'b', 'text' => 'こんばんは'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'points' => 1,
            'difficulty' => 'easy',
            'grading_method' => 'auto',
            'visibility' => 'company',
        ])
        ->assertRedirect();

    $question = QuestionBankQuestion::query()
        ->where('company_id', $company->id)
        ->where('prompt_md', 'Review the media and choose the greeting.')
        ->firstOrFail();

    expect($question->stimulus_json['media'])->toHaveCount(3)
        ->and(MediaAttachment::query()
            ->where('attachable_type', QuestionBankQuestion::class)
            ->where('attachable_id', $question->id)
            ->where('purpose', 'question_stimulus')
            ->count())->toBe(3);
});

test('question manager can create short answer question with accepted answers', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );

    $this->actingAs($author)
        ->post(route('lms.question-bank.store'), [
            'question_type' => 'short_answer',
            'prompt_md' => 'Write the romaji for ありがとう.',
            'answer_schema_json' => ['accepted' => ['arigatou', 'arigato']],
            'points' => 2,
            'difficulty' => 'n5',
            'grading_method' => 'auto',
            'visibility' => 'private',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('lms_question_bank_questions', [
        'company_id' => $company->id,
        'question_type' => 'short_answer',
        'prompt_md' => 'Write the romaji for ありがとう.',
    ]);
});
test('question version is created when a question is published', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentPublish,
    );
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Published prompt?',
    ]);

    $this->actingAs($author)
        ->post(route('lms.question-bank.publish', $question), [
            'confirm_publish' => true,
        ])
        ->assertRedirect(route('lms.question-bank.show', $question));

    $version = QuestionVersion::query()->where('question_id', $question->id)->firstOrFail();

    expect($version->version_no)->toBe(1)
        ->and($version->snapshot_json['prompt_md'])->toBe('Published prompt?')
        ->and($question->fresh()->status->value)->toBe('published');
});
test('quiz author can create quiz settings including attempt limit pass score and shuffling', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $series = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 choukai',
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.store'), [
            'title' => 'Japanese N5 Checkpoint',
            'description' => 'Kana and greetings checkpoint.',
            'quiz_type' => 'checkpoint',
            'series_id' => $series->id,
            'visibility' => 'company',
            'time_limit_minutes' => 25,
            'attempt_limit' => 2,
            'shuffle_questions' => true,
            'shuffle_choices' => true,
            'randomize_sections' => false,
            'pass_score' => 70,
            'grading_mode' => 'auto',
            'question_selection_mode' => 'fixed',
            'show_result_policy' => 'after_submit',
            'review_policy_json' => ['show_correct_answers' => true],
        ])
        ->assertRedirect();

    $quiz = Quiz::query()->where('title', 'Japanese N5 Checkpoint')->firstOrFail();

    $this->assertDatabaseHas('lms_quiz_settings', [
        'quiz_id' => $quiz->id,
        'time_limit_minutes' => 25,
        'attempt_limit' => 2,
        'pass_score' => 70,
        'shuffle_questions' => true,
        'shuffle_choices' => true,
    ]);
    $this->assertDatabaseHas('lms_content_series_quizzes', [
        'company_id' => $company->id,
        'series_id' => $series->id,
        'quiz_id' => $quiz->id,
        'is_primary' => true,
    ]);
});

test('quiz backend supports list update settings and preview props', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Original Quiz',
        'quiz_type' => 'checkpoint',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'attempt_limit' => 1,
        'pass_score' => 60,
    ]);
    Quiz::factory()->create(['title' => 'Other Company Quiz']);

    $this->actingAs($author)
        ->get(route('lms.quizzes.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/index', false)
            ->where('quizzes.meta.total', 1)
            ->where('quizzes.data.0.id', $quiz->id)
        );

    $this->actingAs($author)
        ->patch(route('lms.quizzes.update', $quiz), [
            'title' => 'Updated Quiz',
            'description' => 'Updated description',
            'quiz_type' => 'graded_quiz',
            'visibility' => 'private',
            'time_limit_minutes' => 45,
            'attempt_limit' => 3,
            'shuffle_questions' => false,
            'shuffle_choices' => true,
            'randomize_sections' => false,
            'pass_score' => 75,
            'grading_mode' => 'mixed',
            'question_selection_mode' => 'fixed',
            'show_result_policy' => 'after_submit',
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $this->assertDatabaseHas('lms_quizzes', [
        'id' => $quiz->id,
        'title' => 'Updated Quiz',
        'quiz_type' => 'graded_quiz',
    ]);
    $this->assertDatabaseHas('lms_quiz_settings', [
        'quiz_id' => $quiz->id,
        'attempt_limit' => 3,
        'grading_mode' => 'mixed',
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.preview', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/preview', false)
            ->where('quiz.id', $quiz->id)
            ->where('preview', true)
        );
});

test('fixed quiz question count is derived from actual question items when settings are updated', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => null,
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 1]);
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 2]);

    $this->actingAs($author)
        ->patch(route('lms.quizzes.update', $quiz), [
            'title' => 'Derived Count Quiz',
            'description' => null,
            'quiz_type' => 'checkpoint',
            'visibility' => 'private',
            'time_limit_minutes' => null,
            'attempt_limit' => 2,
            'shuffle_questions' => false,
            'shuffle_choices' => false,
            'randomize_sections' => false,
            'pass_score' => 70,
            'grading_mode' => 'auto',
            'question_selection_mode' => 'fixed',
            'question_count' => 99,
            'show_result_policy' => 'after_submit',
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    expect($quiz->settings()->firstOrFail()->question_count)->toBe(2);
});

test('quiz edit page loads summary counts for draft quizzes', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->for($company)->create([
        'title' => 'Editable Quiz',
        'status' => 'draft',
    ]);

    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
    ]);
    QuizSection::factory()->forQuiz($quiz)->create();

    $this->actingAs($author)
        ->get(route('lms.quizzes.edit', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/edit', false)
            ->where('quiz.id', $quiz->id)
            ->where('quiz.title', 'Editable Quiz')
            ->where('quiz.sectionsCount', 1)
            ->where('quiz.itemsCount', 0)
            ->where('quiz.fixedItemsCount', 0)
            ->where('quiz.versionsCount', 0)
        );
});

test('quiz show exposes builder state and question item details', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Builder Quiz',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create(['grading_mode' => 'mixed']);
    $section = QuizSection::factory()->forQuiz($quiz)->create([
        'title' => 'Listening',
        'display_order' => 1,
    ]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'question_type' => 'listening',
        'prompt_md' => 'Explain the grammar pattern.',
        'stimulus_json' => [
            'media' => [
                ['type' => 'audio', 'title' => 'grammar-prompt.mp3'],
                ['type' => 'image', 'title' => 'grammar-card.png'],
            ],
        ],
        'grading_method' => 'manual',
        'status' => 'published',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
        'points' => 5,
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('quiz.builderState.isLocked', false)
            ->where('quiz.builderState.missingSections', false)
            ->where('quiz.builderState.missingItems', false)
            ->where('quiz.items.0.questionPrompt', 'Explain the grammar pattern.')
            ->where('quiz.items.0.questionType', 'listening')
            ->where('quiz.items.0.mediaSummary.total', 2)
            ->where('quiz.items.0.mediaSummary.types.0.type', 'audio')
            ->where('quiz.items.0.mediaSummary.types.0.count', 1)
            ->where('quiz.items.0.mediaSummary.types.1.type', 'image')
            ->where('quiz.items.0.mediaSummary.items.0.title', 'grammar-prompt.mp3')
            ->where('quiz.items.0.gradingMethod', 'manual')
            ->where('quiz.items.0.questionStatus', 'published')
        );
});

test('quiz show orders question items by section and item display order', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
    ]);
    $laterSection = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 2]);
    $earlierSection = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 1]);
    $laterItem = QuizQuestionItem::factory()->forQuiz($quiz, $laterSection)->create(['display_order' => 1]);
    $secondEarlierItem = QuizQuestionItem::factory()->forQuiz($quiz, $earlierSection)->create(['display_order' => 2]);
    $firstEarlierItem = QuizQuestionItem::factory()->forQuiz($quiz, $earlierSection)->create(['display_order' => 1]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('quiz.sections.0.id', $earlierSection->id)
            ->where('quiz.sections.1.id', $laterSection->id)
            ->where('quiz.items.0.id', $firstEarlierItem->id)
            ->where('quiz.items.0.sectionId', $earlierSection->id)
            ->where('quiz.items.1.id', $secondEarlierItem->id)
            ->where('quiz.items.1.sectionId', $earlierSection->id)
            ->where('quiz.items.2.id', $laterItem->id)
            ->where('quiz.items.2.sectionId', $laterSection->id)
        );
});

test('quiz builder can delete selected question items and normalize remaining order', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $firstItem = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 1]);
    $secondItem = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 2]);
    $thirdItem = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 3]);
    $fourthItem = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 4]);

    $this->actingAs($author)
        ->delete(route('lms.quizzes.questions.bulk-destroy', $quiz), [
            'item_ids' => [$secondItem->id, $thirdItem->id],
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $this->assertDatabaseMissing('lms_quiz_question_items', ['id' => $secondItem->id]);
    $this->assertDatabaseMissing('lms_quiz_question_items', ['id' => $thirdItem->id]);
    $this->assertDatabaseHas('lms_quiz_question_items', [
        'id' => $firstItem->id,
        'display_order' => 1,
    ]);
    $this->assertDatabaseHas('lms_quiz_question_items', [
        'id' => $fourthItem->id,
        'display_order' => 2,
    ]);
    expect($quiz->settings()->firstOrFail()->question_count)->toBe(2);
});

test('quiz question item bulk delete requires update permission', function () {
    $company = Company::factory()->create();
    $viewer = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $item = QuizQuestionItem::factory()->forQuiz($quiz)->create();

    $this->actingAs($viewer)
        ->delete(route('lms.quizzes.questions.bulk-destroy', $quiz), [
            'item_ids' => [$item->id],
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('lms_quiz_question_items', ['id' => $item->id]);
});

test('quiz show exposes published question picker candidates', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create();
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $existingQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Already attached question?',
        'status' => 'published',
        'updated_at' => now()->subMinute(),
    ]);
    $candidate = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Picker candidate question?',
        'status' => 'published',
        'updated_at' => now(),
    ]);
    $draft = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Draft candidate question?',
        'status' => 'draft',
    ]);
    $existingVersion = QuestionVersion::factory()->forQuestion($existingQuestion)->create();
    QuestionVersion::factory()->forQuestion($candidate)->create();
    QuestionVersion::factory()->forQuestion($draft)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $existingQuestion->id,
        'question_version_id' => $existingVersion->id,
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', [
            'quiz' => $quiz,
            'picker_q' => 'question',
            'picker_per_page' => 100,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->has('questionPicker.questions.data', 2)
            ->where('questionPicker.questions.data.0.promptMd', 'Picker candidate question?')
            ->where('questionPicker.questions.data.0.alreadyInQuiz', false)
            ->where('questionPicker.questions.data.1.promptMd', 'Already attached question?')
            ->where('questionPicker.questions.data.1.alreadyInQuiz', true)
            ->where('questionPicker.filters.perPage', 100)
        );
});

test('quiz question picker options include the selected series outside the first page', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $targetQuiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($targetQuiz)->create();

    foreach (range(1, 20) as $index) {
        ContentSeries::factory()->create([
            'company_id' => $company->id,
            'name' => sprintf('A Series %02d', $index),
            'slug' => sprintf('a-series-%02d', $index),
        ]);
    }

    $selectedSeries = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'Z Selected Picker Series',
        'slug' => 'z-selected-picker-series',
    ]);
    $sourceQuiz = Quiz::factory()->create(['company_id' => $company->id]);
    $sourceSection = QuizSection::factory()->forQuiz($sourceQuiz)->create();
    $candidate = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Question in selected picker series?',
        'status' => 'published',
    ]);
    $candidateVersion = QuestionVersion::factory()->forQuestion($candidate)->create();

    DB::table('lms_content_series_quizzes')->insert([
        'id' => (string) Str::uuid(),
        'company_id' => $company->id,
        'series_id' => $selectedSeries->id,
        'quiz_id' => $sourceQuiz->id,
        'display_order' => 1,
        'is_primary' => true,
        'question_count' => 1,
        'metadata_json' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    QuizQuestionItem::factory()->forQuiz($sourceQuiz, $sourceSection)->create([
        'question_id' => $candidate->id,
        'question_version_id' => $candidateVersion->id,
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', [
            'quiz' => $targetQuiz,
            'picker_series_id' => $selectedSeries->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('questionPicker.filters.seriesId', $selectedSeries->id)
            ->where('questionPicker.options.series.20.value', $selectedSeries->id)
            ->where('questionPicker.options.series.20.label', 'Z Selected Picker Series')
            ->where('questionPicker.questions.data.0.promptMd', 'Question in selected picker series?')
        );
});

test('quiz question picker defaults to the quiz primary series when no series filter is provided', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create();
    $quizSeries = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 Choukai',
    ]);
    $otherSeries = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 Bunpou',
    ]);
    $seriesQuiz = Quiz::factory()->create(['company_id' => $company->id]);
    $otherSeriesQuiz = Quiz::factory()->create(['company_id' => $company->id]);
    $seriesSection = QuizSection::factory()->forQuiz($seriesQuiz)->create();
    $otherSection = QuizSection::factory()->forQuiz($otherSeriesQuiz)->create();
    $matchingQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Question from quiz series?',
        'status' => 'published',
    ]);
    $otherQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Question from other series?',
        'status' => 'published',
    ]);
    $matchingVersion = QuestionVersion::factory()->forQuestion($matchingQuestion)->create();
    $otherVersion = QuestionVersion::factory()->forQuestion($otherQuestion)->create();

    foreach ([[$quiz, $quizSeries], [$seriesQuiz, $quizSeries], [$otherSeriesQuiz, $otherSeries]] as [$linkedQuiz, $series]) {
        DB::table('lms_content_series_quizzes')->insert([
            'id' => (string) Str::uuid(),
            'company_id' => $company->id,
            'series_id' => $series->id,
            'quiz_id' => $linkedQuiz->id,
            'display_order' => 1,
            'is_primary' => true,
            'question_count' => 1,
            'metadata_json' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    QuizQuestionItem::factory()->forQuiz($seriesQuiz, $seriesSection)->create([
        'question_id' => $matchingQuestion->id,
        'question_version_id' => $matchingVersion->id,
    ]);
    QuizQuestionItem::factory()->forQuiz($otherSeriesQuiz, $otherSection)->create([
        'question_id' => $otherQuestion->id,
        'question_version_id' => $otherVersion->id,
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('questionPicker.filters.seriesId', $quizSeries->id)
            ->where('questionPicker.questions.meta.total', 1)
            ->where('questionPicker.questions.data.0.promptMd', 'Question from quiz series?')
        );

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', [
            'quiz' => $quiz,
            'picker_series_id' => 'all',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('questionPicker.filters.seriesId', 'all')
            ->where('questionPicker.questions.meta.total', 2)
        );
});

test('quiz question picker options include the selected topic outside the first page', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $targetQuiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($targetQuiz)->create();
    $subject = QuestionSubject::factory()->forCompany($company)->create();

    foreach (range(1, 20) as $index) {
        QuestionTopic::factory()->forSubject($subject)->create([
            'name' => sprintf('A Topic %02d', $index),
            'code' => sprintf('A_TOPIC_%02d', $index),
            'display_order' => $index,
        ]);
    }

    $selectedTopic = QuestionTopic::factory()->forSubject($subject)->create([
        'name' => 'Z Selected Picker Topic',
        'code' => 'Z_SELECTED_PICKER_TOPIC',
        'display_order' => 999,
    ]);
    $candidate = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'topic_id' => $selectedTopic->id,
        'prompt_md' => 'Question in selected picker topic?',
        'status' => 'published',
    ]);
    QuestionVersion::factory()->forQuestion($candidate)->create();

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', [
            'quiz' => $targetQuiz,
            'picker_topic_id' => $selectedTopic->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('questionPicker.filters.topicId', $selectedTopic->id)
            ->where('questionPicker.options.topics.20.value', $selectedTopic->id)
            ->where('questionPicker.options.topics.20.label', 'Z Selected Picker Topic')
            ->where('questionPicker.questions.data.0.promptMd', 'Question in selected picker topic?')
        );
});

test('quiz preview exposes learner rendering props without creating attempts', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Preview Quiz',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create(['attempt_limit' => 2]);
    $section = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 1]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'question_type' => 'single_choice',
        'prompt_md' => 'こんにちは means?',
        'choices_json' => [
            ['key' => 'a', 'text' => 'Hello'],
            ['key' => 'b', 'text' => 'Goodbye'],
        ],
        'correct_answer_json' => ['key' => 'a'],
        'explanation_md' => 'Greeting.',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => [
            'prompt_md' => 'こんにちは means?',
            'question_type' => 'single_choice',
            'choices_json' => [
                ['key' => 'a', 'text' => 'Hello'],
                ['key' => 'b', 'text' => 'Goodbye'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'explanation_md' => 'Greeting.',
        ],
    ]);
    $item = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
        'points' => 1,
    ]);

    $response = $this->actingAs($author)
        ->get(route('lms.quizzes.preview', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/preview', false)
            ->where('preview', true)
            ->where('previewState.isReady', true)
            ->where('previewState.totalItems', 1)
            ->where('previewQuiz.items.0.id', $item->id)
            ->where('previewQuiz.items.0.question_snapshot.prompt_md', 'こんにちは means?')
        );

    $snapshot = $response->inertiaProps('previewQuiz.items.0.question_snapshot');

    expect($snapshot['choices_json'][0]['text'])->toBe('Hello')
        ->and(array_key_exists('correct_answer_json', $snapshot))->toBeFalse()
        ->and(array_key_exists('explanation_md', $snapshot))->toBeFalse()
        ->and(QuizAttempt::query()->count())->toBe(0);
});

test('quiz show exposes publish state and version history', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(['name' => 'Quiz Author']),
        Permission::LmsContentView,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Versioned Quiz',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create();
    QuizVersion::factory()->forQuiz($quiz)->create([
        'version_no' => 2,
        'created_by' => $author->id,
        'created_at' => now()->subDay(),
    ]);
    QuizVersion::factory()->forQuiz($quiz)->create([
        'version_no' => 1,
        'created_by' => $author->id,
        'created_at' => now()->subDays(2),
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('quiz.publishState.canPublish', true)
            ->where('quiz.publishState.canPublishNow', false)
            ->where('quiz.publishState.blockers.0', 'missing_items')
            ->where('quiz.publishState.hasVersions', true)
            ->where('quiz.publishState.latestVersionNo', 2)
            ->where('quiz.versions.0.versionNo', 2)
            ->where('quiz.versions.0.createdBy', 'Quiz Author')
            ->where('quiz.versions.0.can.view', true)
        );
});

test('quiz show exposes attempt monitoring and manual review targets', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $learner = User::factory()->for($company)->create([
        'name' => 'Learner One',
        'email' => 'learner@example.com',
    ]);
    $classroom = Classroom::factory()->create([
        'company_id' => $company->id,
        'name' => 'Morning Class',
    ]);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create(['title' => 'Quiz Assignment']);
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Attempted Quiz',
    ]);
    $attempt = QuizAttempt::factory()
        ->forAssignment($assignment)
        ->submitted()
        ->create([
            'quiz_id' => $quiz->id,
            'learner_id' => $learner->id,
            'score' => null,
            'max_score' => 10,
        ]);
    QuizAttemptAnswer::factory()->forAttempt($attempt)->create([
        'is_answered' => true,
        'max_score' => 10,
    ]);
    $grade = AssignmentGrade::factory()->create([
        'company_id' => $company->id,
        'classroom_id' => $classroom->id,
        'assignment_id' => $assignment->id,
        'learner_id' => $learner->id,
        'quiz_attempt_id' => $attempt->id,
        'max_score' => 10,
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/quizzes/show', false)
            ->where('quiz.attemptState.summary.total', 1)
            ->where('quiz.attemptState.summary.submitted', 1)
            ->where('quiz.attemptState.recent.0.id', $attempt->id)
            ->where('quiz.attemptState.recent.0.learnerName', 'Learner One')
            ->where('quiz.attemptState.recent.0.classroomName', 'Morning Class')
            ->where('quiz.attemptState.recent.0.assignmentTitle', 'Quiz Assignment')
            ->where('quiz.attemptState.recent.0.answersCount', 1)
            ->where('quiz.attemptState.recent.0.review.classroomId', $classroom->id)
            ->where('quiz.attemptState.recent.0.review.gradeId', $grade->id)
        );
});

test('quiz index filters accept snake case query parameters used by the frontend route', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $checkpoint = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Checkpoint Quiz',
        'quiz_type' => 'checkpoint',
        'visibility' => 'company',
    ]);
    QuizQuestionItem::factory()->forQuiz($checkpoint)->create([
        'company_id' => $company->id,
    ]);
    Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Practice Quiz',
        'quiz_type' => 'practice',
        'visibility' => 'company',
    ]);
    Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Empty Checkpoint Quiz',
        'quiz_type' => 'checkpoint',
        'visibility' => 'company',
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.index', [
            'quiz_type' => 'checkpoint',
            'visibility' => 'company',
            'structure' => 'has_items',
            'per_page' => 100,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.quizType', 'checkpoint')
            ->where('filters.visibility', 'company')
            ->where('filters.structure', 'has_items')
            ->where('filters.perPage', 100)
            ->where('quizzes.meta.total', 1)
            ->where('quizzes.meta.perPage', 100)
            ->where('quizzes.data.0.id', $checkpoint->id)
        );
});

test('quiz index can filter by content series without reading question metadata', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $series = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 choukai',
        'slug' => 'n5-choukai',
        'source' => 'cosmos',
    ]);
    $matchingQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'N5 Listening Set 01',
    ]);
    Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'N5 Reading Set 01',
    ]);
    DB::table('lms_content_series_quizzes')->insert([
        'id' => (string) Str::uuid(),
        'company_id' => $company->id,
        'series_id' => $series->id,
        'quiz_id' => $matchingQuiz->id,
        'display_order' => 1,
        'is_primary' => true,
        'question_count' => 30,
        'metadata_json' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.index', [
            'q' => 'choukai',
            'series_id' => $series->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'choukai')
            ->where('filters.seriesId', $series->id)
            ->where('options.series.0.value', $series->id)
            ->where('quizzes.meta.total', 1)
            ->where('quizzes.data.0.id', $matchingQuiz->id)
            ->where('quizzes.data.0.series.0.label', 'N5 choukai')
        );
});

test('content series options search returns matching series for the current company', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $matchingSeries = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 Choukai',
        'slug' => 'n5-choukai',
        'source_key' => 'cosmos:n5-choukai',
        'series_type' => 'book',
        'skill' => 'listening',
        'source' => 'cosmos',
    ]);
    ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N4 Bunpou',
        'slug' => 'n4-bunpou',
    ]);
    ContentSeries::factory()->create([
        'name' => 'N5 Choukai Other Company',
        'slug' => 'n5-choukai-other-company',
    ]);

    $this->actingAs($author)
        ->getJson(route('lms.options.content-series', ['q' => 'cosmos:n5', 'limit' => 20]))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.value', $matchingSeries->id)
        ->assertJsonPath('data.0.label', 'N5 Choukai')
        ->assertJsonPath('data.0.description', 'book / listening / cosmos');
});

test('content series options require content view permission', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->for($company)->create();

    $this->actingAs($viewer)
        ->getJson(route('lms.options.content-series'))
        ->assertForbidden();
});

test('content series options cap the result limit at fifty', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );

    foreach (range(1, 60) as $index) {
        ContentSeries::factory()->create([
            'company_id' => $company->id,
            'name' => sprintf('JLPT Series %02d', $index),
            'slug' => sprintf('jlpt-series-%02d', $index),
        ]);
    }

    $this->actingAs($author)
        ->getJson(route('lms.options.content-series', ['q' => 'JLPT', 'limit' => 999]))
        ->assertSuccessful()
        ->assertJsonCount(50, 'data');
});

test('question topic options search returns matching topics for the current company', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create(['name' => 'Japanese Grammar']);
    $matchingTopic = QuestionTopic::factory()->forSubject($subject)->create([
        'name' => 'N5 Particles',
        'code' => 'N5_PARTICLES',
        'description' => 'wa ga wo topic',
    ]);
    QuestionTopic::factory()->forSubject($subject)->create([
        'name' => 'N4 Keigo',
        'code' => 'N4_KEIGO',
    ]);
    QuestionTopic::factory()->create([
        'name' => 'N5 Particles Other Company',
        'code' => 'N5_PARTICLES_OTHER_COMPANY',
    ]);

    $this->actingAs($author)
        ->getJson(route('lms.options.question-topics', ['q' => 'particles', 'limit' => 20]))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.value', $matchingTopic->id)
        ->assertJsonPath('data.0.label', 'N5 Particles')
        ->assertJsonPath('data.0.description', 'Japanese Grammar');
});

test('question topic options require content view permission', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->for($company)->create();

    $this->actingAs($viewer)
        ->getJson(route('lms.options.question-topics'))
        ->assertForbidden();
});

test('question topic options cap the result limit at fifty', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create();

    foreach (range(1, 60) as $index) {
        QuestionTopic::factory()->forSubject($subject)->create([
            'name' => sprintf('JLPT Topic %02d', $index),
            'code' => sprintf('JLPT_TOPIC_%02d', $index),
        ]);
    }

    $this->actingAs($author)
        ->getJson(route('lms.options.question-topics', ['q' => 'JLPT', 'limit' => 999]))
        ->assertSuccessful()
        ->assertJsonCount(50, 'data');
});

test('quiz edit form options include the selected series outside the first page', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'draft',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create();

    foreach (range(1, 20) as $index) {
        ContentSeries::factory()->create([
            'company_id' => $company->id,
            'name' => sprintf('A Series %02d', $index),
            'slug' => sprintf('a-series-%02d', $index),
        ]);
    }

    $selectedSeries = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'Z Selected Series',
        'slug' => 'z-selected-series',
    ]);
    DB::table('lms_content_series_quizzes')->insert([
        'id' => (string) Str::uuid(),
        'company_id' => $company->id,
        'series_id' => $selectedSeries->id,
        'quiz_id' => $quiz->id,
        'display_order' => 1,
        'is_primary' => true,
        'question_count' => 0,
        'metadata_json' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.edit', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('defaults.series_id', $selectedSeries->id)
            ->where('options.series.20.value', $selectedSeries->id)
            ->where('options.series.20.label', 'Z Selected Series')
        );
});

test('question bank index filters accept snake case query parameters used by the frontend route', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create();
    $level = QuestionLevel::factory()->forCompany($company)->create();
    $topic = QuestionTopic::factory()->forSubject($subject)->create();
    $series = ContentSeries::factory()->create([
        'company_id' => $company->id,
        'name' => 'N5 choukai',
    ]);
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $matchingQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'subject_id' => $subject->id,
        'level_id' => $level->id,
        'topic_id' => $topic->id,
        'question_type' => 'single_choice',
    ]);
    QuizQuestionItem::factory()->create([
        'company_id' => $company->id,
        'quiz_id' => $quiz->id,
        'question_id' => $matchingQuestion->id,
    ]);
    DB::table('lms_content_series_quizzes')->insert([
        'id' => (string) Str::uuid(),
        'company_id' => $company->id,
        'series_id' => $series->id,
        'quiz_id' => $quiz->id,
        'display_order' => 1,
        'is_primary' => true,
        'question_count' => 1,
        'metadata_json' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'question_type' => 'essay',
    ]);

    $this->actingAs($author)
        ->get(route('lms.question-bank.index', [
            'question_type' => 'single_choice',
            'subject_id' => $subject->id,
            'level_id' => $level->id,
            'topic_id' => $topic->id,
            'series_id' => $series->id,
            'per_page' => 100,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.questionType', 'single_choice')
            ->where('filters.subjectId', $subject->id)
            ->where('filters.levelId', $level->id)
            ->where('filters.topicId', $topic->id)
            ->where('filters.seriesId', $series->id)
            ->where('filters.perPage', 100)
            ->where('questions.meta.total', 1)
            ->where('questions.meta.perPage', 100)
            ->where('questions.data.0.id', $matchingQuestion->id)
        );
});

test('question bank index exposes paginator links for table navigation', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );

    QuestionBankQuestion::factory()
        ->count(21)
        ->create([
            'company_id' => $company->id,
            'status' => 'draft',
        ]);

    $this->actingAs($author)
        ->get(route('lms.question-bank.index', [
            'status' => 'draft',
            'per_page' => 20,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.perPage', 20)
            ->where('questions.meta.currentPage', 1)
            ->where('questions.meta.perPage', 20)
            ->where('questions.meta.lastPage', 2)
            ->where('questions.links.previous', null)
            ->where('questions.links.next', fn (?string $url): bool => $url !== null
                && str_contains($url, 'page=2')
                && str_contains($url, 'status=draft')
                && str_contains($url, 'per_page=20'))
            ->has('questions.data', 20)
        );
});

test('question manager can import questions with taxonomy from csv', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
    );
    $csv = implode("\n", [
        'prompt_md,question_type,points,difficulty,grading_method,visibility,subject,level,topic',
        'Imported greeting?,short_answer,2,n5,auto,company,Japanese,JLPT N5,Greetings',
    ]);

    $this->actingAs($author)
        ->get(route('lms.question-bank.import'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/question-bank/import', false)
            ->where('requiredHeaders.0', 'prompt_md')
        );

    $this->actingAs($author)
        ->post(route('lms.question-bank.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('questions.csv', $csv),
            'confirm_import' => true,
        ])
        ->assertRedirect(route('lms.question-bank.index'));

    $this->assertDatabaseHas('lms_question_bank_questions', [
        'company_id' => $company->id,
        'prompt_md' => 'Imported greeting?',
        'question_type' => 'short_answer',
    ]);
    $this->assertDatabaseHas('lms_question_subjects', [
        'company_id' => $company->id,
        'name' => 'Japanese',
    ]);
});

test('question manager can manage taxonomy records', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $subject = QuestionSubject::factory()->forCompany($company)->create(['name' => 'Japanese']);

    $this->actingAs($author)
        ->post(route('lms.question-bank.taxonomy.store'), [
            'type' => 'topic',
            'name' => 'Honorifics',
            'subject_id' => $subject->id,
            'display_order' => 4,
        ])
        ->assertRedirect(route('lms.question-bank.taxonomy'));

    $this->actingAs($author)
        ->get(route('lms.question-bank.taxonomy'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/question-bank/taxonomy', false)
            ->where('taxonomy.topics.0.name', 'Honorifics')
            ->where('taxonomy.topics.0.subjectName', 'Japanese')
        );
});

test('question manager can compare question versions', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Initial prompt',
    ]);
    $from = QuestionVersion::factory()->forQuestion($question)->create([
        'version_no' => 1,
        'snapshot_json' => ['prompt_md' => 'Initial prompt', 'points' => 1],
    ]);
    $to = QuestionVersion::factory()->forQuestion($question)->create([
        'version_no' => 2,
        'snapshot_json' => ['prompt_md' => 'Updated prompt', 'points' => 1],
    ]);

    $this->actingAs($author)
        ->get(route('lms.question-bank.compare', [
            'question' => $question,
            'from' => $from->id,
            'to' => $to->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/question-bank/compare', false)
            ->where('comparison.from.versionNo', 1)
            ->where('comparison.to.versionNo', 2)
            ->where('comparison.changedKeys.0', 'prompt_md')
        );
});

test('quiz author can add question items using frozen question versions', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Frozen prompt?',
        'status' => 'published',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => [
            'prompt_md' => 'Frozen prompt?',
            'points' => 2,
        ],
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.questions.store', $quiz), [
            'section_id' => $section->id,
            'item_type' => 'fixed_question',
            'question_id' => $question->id,
            'question_version_id' => $questionVersion->id,
            'display_order' => 1,
            'is_required' => true,
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $question->forceFill(['prompt_md' => 'Changed prompt?'])->save();

    $item = QuizQuestionItem::query()->where('quiz_id', $quiz->id)->firstOrFail();

    expect($item->question_version_id)->toBe($questionVersion->id)
        ->and($item->questionVersion->snapshot_json['prompt_md'])->toBe('Frozen prompt?')
        ->and($item->points)->toEqual(2);
});

test('quiz author cannot add the same fixed question twice', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
    ]);

    $this->actingAs($author)
        ->from(route('lms.quizzes.show', $quiz))
        ->post(route('lms.quizzes.questions.store', $quiz), [
            'section_id' => $section->id,
            'item_type' => 'fixed_question',
            'question_id' => $question->id,
            'question_version_id' => $questionVersion->id,
            'is_required' => true,
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz))
        ->assertSessionHasErrors('question_id');

    expect(QuizQuestionItem::query()
        ->where('quiz_id', $quiz->id)
        ->where('question_id', $question->id)
        ->count())->toBe(1);
});

test('quiz author can bulk add published question bank questions and auto create default section', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => null,
    ]);
    $firstQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'First published question?',
        'status' => 'published',
    ]);
    $secondQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Second published question?',
        'status' => 'published',
    ]);
    $firstVersion = QuestionVersion::factory()->forQuestion($firstQuestion)->create([
        'snapshot_json' => ['prompt_md' => 'First published question?', 'points' => 2],
    ]);
    $secondVersion = QuestionVersion::factory()->forQuestion($secondQuestion)->create([
        'snapshot_json' => ['prompt_md' => 'Second published question?', 'points' => 3],
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.questions.bulk-store', $quiz), [
            'question_ids' => [$firstQuestion->id, $secondQuestion->id],
            'is_required' => true,
            'skip_existing' => true,
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $section = QuizSection::query()->where('quiz_id', $quiz->id)->firstOrFail();
    $items = QuizQuestionItem::query()
        ->where('quiz_id', $quiz->id)
        ->orderBy('display_order')
        ->get();

    expect($section->title)->toBe('Phần 1')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->section_id)->toBe($section->id)
        ->and($items[0]->question_id)->toBe($firstQuestion->id)
        ->and($items[0]->question_version_id)->toBe($firstVersion->id)
        ->and($items[0]->display_order)->toBe(1)
        ->and($items[0]->points)->toEqual(2)
        ->and($items[1]->question_id)->toBe($secondQuestion->id)
        ->and($items[1]->question_version_id)->toBe($secondVersion->id)
        ->and($items[1]->display_order)->toBe(2)
        ->and($items[1]->points)->toEqual(3)
        ->and($quiz->settings()->firstOrFail()->question_count)->toBe(2);
});

test('quiz bulk add skips duplicate fixed questions even when skip existing is false', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $section = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 1]);
    $firstQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
    ]);
    $secondQuestion = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
    ]);
    $firstVersion = QuestionVersion::factory()->forQuestion($firstQuestion)->create();
    QuestionVersion::factory()->forQuestion($secondQuestion)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $firstQuestion->id,
        'question_version_id' => $firstVersion->id,
        'display_order' => 1,
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.questions.bulk-store', $quiz), [
            'section_id' => $section->id,
            'question_ids' => [$firstQuestion->id, $secondQuestion->id],
            'is_required' => true,
            'skip_existing' => false,
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    expect(QuizQuestionItem::query()->where('quiz_id', $quiz->id)->count())->toBe(2)
        ->and(QuizQuestionItem::query()
            ->where('quiz_id', $quiz->id)
            ->where('question_id', $firstQuestion->id)
            ->count())->toBe(1)
        ->and(QuizQuestionItem::query()
            ->where('quiz_id', $quiz->id)
            ->where('question_id', $secondQuestion->id)
            ->firstOrFail()
            ->display_order)->toBe(2);
});

test('quiz bulk add rejects unpublished questions', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'status' => 'draft',
    ]);
    QuestionVersion::factory()->forQuestion($question)->create();

    $this->actingAs($author)
        ->from(route('lms.quizzes.show', $quiz))
        ->post(route('lms.quizzes.questions.bulk-store', $quiz), [
            'question_ids' => [$question->id],
            'is_required' => true,
            'skip_existing' => true,
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz))
        ->assertSessionHasErrors('question_ids.0');

    expect(QuizQuestionItem::query()->where('quiz_id', $quiz->id)->count())->toBe(0);
});

test('quiz bulk add requires update permission', function () {
    $company = Company::factory()->create();
    $viewer = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
    ]);
    QuestionVersion::factory()->forQuestion($question)->create();

    $this->actingAs($viewer)
        ->post(route('lms.quizzes.questions.bulk-store', $quiz), [
            'question_ids' => [$question->id],
            'is_required' => true,
            'skip_existing' => true,
        ])
        ->assertForbidden();
});

test('quiz author can reorder quiz sections and question items', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    $firstSection = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 1]);
    $secondSection = QuizSection::factory()->forQuiz($quiz)->create(['display_order' => 2]);
    $firstItem = QuizQuestionItem::factory()->forQuiz($quiz, $firstSection)->create(['display_order' => 1]);
    $secondItem = QuizQuestionItem::factory()->forQuiz($quiz, $secondSection)->create(['display_order' => 2]);

    $this->actingAs($author)
        ->patch(route('lms.quizzes.sections.reorder', $quiz), [
            'sections' => [
                ['id' => $firstSection->id, 'display_order' => 20],
                ['id' => $secondSection->id, 'display_order' => 10],
            ],
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $this->actingAs($author)
        ->patch(route('lms.quizzes.questions.reorder', $quiz), [
            'items' => [
                ['id' => $firstItem->id, 'section_id' => $secondSection->id, 'display_order' => 30],
                ['id' => $secondItem->id, 'section_id' => $firstSection->id, 'display_order' => 10],
            ],
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $this->assertDatabaseHas('lms_quiz_sections', [
        'id' => $firstSection->id,
        'display_order' => 20,
    ]);
    $this->assertDatabaseHas('lms_quiz_question_items', [
        'id' => $firstItem->id,
        'section_id' => $secondSection->id,
        'display_order' => 30,
    ]);
});

test('quiz publication creates an immutable quiz version snapshot', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Publishable Quiz',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create(['title' => 'Vocabulary']);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Original prompt?',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => ['prompt_md' => 'Original prompt?'],
    ]);
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $version = QuizVersion::query()->where('quiz_id', $quiz->id)->firstOrFail();
    $quiz->forceFill(['title' => 'Mutated Quiz'])->save();
    $question->forceFill(['prompt_md' => 'Mutated prompt?'])->save();

    expect($version->version_no)->toBe(1)
        ->and($version->snapshot_json['quiz']['title'])->toBe('Publishable Quiz')
        ->and($version->snapshot_json['items'][0]['question_snapshot']['prompt_md'])->toBe('Original prompt?')
        ->and($version->fresh()->snapshot_json['quiz']['title'])->toBe('Publishable Quiz')
        ->and($quiz->fresh()->status->value)->toBe('published');
});

test('published quiz can be edited and republished as a new immutable version', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Original Quiz',
        'quiz_type' => 'checkpoint',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'attempt_limit' => 2,
        'grading_mode' => 'auto',
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
        'show_result_policy' => 'after_submit',
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create(['title' => 'Part 1']);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Versioned prompt?',
        'status' => 'published',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => ['prompt_md' => 'Versioned prompt?', 'points' => 1],
    ]);
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $firstVersion = QuizVersion::query()
        ->where('quiz_id', $quiz->id)
        ->where('version_no', 1)
        ->firstOrFail();
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $lesson = Lesson::factory()->forCourseModule($course, $module)->create(['lesson_type' => 'quiz']);
    LessonQuizBinding::factory()->create([
        'company_id' => $company->id,
        'lesson_id' => $lesson->id,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $firstVersion->id,
        'quiz_snapshot_json' => $firstVersion->snapshot_json,
    ]);

    $this->actingAs($author)
        ->patch(route('lms.quizzes.update', $quiz), [
            'title' => 'Updated Quiz',
            'description' => 'Updated description',
            'quiz_type' => 'checkpoint',
            'visibility' => 'private',
            'time_limit_minutes' => null,
            'attempt_limit' => 2,
            'shuffle_questions' => false,
            'shuffle_choices' => false,
            'randomize_sections' => false,
            'pass_score' => null,
            'grading_mode' => 'auto',
            'question_selection_mode' => 'fixed',
            'show_result_policy' => 'after_submit',
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $secondVersion = QuizVersion::query()
        ->where('quiz_id', $quiz->id)
        ->where('version_no', 2)
        ->firstOrFail();

    expect(QuizVersion::query()->where('quiz_id', $quiz->id)->count())->toBe(2)
        ->and($firstVersion->fresh()->snapshot_json['quiz']['title'])->toBe('Original Quiz')
        ->and($secondVersion->snapshot_json['quiz']['title'])->toBe('Updated Quiz')
        ->and(LessonQuizBinding::query()->where('lesson_id', $lesson->id)->firstOrFail()->quiz_version_id)->toBe($firstVersion->id);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quiz.builderState.canEdit', true)
            ->where('quiz.builderState.isLocked', false)
            ->where('quiz.publishState.hasUnpublishedChanges', false)
            ->where('quiz.publishState.nextVersionNo', 3)
            ->where('quiz.versions.0.versionNo', 2)
            ->where('quiz.versions.0.isLatest', true)
            ->where('quiz.versions.1.versionNo', 1)
            ->where('quiz.versions.1.lessonBindingsCount', 1)
        );
});

test('published quiz section title changes are republished as a new version', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentUpdate,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'title' => 'Section Version Quiz',
        'quiz_type' => 'checkpoint',
    ]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'grading_mode' => 'auto',
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
        'show_result_policy' => 'after_submit',
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create([
        'title' => 'Part 1',
        'display_order' => 1,
    ]);
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $company->id,
        'prompt_md' => 'Section prompt?',
        'status' => 'published',
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => ['prompt_md' => 'Section prompt?', 'points' => 1],
    ]);
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
    ]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $firstVersion = QuizVersion::query()
        ->where('quiz_id', $quiz->id)
        ->where('version_no', 1)
        ->firstOrFail();

    $this->actingAs($author)
        ->patch(route('lms.quizzes.sections.update', [$quiz, $section]), [
            'title' => 'Reading',
        ])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    expect($section->fresh()->title)->toBe('Reading');

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quiz.sections.0.title', 'Reading')
            ->where('quiz.publishState.hasUnpublishedChanges', true)
            ->where('quiz.publishState.canPublishNow', true)
            ->where('quiz.publishState.nextVersionNo', 2)
        );

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $secondVersion = QuizVersion::query()
        ->where('quiz_id', $quiz->id)
        ->where('version_no', 2)
        ->firstOrFail();

    expect(QuizVersion::query()->where('quiz_id', $quiz->id)->count())->toBe(2)
        ->and($firstVersion->fresh()->snapshot_json['sections'][0]['title'])->toBe('Part 1')
        ->and($secondVersion->snapshot_json['sections'][0]['title'])->toBe('Reading');
});

test('published quiz without working copy changes cannot be republished', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 1,
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 1]);

    $this->actingAs($author)
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $version = QuizVersion::query()->where('quiz_id', $quiz->id)->firstOrFail();
    $snapshot = $version->snapshot_json;
    $version->forceFill([
        'snapshot_json' => [
            'quiz' => $snapshot['quiz'],
            'items' => $snapshot['items'],
            'sections' => $snapshot['sections'],
            'settings' => $snapshot['settings'],
        ],
    ])->save();

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quiz.publishState.hasUnpublishedChanges', false)
            ->where('quiz.publishState.canPublishNow', false)
            ->where('quiz.publishState.nextVersionNo', 2)
        );

    $this->actingAs($author)
        ->from(route('lms.quizzes.show', $quiz))
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz))
        ->assertSessionHasErrors('quiz');

    expect(QuizVersion::query()->where('quiz_id', $quiz->id)->count())->toBe(1);
});

test('fixed quiz publication normalizes stale configured question count', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentPublish,
    );
    $quiz = Quiz::factory()->create(['company_id' => $company->id]);
    QuizSetting::factory()->forQuiz($quiz)->create([
        'question_selection_mode' => 'fixed',
        'question_count' => 2,
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    QuizQuestionItem::factory()->forQuiz($quiz, $section)->create(['display_order' => 1]);

    $this->actingAs($author)
        ->get(route('lms.quizzes.show', $quiz))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('quiz.fixedItemsCount', 1)
            ->where('quiz.settings.question_count', 1)
        );

    $this->actingAs($author)
        ->from(route('lms.quizzes.show', $quiz))
        ->post(route('lms.quizzes.publish', $quiz), ['confirm_publish' => true])
        ->assertRedirect(route('lms.quizzes.show', $quiz));

    $version = QuizVersion::query()->where('quiz_id', $quiz->id)->firstOrFail();

    expect(QuizVersion::query()->where('quiz_id', $quiz->id)->count())->toBe(1)
        ->and($quiz->settings()->firstOrFail()->question_count)->toBe(1)
        ->and($version->snapshot_json['settings']['question_count'])->toBe(1);
});

test('lesson quiz binding references a published quiz version', function () {
    $company = Company::factory()->create();
    $author = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentCreate,
        Permission::LmsContentUpdate,
    );
    $course = Course::factory()->forCompany($company)->create();
    $module = CourseModule::factory()->forCourse($course)->create();
    $quiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
        'title' => 'Published checkpoint',
    ]);
    $quizVersion = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'quiz' => [
                'title' => 'Published checkpoint',
            ],
        ],
    ]);

    $this->actingAs($author)
        ->post(route('lms.courses.lessons.store', $course), [
            'module_id' => $module->id,
            'title' => 'Checkpoint lesson',
            'slug' => 'checkpoint-lesson',
            'lesson_type' => 'quiz',
            'estimated_duration_minutes' => 20,
            'is_free_preview' => false,
            'quiz_id' => $quiz->id,
            'quiz_version_id' => $quizVersion->id,
        ])
        ->assertRedirect();

    $binding = LessonQuizBinding::query()->where('quiz_id', $quiz->id)->firstOrFail();

    expect($binding->quiz_version_id)->toBe($quizVersion->id)
        ->and($binding->quiz_snapshot_json['quiz']['title'])->toBe('Published checkpoint');
});

test('question version history is visible only to authorized content users', function () {
    $company = Company::factory()->create();
    $viewer = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $outsider = User::factory()->for($company)->create();
    $question = QuestionBankQuestion::factory()->create(['company_id' => $company->id]);
    $version = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => ['prompt_md' => 'Versioned prompt'],
    ]);

    $this->actingAs($viewer)
        ->get(route('lms.question-bank.show', $question))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/question-bank/show', false)
            ->where('question.versions.0.id', $version->id)
            ->where('question.versions.0.can.view', true)
        );

    $this->actingAs($outsider)
        ->get(route('lms.question-bank.show', $question))
        ->assertForbidden();
});

test('quiz visibility is enforced by company and publication status', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $viewer = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
    );
    $publisher = grantLmsAssessmentPermissions(
        User::factory()->for($company)->create(),
        Permission::LmsContentView,
        Permission::LmsContentPublish,
    );
    $outsider = grantLmsAssessmentPermissions(
        User::factory()->for($otherCompany)->create(),
        Permission::LmsContentView,
    );
    $publishedQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'published',
        'visibility' => 'company',
    ]);
    $draftQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'draft',
        'visibility' => 'private',
    ]);
    $archivedQuiz = Quiz::factory()->create([
        'company_id' => $company->id,
        'status' => 'archived',
        'visibility' => 'private',
    ]);

    $this->actingAs($viewer)
        ->get(route('lms.quizzes.show', $publishedQuiz))
        ->assertSuccessful();

    $this->actingAs($outsider)
        ->get(route('lms.quizzes.show', $publishedQuiz))
        ->assertForbidden();

    $this->actingAs($publisher)
        ->post(route('lms.quizzes.publish', $archivedQuiz), ['confirm_publish' => true])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get(route('lms.quizzes.show', $draftQuiz))
        ->assertSuccessful();
});
