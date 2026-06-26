<?php

use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Services\Student\StudentQuizResultService;

test('after submit policy shows score immediately after submission', function () {
    [$learner, $attempt] = quizResultFixture('after_submit');

    $result = app(StudentQuizResultService::class)->result($learner, $attempt);

    expect($result['resultVisible'])->toBeTrue()
        ->and($result['score'])->toEqual('8.00')
        ->and($result['maxScore'])->toEqual('10.00')
        ->and($result['passed'])->toBeTrue();
});

test('after close policy waits until quiz availability closes', function () {
    [$learner, $attempt] = quizResultFixture('after_close', availableUntil: now()->addHour()->toISOString());

    $hidden = app(StudentQuizResultService::class)->result($learner, $attempt);
    $attempt->update(['settings_snapshot_json' => [
        'show_result_policy' => 'after_close',
        'available_until' => now()->subMinute()->toISOString(),
    ]]);
    $visible = app(StudentQuizResultService::class)->result($learner, $attempt->refresh());

    expect($hidden['resultVisible'])->toBeFalse()
        ->and($hidden['score'])->toBeNull()
        ->and($visible['resultVisible'])->toBeTrue()
        ->and($visible['score'])->toEqual('8.00');
});

test('manual release policy waits for score release timestamp', function () {
    [$learner, $attempt] = quizResultFixture('manual_release');

    $hidden = app(StudentQuizResultService::class)->result($learner, $attempt);
    $attempt->update(['score_released_at' => now()]);
    $visible = app(StudentQuizResultService::class)->result($learner, $attempt->refresh());

    expect($hidden['resultVisible'])->toBeFalse()
        ->and($visible['resultVisible'])->toBeTrue();
});

test('never policy keeps score hidden', function () {
    [$learner, $attempt] = quizResultFixture('never', scoreReleasedAt: now());

    $result = app(StudentQuizResultService::class)->result($learner, $attempt);

    expect($result['resultVisible'])->toBeFalse()
        ->and($result['score'])->toBeNull()
        ->and($result['answers'][0]['isCorrect'])->toBeNull();
});

test('review policy controls correct answers explanations and teacher feedback', function () {
    [$learner, $attempt] = quizResultFixture('after_submit', [
        'show_correct_answers' => true,
        'show_explanations' => true,
        'show_teacher_feedback' => true,
    ]);

    $visible = app(StudentQuizResultService::class)->result($learner, $attempt);
    $attempt->update(['settings_snapshot_json' => [
        'show_result_policy' => 'never',
        'review_policy_json' => [
            'show_correct_answers' => true,
            'show_explanations' => true,
            'show_teacher_feedback' => true,
        ],
    ]]);
    $hidden = app(StudentQuizResultService::class)->result($learner, $attempt->refresh());

    expect($visible['answers'][0]['correctAnswer'])->toBe(['key' => 'a'])
        ->and($visible['answers'][0]['prompt'])->toBe('こんにちは means?')
        ->and($visible['answers'][0]['choices'])->toBe([
            ['key' => 'a', 'text' => 'Hello'],
            ['key' => 'b', 'text' => 'Goodbye'],
        ])
        ->and($visible['answers'][0]['explanation'])->toBe('Because it is the greeting.')
        ->and($visible['answers'][0]['teacherFeedback'])->toBe('Good work.')
        ->and($hidden['answers'][0]['correctAnswer'])->toBeNull()
        ->and($hidden['answers'][0]['explanation'])->toBeNull()
        ->and($hidden['answers'][0]['teacherFeedback'])->toBeNull();
});

test('assignment grade feedback is hidden until returned and released', function () {
    [$learner, $attempt] = quizResultFixture('manual_release', [
        'show_teacher_feedback' => true,
    ], scoreReleasedAt: now());
    $grade = AssignmentGrade::factory()->create([
        'company_id' => $attempt->company_id,
        'classroom_id' => $attempt->classroom_id,
        'learner_id' => $learner->id,
        'quiz_attempt_id' => $attempt->id,
        'status' => AssignmentGradeStatus::Graded,
        'feedback_md' => 'Not released yet.',
    ]);

    $hidden = app(StudentQuizResultService::class)->result($learner, $attempt);
    $grade->update([
        'status' => AssignmentGradeStatus::Returned,
        'returned_at' => now(),
        'feedback_md' => 'Released teacher feedback.',
    ]);
    $visible = app(StudentQuizResultService::class)->result($learner, $attempt->refresh());

    expect($hidden['teacherFeedback'])->toBeNull()
        ->and($visible['teacherFeedback'])->toBe('Released teacher feedback.');
});

/**
 * @param  array<string, bool>  $reviewPolicy
 * @return array{0: User, 1: QuizAttempt}
 */
function quizResultFixture(
    string $showResultPolicy,
    array $reviewPolicy = [],
    ?string $availableUntil = null,
    mixed $scoreReleasedAt = null,
): array {
    $learner = User::factory()->create();
    $attempt = QuizAttempt::factory()->create([
        'company_id' => $learner->company_id,
        'learner_id' => $learner->id,
        'status' => QuizAttemptStatus::Submitted,
        'submitted_at' => now(),
        'score' => 8,
        'max_score' => 10,
        'passed' => true,
        'score_released_at' => $scoreReleasedAt,
        'settings_snapshot_json' => [
            'show_result_policy' => $showResultPolicy,
            'available_until' => $availableUntil,
            'review_policy_json' => $reviewPolicy,
        ],
    ]);

    QuizAttemptAnswer::factory()->forAttempt($attempt)->create([
        'answer_json' => ['key' => 'a'],
        'is_correct' => true,
        'score' => 8,
        'max_score' => 10,
        'feedback_md' => 'Good work.',
        'prompt_snapshot_json' => [
            'question_type' => 'single_choice',
            'prompt_md' => 'こんにちは means?',
            'choices_json' => [
                ['key' => 'a', 'text' => 'Hello'],
                ['key' => 'b', 'text' => 'Goodbye'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'explanation_md' => 'Because it is the greeting.',
        ],
    ]);

    return [$learner, $attempt];
}
