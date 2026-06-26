<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\LMS\Models\ContentSeries;
use Modules\LMS\Models\FlashcardCard;
use Modules\LMS\Models\FlashcardDeck;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\LessonFlashcardBinding;
use Modules\LMS\Models\MediaAsset;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizSetting;
use Modules\LMS\Models\QuizVersion;

test('legacy cosmos json importer creates quiz question media and flashcard records', function () {
    Storage::fake('public');

    $company = Company::factory()->create(['slug' => 'opendev']);
    $stagingPath = storage_path('framework/testing/legacy-cosmos-staging');
    $sourcePath = storage_path('framework/testing/legacy-source');

    prepareLegacyCosmosFixture($stagingPath, $sourcePath);
    DB::table('legacy_import_mappings')->insert([
        'id' => (string) Str::uuid(),
        'run_id' => null,
        'source' => 'cosmos',
        'source_table' => 'flashcard_decks',
        'source_id' => 'cosmos:quizlet:15',
        'target_table' => 'lms_lessons',
        'target_id' => (string) Str::uuid(),
        'checksum' => hash('sha256', 'legacy-stale-flashcard-mapping'),
        'source_payload_json' => json_encode(['legacy' => true], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('legacy:cosmos:import-json', [
        '--path' => $stagingPath,
        '--company' => $company->slug,
        '--disk' => 'public',
        '--media-prefix' => 'lms/legacy/cosmos-test',
    ])->assertSuccessful();

    expect(QuestionBankQuestion::query()->count())->toBe(1)
        ->and(QuestionVersion::query()->count())->toBe(1)
        ->and(Quiz::query()->count())->toBe(2)
        ->and(QuizQuestionItem::query()->count())->toBe(1)
        ->and(QuizVersion::query()->count())->toBe(1)
        ->and(MediaAsset::query()->count())->toBe(1)
        ->and(FlashcardDeck::query()->count())->toBe(1)
        ->and(FlashcardCard::query()->count())->toBe(1)
        ->and(FlashcardDeckVersion::query()->count())->toBe(1)
        ->and(LessonFlashcardBinding::query()->count())->toBe(1)
        ->and(ContentSeries::query()->count())->toBe(2);

    $question = QuestionBankQuestion::query()->firstOrFail();
    $quizVersion = QuizVersion::query()->firstOrFail();
    $flashcardDeck = FlashcardDeck::query()->firstOrFail();
    $flashcardVersion = FlashcardDeckVersion::query()->firstOrFail();
    $flashcards = LessonFlashcardBinding::query()->firstOrFail();

    expect($question->metadata_json['legacy']['old_quiz_id'])->toBe(1133)
        ->and($question->stimulus_json['media'][0]['source'])->toBe('media_asset')
        ->and($quizVersion->snapshot_json['items'][0]['question_snapshot']['prompt_md'])->toBe('問017')
        ->and($flashcardDeck->title)->toBe('Legacy Flashcards')
        ->and($flashcardVersion->snapshot_json['cards'][0]['front'])->toBe('みます')
        ->and($flashcards->flashcard_deck_id)->toBe($flashcardDeck->id)
        ->and($flashcards->flashcard_deck_version_id)->toBe($flashcardVersion->id)
        ->and($flashcards->flashcard_snapshot_json['cards'][0]['front'])->toBe('みます')
        ->and($flashcards->flashcard_snapshot_json['cards'][0]['back'])->toBe('xem');

    expect(QuizSetting::query()
        ->whereHas('quiz', fn ($query) => $query->where('title', 'Legacy Empty Quiz'))
        ->firstOrFail()
        ->question_count)->toBeNull();
    expect(mb_strlen(QuizSection::query()->where('display_order', 2)->firstOrFail()->title))->toBe(255);
    expect(ContentSeries::query()->where('slug', 'n3-choukai')->firstOrFail()->quizzes()->count())->toBe(1)
        ->and(ContentSeries::query()->where('slug', 'n5-vocabulary')->firstOrFail()->lessons()->count())->toBe(1);

    Storage::disk('public')->assertExists('lms/legacy/cosmos-test/quizzes/quiz-uuid/audio.mp3');
    $this->assertDatabaseHas('legacy_import_runs', ['source' => 'cosmos_db_2023_07_16', 'status' => 'completed']);
    $this->assertDatabaseHas('legacy_import_mappings', ['source_table' => 'questions', 'target_table' => 'lms_question_bank_questions']);
    $this->assertDatabaseHas('legacy_import_mappings', ['source_table' => 'flashcard_decks', 'target_table' => 'lms_flashcard_decks']);
    $this->assertDatabaseHas('legacy_import_mappings', ['source_table' => 'flashcard_deck_versions', 'target_table' => 'lms_flashcard_deck_versions']);
    $this->assertDatabaseHas('legacy_import_mappings', ['source_table' => 'flashcard_cards', 'target_table' => 'lms_flashcard_cards']);
    $this->assertDatabaseMissing('legacy_import_mappings', ['source_table' => 'flashcard_decks', 'target_table' => 'lms_lessons']);
});

test('legacy cosmos purge removes imported records and media', function () {
    Storage::fake('public');

    $company = Company::factory()->create(['slug' => 'opendev']);
    $stagingPath = storage_path('framework/testing/legacy-cosmos-staging');
    $sourcePath = storage_path('framework/testing/legacy-source');

    prepareLegacyCosmosFixture($stagingPath, $sourcePath);

    $this->artisan('legacy:cosmos:import-json', [
        '--path' => $stagingPath,
        '--company' => $company->slug,
        '--disk' => 'public',
        '--media-prefix' => 'lms/legacy/cosmos-test',
    ])->assertSuccessful();

    Storage::disk('public')->assertExists('lms/legacy/cosmos-test/quizzes/quiz-uuid/audio.mp3');

    $this->artisan('legacy:cosmos:purge', [
        '--company' => $company->slug,
        '--disk' => 'public',
        '--force' => true,
    ])->assertSuccessful();

    expect(QuestionBankQuestion::query()->count())->toBe(0)
        ->and(QuestionVersion::query()->count())->toBe(0)
        ->and(Quiz::query()->count())->toBe(0)
        ->and(QuizQuestionItem::query()->count())->toBe(0)
        ->and(QuizVersion::query()->count())->toBe(0)
        ->and(MediaAsset::query()->count())->toBe(0)
        ->and(FlashcardDeck::query()->count())->toBe(0)
        ->and(FlashcardCard::query()->count())->toBe(0)
        ->and(FlashcardDeckVersion::query()->count())->toBe(0)
        ->and(LessonFlashcardBinding::query()->count())->toBe(0)
        ->and(ContentSeries::query()->count())->toBe(0);

    Storage::disk('public')->assertMissing('lms/legacy/cosmos-test/quizzes/quiz-uuid/audio.mp3');
    $this->assertDatabaseMissing('legacy_import_mappings', ['source' => 'cosmos']);
    $this->assertDatabaseMissing('legacy_import_runs', ['source' => 'cosmos_db_2023_07_16']);
});

test('legacy cosmos importer transcodes asf audio disguised as mp3', function () {
    Storage::fake('public');

    $company = Company::factory()->create(['slug' => 'opendev']);
    $stagingPath = storage_path('framework/testing/legacy-cosmos-staging');
    $sourcePath = storage_path('framework/testing/legacy-source');
    $fakeBinPath = storage_path('framework/testing/fake-bin');
    $originalPath = getenv('PATH') ?: '';

    prepareLegacyCosmosFixture($stagingPath, $sourcePath);
    prepareFakeFfmpeg($fakeBinPath);

    $asfHeader = hex2bin('3026b2758e66cf11a6d900aa0062ce6c');
    file_put_contents($sourcePath.'/quiz-uuid/audio.mp3', $asfHeader.'legacy-asf-audio');
    putenv("PATH={$fakeBinPath}:{$originalPath}");

    try {
        $this->artisan('legacy:cosmos:import-json', [
            '--path' => $stagingPath,
            '--company' => $company->slug,
            '--disk' => 'public',
            '--media-prefix' => 'lms/legacy/cosmos-test',
            '--only' => 'media',
        ])->assertSuccessful();
    } finally {
        putenv("PATH={$originalPath}");
    }

    $asset = MediaAsset::query()->firstOrFail();

    expect(Storage::disk('public')->get('lms/legacy/cosmos-test/quizzes/quiz-uuid/audio.mp3'))->toBe('mp3-data')
        ->and($asset->mime_type)->toBe('audio/mpeg')
        ->and($asset->size_bytes)->toBe(strlen('mp3-data'))
        ->and($asset->checksum)->toBe(hash('sha256', 'mp3-data'))
        ->and($asset->metadata_json['normalization'])->toMatchArray([
            'source_container' => 'asf',
            'transcoded_to' => 'audio/mpeg',
            'tool' => 'ffmpeg',
        ]);
});

function prepareLegacyCosmosFixture(string $stagingPath, string $sourcePath): void
{
    if (is_dir($stagingPath)) {
        collect(glob($stagingPath.'/*') ?: [])->each(fn (string $path) => unlink($path));
    }

    if (! is_dir($stagingPath)) {
        mkdir($stagingPath, 0777, true);
    }

    if (! is_dir($sourcePath.'/quiz-uuid')) {
        mkdir($sourcePath.'/quiz-uuid', 0777, true);
    }

    file_put_contents($sourcePath.'/quiz-uuid/audio.mp3', 'audio');

    file_put_contents($stagingPath.'/manifest.json', json_encode([
        'schema_version' => 1,
        'source' => 'cosmos_db_2023_07_16',
        'counts' => [],
    ], JSON_THROW_ON_ERROR));

    writeJsonl($stagingPath.'/taxonomy_manifest.jsonl', [
        [
            'subject' => 'Legacy Cosmos',
            'level' => 'N3',
            'topic' => 'Listening',
            'skill' => 'listening',
        ],
        [
            'subject' => 'Legacy Cosmos',
            'level' => 'N5',
            'topic' => 'Vocabulary',
            'skill' => 'vocabulary',
        ],
    ]);

    writeJsonl($stagingPath.'/media_manifest.jsonl', [[
        'stable_key' => 'cosmos:media:quiz-uuid:audio.mp3',
        'legacy' => [
            'old_quiz_uuid' => 'quiz-uuid',
            'file_name' => 'audio.mp3',
            'source_path' => 'storage/framework/testing/legacy-source/quiz-uuid/audio.mp3',
        ],
        'asset' => [
            'asset_type' => 'audio',
            'mime_type' => 'audio/mpeg',
            'size_bytes' => 5,
            'sha256' => hash('sha256', 'audio'),
        ],
        'usage' => ['referenced' => true, 'orphan' => false],
    ]]);

    writeJsonl($stagingPath.'/questions.jsonl', [[
        'stable_key' => 'cosmos:quiz:1133:item:1',
        'legacy' => [
            'source' => 'cosmos',
            'old_quiz_id' => 1133,
            'old_quiz_uuid' => 'quiz-uuid',
            'old_item_id' => 1,
        ],
        'taxonomy' => [
            'subject' => 'Legacy Cosmos',
            'level' => 'N3',
            'topic' => 'Listening',
            'skill' => 'listening',
            'source_set' => 'N3 Choukai',
        ],
        'question' => [
            'question_type' => 'listening',
            'prompt_md' => '問017',
            'stimulus_json' => [
                'media' => [[
                    'legacy_media_key' => 'cosmos:media:quiz-uuid:audio.mp3',
                    'type' => 'audio',
                    'title' => 'audio.mp3',
                ]],
            ],
            'choices_json' => [['key' => 'a', 'text' => '1'], ['key' => 'b', 'text' => '2']],
            'correct_answer_json' => ['key' => 'b'],
            'answer_schema_json' => null,
            'explanation_md' => null,
            'points' => 1,
            'difficulty' => null,
            'grading_method' => 'auto',
            'status' => 'published',
            'visibility' => 'company',
        ],
        'quality' => ['import_confidence' => 'high', 'warnings' => [], 'has_audio' => true],
    ]]);

    writeJsonl($stagingPath.'/quizzes.jsonl', [
        [
            'stable_key' => 'cosmos:quiz:1133',
            'legacy' => ['old_quiz_id' => 1133, 'old_quiz_uuid' => 'quiz-uuid'],
            'quiz' => [
                'title' => 'Legacy Listening Quiz',
                'description' => null,
                'quiz_type' => 'practice',
                'status' => 'published',
                'visibility' => 'company',
            ],
            'settings' => [
                'time_limit_minutes' => null,
                'attempt_limit' => null,
                'shuffle_questions' => false,
                'shuffle_choices' => false,
                'randomize_sections' => false,
                'pass_score' => null,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'fixed',
                'show_result_policy' => 'after_submit',
            ],
            'quality' => ['publishable' => true, 'warnings' => []],
        ],
        [
            'stable_key' => 'cosmos:quiz:empty',
            'legacy' => ['old_quiz_id' => 9999, 'old_quiz_uuid' => 'empty-quiz-uuid'],
            'quiz' => [
                'title' => 'Legacy Empty Quiz',
                'description' => null,
                'quiz_type' => 'practice',
                'status' => 'draft',
                'visibility' => 'company',
            ],
            'settings' => [
                'time_limit_minutes' => null,
                'attempt_limit' => null,
                'shuffle_questions' => false,
                'shuffle_choices' => false,
                'randomize_sections' => false,
                'pass_score' => null,
                'grading_mode' => 'auto',
                'question_selection_mode' => 'fixed',
                'show_result_policy' => 'after_submit',
            ],
            'quality' => ['publishable' => false, 'warnings' => ['missing_questions']],
        ],
    ]);

    writeJsonl($stagingPath.'/quiz_sections.jsonl', [
        [
            'stable_key' => 'cosmos:quiz:1133:section:Questions',
            'quiz_stable_key' => 'cosmos:quiz:1133',
            'title' => 'Questions',
            'display_order' => 1,
            'legacy' => [],
        ],
        [
            'stable_key' => 'cosmos:quiz:empty:section:long',
            'quiz_stable_key' => 'cosmos:quiz:empty',
            'title' => str_repeat('Long section title ', 20),
            'display_order' => 2,
            'legacy' => [],
        ],
    ]);

    writeJsonl($stagingPath.'/quiz_items.jsonl', [[
        'stable_key' => 'cosmos:quiz:1133:item:1',
        'quiz_stable_key' => 'cosmos:quiz:1133',
        'section_stable_key' => 'cosmos:quiz:1133:section:Questions',
        'question_stable_key' => 'cosmos:quiz:1133:item:1',
        'item_type' => 'fixed_question',
        'display_order' => 1,
        'points' => 1,
        'is_required' => true,
        'settings_json' => [],
    ]]);

    writeJsonl($stagingPath.'/flashcard_decks.jsonl', [[
        'stable_key' => 'cosmos:quizlet:15',
        'legacy' => ['old_quizlet_id' => 15, 'old_quizlet_uuid' => 'quizlet-uuid'],
        'taxonomy' => ['subject' => 'Legacy Cosmos', 'level' => 'N5', 'topic' => 'Vocabulary', 'source_set' => 'N5 Vocabulary'],
        'lesson' => ['title' => 'Legacy Flashcards', 'status' => 'draft'],
        'cards' => [[
            'stable_key' => 'cosmos:quizlet:15:card:1',
            'front' => 'みます',
            'back' => 'xem',
            'legacy' => ['old_card_id' => 1],
        ]],
        'quality' => ['card_count' => 1, 'warnings' => []],
    ]]);
}

function prepareFakeFfmpeg(string $fakeBinPath): void
{
    if (! is_dir($fakeBinPath)) {
        mkdir($fakeBinPath, 0777, true);
    }

    $scriptPath = $fakeBinPath.'/ffmpeg';
    file_put_contents($scriptPath, <<<'SH'
#!/bin/sh
for arg in "$@"; do
  output="$arg"
done
printf 'mp3-data' > "$output"
SH);
    chmod($scriptPath, 0755);
}

function writeJsonl(string $path, array $rows): void
{
    file_put_contents($path, collect($rows)
        ->map(fn (array $row): string => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
        ->implode(PHP_EOL).PHP_EOL);
}
