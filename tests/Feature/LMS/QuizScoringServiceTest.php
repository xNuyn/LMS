<?php

use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Services\Assessment\QuizScoringService;

test('auto scoring grades exact match answers and calculates attempt totals', function () {
    $attempt = QuizAttempt::factory()->create([
        'settings_snapshot_json' => ['grading_mode' => 'auto', 'pass_score' => 2],
    ]);
    $singleItemId = quizScoringItem($attempt, 1);
    $multipleItemId = quizScoringItem($attempt, 2);
    $numericItemId = quizScoringItem($attempt, 1);
    $attempt->update(['quiz_snapshot_json' => [
        'items' => [
            ['id' => $singleItemId, 'points' => 1],
            ['id' => $multipleItemId, 'points' => 2],
            ['id' => $numericItemId, 'points' => 1],
        ],
    ]]);

    quizAttemptAnswer($attempt, $singleItemId, 'single_choice', ['key' => 'a'], ['key' => 'a']);
    quizAttemptAnswer($attempt, $multipleItemId, 'multiple_choice', ['keys' => ['c', 'a']], ['keys' => ['a', 'c']]);
    quizAttemptAnswer($attempt, $numericItemId, 'numeric', ['value' => 4.9], ['value' => 5, 'tolerance' => 0.2]);

    $scored = app(QuizScoringService::class)->score($attempt);

    expect((float) $scored->score)->toBe(4.0)
        ->and((float) $scored->max_score)->toBe(4.0)
        ->and($scored->passed)->toBeTrue()
        ->and(QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->where('is_correct', true)->count())->toBe(3);
});

test('auto scoring grades text ordering matching and true false answers', function () {
    $attempt = QuizAttempt::factory()->create([
        'settings_snapshot_json' => ['grading_mode' => 'auto'],
    ]);
    $trueItemId = quizScoringItem($attempt, 1);
    $fillItemId = quizScoringItem($attempt, 1);
    $orderItemId = quizScoringItem($attempt, 1);
    $matchItemId = quizScoringItem($attempt, 1);
    $attempt->update(['quiz_snapshot_json' => [
        'items' => [
            ['id' => $trueItemId, 'points' => 1],
            ['id' => $fillItemId, 'points' => 1],
            ['id' => $orderItemId, 'points' => 1],
            ['id' => $matchItemId, 'points' => 1],
        ],
    ]]);

    quizAttemptAnswer($attempt, $trueItemId, 'true_false', ['value' => true], ['value' => false]);
    quizAttemptAnswer($attempt, $fillItemId, 'fill_blank', ['values' => ['  GoZaImAsU  ']], ['accepted' => ['gozaimasu']], ['answer_schema_json' => ['case_sensitive' => false]]);
    quizAttemptAnswer($attempt, $orderItemId, 'ordering', ['order' => ['a', 'i', 'u']], ['order' => ['a', 'i', 'u']]);
    quizAttemptAnswer($attempt, $matchItemId, 'matching', ['pairs' => [['left' => 'ohayou', 'right' => 'morning']]], ['pairs' => [['ohayou', 'morning']]]);

    $scored = app(QuizScoringService::class)->score($attempt);

    expect((float) $scored->score)->toBe(3.0)
        ->and((float) $scored->max_score)->toBe(4.0)
        ->and($scored->passed)->toBeNull()
        ->and(QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->where('is_correct', false)->count())->toBe(1);
});

test('manual grading mode leaves attempt score pending', function () {
    $attempt = QuizAttempt::factory()->create([
        'status' => QuizAttemptStatus::Submitted,
        'settings_snapshot_json' => ['grading_mode' => 'manual', 'pass_score' => 1],
    ]);
    $essayItemId = quizScoringItem($attempt, 3);
    $attempt->update(['quiz_snapshot_json' => [
        'items' => [
            ['id' => $essayItemId, 'points' => 3],
        ],
    ]]);

    quizAttemptAnswer($attempt, $essayItemId, 'essay', ['text' => 'Manual answer'], null, ['grading_method' => 'manual']);

    $scored = app(QuizScoringService::class)->score($attempt);
    $answer = QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->firstOrFail();

    expect($scored->score)->toBeNull()
        ->and((float) $scored->max_score)->toBe(3.0)
        ->and($scored->passed)->toBeNull()
        ->and($answer->score)->toBeNull()
        ->and($answer->is_correct)->toBeNull()
        ->and((float) $answer->max_score)->toBe(3.0);
});

test('mixed grading scores auto answers and keeps attempt total pending', function () {
    $attempt = QuizAttempt::factory()->create([
        'settings_snapshot_json' => ['grading_mode' => 'mixed', 'pass_score' => 2],
    ]);
    $choiceItemId = quizScoringItem($attempt, 2);
    $essayItemId = quizScoringItem($attempt, 3);
    $attempt->update(['quiz_snapshot_json' => [
        'items' => [
            ['id' => $choiceItemId, 'points' => 2],
            ['id' => $essayItemId, 'points' => 3],
        ],
    ]]);

    quizAttemptAnswer($attempt, $choiceItemId, 'single_choice', ['key' => 'a'], ['key' => 'a']);
    quizAttemptAnswer($attempt, $essayItemId, 'essay', ['text' => 'Manual answer'], null, ['grading_method' => 'manual']);

    $scored = app(QuizScoringService::class)->score($attempt);
    $autoAnswer = QuizAttemptAnswer::query()
        ->where('attempt_id', $attempt->id)
        ->where('item_id', $choiceItemId)
        ->firstOrFail();

    expect($scored->score)->toBeNull()
        ->and((float) $scored->max_score)->toBe(5.0)
        ->and($scored->passed)->toBeNull()
        ->and((float) $autoAnswer->score)->toBe(2.0)
        ->and($autoAnswer->is_correct)->toBeTrue();
});

function quizScoringItem(QuizAttempt $attempt, int $points): string
{
    return QuizQuestionItem::factory()->create([
        'company_id' => $attempt->company_id,
        'quiz_id' => $attempt->quiz_id,
        'points' => $points,
    ])->id;
}

/**
 * @param  array<string, mixed>  $answer
 * @param  array<string, mixed>|null  $correctAnswer
 * @param  array<string, mixed>  $snapshotOverrides
 */
function quizAttemptAnswer(
    QuizAttempt $attempt,
    string $itemId,
    string $questionType,
    array $answer,
    ?array $correctAnswer,
    array $snapshotOverrides = [],
): QuizAttemptAnswer {
    return QuizAttemptAnswer::factory()->forAttempt($attempt)->create([
        'item_id' => $itemId,
        'display_order' => QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->count() + 1,
        'question_type' => $questionType,
        'prompt_snapshot_json' => array_merge([
            'question_type' => $questionType,
            'correct_answer_json' => $correctAnswer,
            'grading_method' => 'auto',
        ], $snapshotOverrides),
        'answer_json' => $answer,
        'is_answered' => true,
    ]);
}
