<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Models\User;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Policies\QuizAttemptAnswerPolicy;
use Modules\LMS\Policies\QuizAttemptPolicy;

test('quiz attempt migration creates learner attempt table', function () {
    expect(Schema::hasTable('lms_quiz_attempts'))->toBeTrue()
        ->and(Schema::hasColumns('lms_quiz_attempts', [
            'id',
            'company_id',
            'classroom_id',
            'classroom_course_id',
            'course_id',
            'lesson_id',
            'assignment_id',
            'quiz_id',
            'quiz_version_id',
            'learner_id',
            'attempt_no',
            'source_type',
            'status',
            'started_at',
            'last_saved_at',
            'submitted_at',
            'graded_at',
            'score_released_at',
            'expires_at',
            'time_spent_seconds',
            'score',
            'max_score',
            'passed',
            'quiz_snapshot_json',
            'settings_snapshot_json',
            'question_order_json',
            'metadata_json',
            'created_at',
            'updated_at',
        ]))->toBeTrue();
});

test('quiz attempt migration creates attempt lookup indexes', function () {
    $indexes = collect(Schema::getIndexes('lms_quiz_attempts'))
        ->pluck('name')
        ->all();

    expect($indexes)->toContain('lms_quiz_attempts_learner_id_status_started_at_index')
        ->and($indexes)->toContain('lms_quiz_attempts_classroom_id_quiz_id_status_index')
        ->and($indexes)->toContain('lms_quiz_attempts_assignment_id_learner_id_status_index')
        ->and($indexes)->toContain('lms_quiz_attempts_lesson_id_learner_id_status_index')
        ->and($indexes)->toContain('lms_quiz_attempts_classroom_attempt_unique')
        ->and($indexes)->toContain('lms_quiz_attempts_direct_attempt_unique');
});

test('quiz attempt answer migration creates learner answer table', function () {
    expect(Schema::hasTable('lms_quiz_attempt_answers'))->toBeTrue()
        ->and(Schema::hasColumns('lms_quiz_attempt_answers', [
            'id',
            'company_id',
            'attempt_id',
            'quiz_id',
            'quiz_version_id',
            'question_id',
            'question_version_id',
            'section_id',
            'item_id',
            'display_order',
            'question_type',
            'prompt_snapshot_json',
            'answer_json',
            'is_answered',
            'is_correct',
            'score',
            'max_score',
            'feedback_md',
            'answered_at',
            'save_sequence',
            'graded_by',
            'graded_at',
            'created_at',
            'updated_at',
        ]))->toBeTrue();
});

test('quiz attempt answer migration creates answer lookup indexes', function () {
    $indexes = collect(Schema::getIndexes('lms_quiz_attempt_answers'))
        ->pluck('name')
        ->all();

    expect($indexes)->toContain('lms_quiz_attempt_answers_attempt_id_item_id_unique')
        ->and($indexes)->toContain('lms_quiz_attempt_answers_attempt_id_display_order_index');
});

test('quiz attempt factories create coherent attempt and answer rows', function () {
    $attempt = QuizAttempt::factory()->create();
    $answer = QuizAttemptAnswer::factory()
        ->forAttempt($attempt)
        ->correct()
        ->create();

    expect($attempt->exists)->toBeTrue()
        ->and($attempt->quiz_id)->toBe($answer->quiz_id)
        ->and($attempt->quiz_version_id)->toBe($answer->quiz_version_id)
        ->and($answer->attempt_id)->toBe($attempt->id)
        ->and($answer->is_answered)->toBeTrue()
        ->and((float) $answer->score)->toBe((float) $answer->max_score);
});

test('quiz attempt factory states create expected lifecycle values', function () {
    expect(QuizAttempt::factory()->inProgress()->create()->status)->toBe(QuizAttemptStatus::InProgress)
        ->and(QuizAttempt::factory()->submitted()->create()->status)->toBe(QuizAttemptStatus::Submitted)
        ->and(QuizAttempt::factory()->graded()->create()->status)->toBe(QuizAttemptStatus::Graded)
        ->and(QuizAttempt::factory()->expired()->create()->status)->toBe(QuizAttemptStatus::Expired)
        ->and(QuizAttempt::factory()->passed()->create()->passed)->toBeTrue()
        ->and(QuizAttempt::factory()->failed()->create()->passed)->toBeFalse();
});

test('quiz attempt enums expose supported values', function () {
    expect(QuizAttemptStatus::values())->toBe([
        'in_progress',
        'submitted',
        'graded',
        'expired',
        'cancelled',
    ])->and(QuizAttemptSourceType::values())->toBe([
        'lesson',
        'assignment',
        'manual_preview',
    ]);
});

test('quiz attempt relationships resolve related models', function () {
    $attempt = QuizAttempt::factory()->create();
    $answer = QuizAttemptAnswer::factory()
        ->forAttempt($attempt)
        ->create();

    $attempt->refresh()->load([
        'classroom',
        'classroomCourse',
        'course',
        'lesson',
        'quiz',
        'quizVersion',
        'learner',
        'answers',
    ]);
    $answer->refresh()->load([
        'attempt',
        'quiz',
        'quizVersion',
        'question',
        'questionVersion',
        'section',
        'item',
    ]);

    expect($attempt->classroom?->id)->toBe($attempt->classroom_id)
        ->and($attempt->classroomCourse?->id)->toBe($attempt->classroom_course_id)
        ->and($attempt->course?->id)->toBe($attempt->course_id)
        ->and($attempt->lesson?->id)->toBe($attempt->lesson_id)
        ->and($attempt->quiz?->id)->toBe($attempt->quiz_id)
        ->and($attempt->quizVersion?->id)->toBe($attempt->quiz_version_id)
        ->and($attempt->learner?->id)->toBe($attempt->learner_id)
        ->and($attempt->answers)->toHaveCount(1)
        ->and($answer->attempt?->id)->toBe($attempt->id)
        ->and($answer->quiz?->id)->toBe($answer->quiz_id)
        ->and($answer->quizVersion?->id)->toBe($answer->quiz_version_id)
        ->and($answer->question?->id)->toBe($answer->question_id)
        ->and($answer->questionVersion?->id)->toBe($answer->question_version_id)
        ->and($answer->section?->id)->toBe($answer->section_id)
        ->and($answer->item?->id)->toBe($answer->item_id);
});

test('quiz attempt policies are registered and enforce learner ownership', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $otherLearner = User::factory()->create(['company_id' => null]);
    $attempt = QuizAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => null,
        'course_id' => $lesson->course_id,
        'lesson_id' => $lesson->id,
        'learner_id' => $student->id,
    ]);
    $answer = QuizAttemptAnswer::factory()->forAttempt($attempt)->create();

    expect(Gate::getPolicyFor(QuizAttempt::class))->toBeInstanceOf(QuizAttemptPolicy::class)
        ->and(Gate::getPolicyFor(QuizAttemptAnswer::class))->toBeInstanceOf(QuizAttemptAnswerPolicy::class)
        ->and($student->can('view', $attempt))->toBeTrue()
        ->and($student->can('submit', $attempt))->toBeTrue()
        ->and($student->can('update', $answer))->toBeTrue()
        ->and($otherLearner->can('view', $attempt))->toBeFalse()
        ->and($otherLearner->can('submit', $attempt))->toBeFalse()
        ->and($otherLearner->can('update', $answer))->toBeFalse();
});
