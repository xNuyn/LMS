<?php

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomMemberStatus;
use Modules\LMS\Enums\ClassroomPosition;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Enums\ProgressStatus;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\ClassroomMember;
use Modules\LMS\Models\EngagementEvent;
use Modules\LMS\Models\LessonAttempt;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\Progress;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Services\Student\StudentQuizAttemptService;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('student can start lesson quiz attempt', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    $lesson->update(['lesson_type' => LessonType::Quiz]);
    [$quiz, $version] = createLessonQuizBinding($classroom->company_id, $lesson->id);

    $attempt = app(StudentQuizAttemptService::class)
        ->startOrResumeForLesson($student, $classroom, $lesson);

    expect($attempt->exists)->toBeTrue()
        ->and($attempt->classroom_id)->toBe($classroom->id)
        ->and($attempt->lesson_id)->toBe($lesson->id)
        ->and($attempt->quiz_id)->toBe($quiz->id)
        ->and($attempt->quiz_version_id)->toBe($version->id)
        ->and($attempt->learner_id)->toBe($student->id)
        ->and($attempt->attempt_no)->toBe(1)
        ->and($attempt->source_type)->toBe(QuizAttemptSourceType::Lesson)
        ->and($attempt->status)->toBe(QuizAttemptStatus::InProgress)
        ->and($attempt->quiz_snapshot_json['quiz']['title'])->toBe('Runtime quiz')
        ->and($attempt->settings_snapshot_json['attempt_limit'])->toBe(2)
        ->and($attempt->question_order_json)->toBe(['item-1', 'item-2']);
});

test('student resumes existing in-progress lesson quiz attempt', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz] = createLessonQuizBinding($classroom->company_id, $lesson->id);

    $service = app(StudentQuizAttemptService::class);
    $firstAttempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $secondAttempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    expect($secondAttempt->id)->toBe($firstAttempt->id)
        ->and(QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('learner_id', $student->id)
            ->count())->toBe(1);
});

test('stale in-progress lesson quiz attempt refreshes snapshot on resume', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, $version] = createLessonQuizBinding($classroom->company_id, $lesson->id);

    $attempt = QuizAttempt::factory()->create([
        'company_id' => $classroom->company_id,
        'classroom_id' => $classroom->id,
        'classroom_course_id' => null,
        'course_id' => $lesson->course_id,
        'lesson_id' => $lesson->id,
        'assignment_id' => null,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => null,
        'learner_id' => $student->id,
        'attempt_no' => 1,
        'source_type' => QuizAttemptSourceType::Lesson,
        'status' => QuizAttemptStatus::InProgress,
        'quiz_snapshot_json' => ['title' => 'Legacy quiz snapshot'],
        'settings_snapshot_json' => [],
        'question_order_json' => [],
    ]);

    $resumed = app(StudentQuizAttemptService::class)
        ->startOrResumeForLesson($student, $classroom, $lesson);

    expect($resumed->id)->toBe($attempt->id)
        ->and($resumed->quiz_version_id)->toBe($version->id)
        ->and($resumed->quiz_snapshot_json['quiz']['title'])->toBe('Runtime quiz')
        ->and($resumed->settings_snapshot_json['attempt_limit'])->toBe(2)
        ->and($resumed->question_order_json)->toBe(['item-1', 'item-2']);
});

test('student quiz attempt orders questions by section and item display order', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, $version] = createLessonQuizBinding($classroom->company_id, $lesson->id);
    $snapshot = [
        'quiz' => ['title' => 'Runtime quiz'],
        'settings' => ['attempt_limit' => 2],
        'sections' => [
            ['id' => 'section-2', 'display_order' => 2],
            ['id' => 'section-1', 'display_order' => 1],
        ],
        'items' => [
            ['id' => 'section-2-item-1', 'section_id' => 'section-2', 'display_order' => 1],
            ['id' => 'section-1-item-2', 'section_id' => 'section-1', 'display_order' => 2],
            ['id' => 'section-1-item-1', 'section_id' => 'section-1', 'display_order' => 1],
        ],
    ];
    $version->update(['snapshot_json' => $snapshot]);
    LessonQuizBinding::query()
        ->where('quiz_version_id', $version->id)
        ->update(['quiz_snapshot_json' => $snapshot]);

    $attempt = app(StudentQuizAttemptService::class)
        ->startOrResumeForLesson($student, $classroom, $lesson);

    expect($attempt->question_order_json)->toBe([
        'section-1-item-1',
        'section-1-item-2',
        'section-2-item-1',
    ]);
});

test('student quiz attempt randomizes section groups without reordering questions inside each section', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, $version] = createLessonQuizBinding($classroom->company_id, $lesson->id);
    $snapshot = [
        'quiz' => ['title' => 'Runtime quiz'],
        'settings' => [
            'attempt_limit' => 2,
            'randomize_sections' => true,
            'shuffle_questions' => false,
        ],
        'sections' => [
            ['id' => 'section-1', 'display_order' => 1],
            ['id' => 'section-2', 'display_order' => 2],
        ],
        'items' => [
            ['id' => 'section-1-item-1', 'section_id' => 'section-1', 'display_order' => 1],
            ['id' => 'section-1-item-2', 'section_id' => 'section-1', 'display_order' => 2],
            ['id' => 'section-2-item-1', 'section_id' => 'section-2', 'display_order' => 1],
            ['id' => 'section-2-item-2', 'section_id' => 'section-2', 'display_order' => 2],
        ],
    ];
    $version->update(['snapshot_json' => $snapshot]);
    LessonQuizBinding::query()
        ->where('quiz_version_id', $version->id)
        ->update(['quiz_snapshot_json' => $snapshot]);

    $attempt = app(StudentQuizAttemptService::class)
        ->startOrResumeForLesson($student, $classroom, $lesson);

    $order = $attempt->question_order_json;

    expect($order)->toHaveCount(4)
        ->and($order)->toContain('section-1-item-1')
        ->and($order)->toContain('section-1-item-2')
        ->and($order)->toContain('section-2-item-1')
        ->and($order)->toContain('section-2-item-2');

    $sectionOneFirstPosition = array_search('section-1-item-1', $order, true);
    $sectionOneSecondPosition = array_search('section-1-item-2', $order, true);
    $sectionTwoFirstPosition = array_search('section-2-item-1', $order, true);
    $sectionTwoSecondPosition = array_search('section-2-item-2', $order, true);

    expect($sectionOneSecondPosition)->toBe($sectionOneFirstPosition + 1)
        ->and($sectionTwoSecondPosition)->toBe($sectionTwoFirstPosition + 1);
});

test('in-progress attempt is resumed even when attempt limit is reached', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz] = createLessonQuizBinding($classroom->company_id, $lesson->id, attemptLimit: 1);

    $service = app(StudentQuizAttemptService::class);
    $firstAttempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $secondAttempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    expect($secondAttempt->id)->toBe($firstAttempt->id)
        ->and(QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('learner_id', $student->id)
            ->count())->toBe(1);
});

test('quiz availability window is enforced before starting attempt', function (array $settings) {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createLessonQuizBinding($classroom->company_id, $lesson->id, settingsOverrides: $settings);

    app(StudentQuizAttemptService::class)->startOrResumeForLesson($student, $classroom, $lesson);
})->with([
    'before available from' => [['available_from' => now()->addHour()->toISOString()]],
    'after available until' => [['available_until' => now()->subMinute()->toISOString()]],
])->throws(ValidationException::class);

test('time limit sets attempt expiration timestamp', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createLessonQuizBinding($classroom->company_id, $lesson->id, settingsOverrides: ['time_limit_minutes' => 15]);

    $attempt = app(StudentQuizAttemptService::class)->startOrResumeForLesson($student, $classroom, $lesson);

    expect($attempt->expires_at)->not->toBeNull()
        ->and($attempt->expires_at?->between(now()->addMinutes(14), now()->addMinutes(16)))->toBeTrue();
});

test('student can save draft answers for own in-progress attempt', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $saved = $service->saveDraftAnswers($student, $attempt, [
        $item->id => ['key' => 'a'],
    ], 3);

    $answer = QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->firstOrFail();

    expect($saved->last_saved_at)->not->toBeNull()
        ->and($answer->item_id)->toBe($item->id)
        ->and($answer->answer_json)->toBe(['key' => 'a'])
        ->and($answer->is_answered)->toBeTrue()
        ->and($answer->question_type)->toBe('single_choice')
        ->and($answer->save_sequence)->toBe(3);
});

test('student draft answer json save returns no content', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $attempt = app(StudentQuizAttemptService::class)->startOrResumeForLesson($student, $classroom, $lesson);

    $this->actingAs($student)
        ->patchJson(route('lms.student.quiz-attempts.answers.update', $attempt), [
            'answers' => [
                $item->id => ['key' => 'a'],
            ],
            'save_sequence' => 1,
        ])
        ->assertNoContent();

    $answer = QuizAttemptAnswer::query()
        ->where('attempt_id', $attempt->id)
        ->where('item_id', $item->id)
        ->firstOrFail();

    expect($answer->answer_json)->toBe(['key' => 'a'])
        ->and($answer->save_sequence)->toBe(1);
});

test('stale draft answer saves are rejected', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $service->saveDraftAnswers($student, $attempt, [
        $item->id => ['key' => 'b'],
    ], 5);

    $service->saveDraftAnswers($student, $attempt, [
        $item->id => ['key' => 'a'],
    ], 4);
})->throws(ValidationException::class, 'Draft answers are stale.');

test('student can save supported draft answer payloads', function (string $questionType, array $answer) {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id, $questionType);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $service->saveDraftAnswers($student, $attempt, [
        $item->id => $answer,
    ], 6);

    $savedAnswer = QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->firstOrFail();

    expect($savedAnswer->question_type)->toBe($questionType)
        ->and($savedAnswer->answer_json)->toBe($answer)
        ->and($savedAnswer->is_answered)->toBeTrue();
})->with([
    'single choice' => ['single_choice', ['key' => 'a']],
    'multiple choice' => ['multiple_choice', ['keys' => ['a', 'c']]],
    'true false' => ['true_false', ['value' => true]],
    'short answer' => ['short_answer', ['text' => 'a']],
    'essay' => ['essay', ['text' => 'A short written answer.']],
    'fill blank' => ['fill_blank', ['values' => ['ございます']]],
    'matching' => ['matching', ['pairs' => [['left' => 'ohayou', 'right' => 'morning']]]],
    'ordering' => ['ordering', ['order' => ['a', 'b', 'c']]],
    'numeric' => ['numeric', ['value' => 5]],
    'listening' => ['listening', ['key' => 'a']],
]);

test('draft answer save rejects unknown attempt items', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $service->saveDraftAnswers($student, $attempt, [
        (string) Str::uuid() => ['key' => 'a'],
    ], 7);
})->throws(ValidationException::class, 'Answer payload contains a question that is not part of this attempt.');

test('draft answer save rejects payloads that do not match the question type', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id, 'numeric');
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $service->saveDraftAnswers($student, $attempt, [
        $item->id => ['value' => 'abc'],
    ], 8);
})->throws(ValidationException::class, 'Numeric answers require a numeric value.');

test('student can submit quiz attempt idempotently', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(5)]);
    $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 9);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), 42);
    $retried = $service->submitAttempt($student, $submitted, 99);
    $answer = QuizAttemptAnswer::query()->where('attempt_id', $attempt->id)->firstOrFail();

    expect($submitted->status)->toBe(QuizAttemptStatus::Submitted)
        ->and($retried->status)->toBe(QuizAttemptStatus::Submitted)
        ->and($retried->submitted_at?->equalTo($submitted->submitted_at))->toBeTrue()
        ->and($retried->time_spent_seconds)->toBeGreaterThanOrEqual(299)
        ->and($retried->time_spent_seconds)->toBeLessThanOrEqual(305)
        ->and((float) $retried->score)->toBe(1.0)
        ->and((float) $retried->max_score)->toBe(1.0)
        ->and($answer->is_correct)->toBeTrue()
        ->and((float) $answer->score)->toBe(1.0)
        ->and(EngagementEvent::query()
            ->where('user_id', $student->id)
            ->where('event_type', 'quiz_submitted')
            ->where('source_type', 'quiz_attempt')
            ->where('source_id', $attempt->id)
            ->count())->toBe(1);
});

test('retrying submitted attempt repairs missing scoring and lesson progress', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(5)]);
    $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 10);

    $submittedAt = now()->subMinute()->startOfSecond();
    $attempt->update([
        'status' => QuizAttemptStatus::Submitted,
        'submitted_at' => $submittedAt,
        'time_spent_seconds' => 300,
        'score' => null,
        'max_score' => null,
        'passed' => null,
    ]);

    $retried = $service->submitAttempt($student, $attempt->refresh());

    $lessonAttempt = LessonAttempt::query()
        ->where('user_id', $student->id)
        ->where('lesson_id', $lesson->id)
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();

    expect($retried->status)->toBe(QuizAttemptStatus::Submitted)
        ->and($retried->submitted_at?->equalTo($submittedAt))->toBeTrue()
        ->and((float) $retried->score)->toBe(1.0)
        ->and((float) $retried->max_score)->toBe(1.0)
        ->and($lessonAttempt->status)->toBe(LessonAttemptStatus::Completed)
        ->and($lessonAttempt->time_spent_seconds)->toBe(300);
});

test('lesson quiz submit completes the lesson and refreshes learner progress', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(5)]);
    $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 10);

    $service->submitAttempt($student, $attempt->refresh(), 77);

    $lessonAttempt = LessonAttempt::query()
        ->where('user_id', $student->id)
        ->where('lesson_id', $lesson->id)
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();
    $progress = Progress::query()
        ->where('user_id', $student->id)
        ->where('course_id', $lesson->course_id)
        ->where('classroom_id', $classroom->id)
        ->firstOrFail();

    expect($lessonAttempt->status)->toBe(LessonAttemptStatus::Completed)
        ->and($lessonAttempt->time_spent_seconds)->toBeGreaterThanOrEqual(299)
        ->and($lessonAttempt->time_spent_seconds)->toBeLessThanOrEqual(305)
        ->and($lessonAttempt->completed_at)->not->toBeNull()
        ->and($progress->completed_lessons)->toBe(1)
        ->and($progress->total_lessons)->toBe(1)
        ->and((float) $progress->progress_percent)->toBe(100.0)
        ->and($progress->status)->toBe(ProgressStatus::Completed);
});

test('submit uses server-calculated duration regardless of large client value', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(10)]);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), 99999);

    expect($submitted->time_spent_seconds)->toBeLessThanOrEqual(601)
        ->and($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(599);
});

test('submit uses server-calculated duration regardless of small client value', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(10)]);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), 1);

    expect($submitted->time_spent_seconds)->toBeLessThanOrEqual(601)
        ->and($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(599);
});

test('submit clamps time_spent_seconds to expires_at when expired', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update([
        'started_at' => now()->subMinutes(30),
        'expires_at' => now()->subMinutes(15),
    ]);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), 99999);

    expect($submitted->time_spent_seconds)->toBeLessThanOrEqual(901)
        ->and($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(899);
});

test('submit uses server duration when client sends null', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(3)]);

    $submitted = $service->submitAttempt($student, $attempt->refresh());

    expect($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(179)
        ->and($submitted->time_spent_seconds)->toBeLessThanOrEqual(181);
});

test('submit uses server duration when client sends zero', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(2)]);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), 0);

    expect($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(119)
        ->and($submitted->time_spent_seconds)->toBeLessThanOrEqual(121);
});

test('submit uses server duration when client sends negative value', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update(['started_at' => now()->subMinutes(5)]);

    $submitted = $service->submitAttempt($student, $attempt->refresh(), -100);

    expect($submitted->time_spent_seconds)->toBeGreaterThanOrEqual(299)
        ->and($submitted->time_spent_seconds)->toBeLessThanOrEqual(301);
});

test('submitting after expiration marks attempt expired', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update([
        'started_at' => now()->subMinutes(20),
        'expires_at' => now()->subMinute(),
    ]);

    $submitted = $service->submitAttempt($student, $attempt->refresh());

    expect($submitted->status)->toBe(QuizAttemptStatus::Expired)
        ->and($submitted->submitted_at)->not->toBeNull();

    expect(LessonAttempt::query()
        ->where('user_id', $student->id)
        ->where('lesson_id', $lesson->id)
        ->where('classroom_id', $classroom->id)
        ->where('status', LessonAttemptStatus::Completed)
        ->exists())->toBeFalse();
});

test('attempt limit prevents creating another attempt after final submit', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id, attemptLimit: 1);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $service->submitAttempt($student, $attempt);

    $service->startOrResumeForLesson($student, $classroom, $lesson);
})->throws(ValidationException::class, 'Quiz attempt limit reached.');

test('non student classroom member cannot start lesson quiz attempt', function () {
    [, $classroom, , $lesson] = createStudentRuntimeFixture();
    createLessonQuizBinding($classroom->company_id, $lesson->id);
    $observer = User::factory()->create(['company_id' => $classroom->company_id]);

    ClassroomMember::factory()->forClassroom($classroom)->create([
        'company_id' => $classroom->company_id,
        'user_id' => $observer->id,
        'position_code' => ClassroomPosition::Observer,
        'status' => ClassroomMemberStatus::Active,
    ]);

    app(StudentQuizAttemptService::class)
        ->startOrResumeForLesson($observer, $classroom, $lesson);
})->throws(HttpException::class);

/**
 * @return array{0: Quiz, 1: QuizVersion}
 */
function createLessonQuizBinding(string $companyId, string $lessonId, int $attemptLimit = 2, array $settingsOverrides = []): array
{
    $quiz = Quiz::factory()->create([
        'company_id' => $companyId,
        'title' => 'Runtime quiz',
    ]);
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'quiz' => ['id' => $quiz->id, 'title' => 'Runtime quiz'],
            'settings' => array_merge(['attempt_limit' => $attemptLimit], $settingsOverrides),
            'items' => [
                ['id' => 'item-2', 'display_order' => 2],
                ['id' => 'item-1', 'display_order' => 1],
            ],
        ],
    ]);
    LessonQuizBinding::factory()->create([
        'company_id' => $companyId,
        'lesson_id' => $lessonId,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $version->id,
        'quiz_snapshot_json' => $version->snapshot_json,
    ]);

    return [$quiz, $version];
}

/**
 * @return array{0: Quiz, 1: QuizVersion, 2: QuizQuestionItem}
 */
function createAnswerableLessonQuizBinding(string $companyId, string $lessonId, string $questionType = 'single_choice', int $attemptLimit = 2, array $settingsOverrides = []): array
{
    $choices = [
        ['key' => 'a', 'text' => 'Option A'],
        ['key' => 'b', 'text' => 'Option B'],
        ['key' => 'c', 'text' => 'Option C'],
    ];
    $quiz = Quiz::factory()->create([
        'company_id' => $companyId,
        'title' => 'Answerable runtime quiz',
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $companyId,
        'question_type' => $questionType,
        'choices_json' => in_array($questionType, ['single_choice', 'multiple_choice', 'matching', 'ordering', 'listening'], true) ? $choices : null,
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => [
            'id' => $question->id,
            'question_type' => $questionType,
            'prompt_md' => 'こんにちは means?',
            'choices_json' => in_array($questionType, ['single_choice', 'multiple_choice', 'matching', 'ordering', 'listening'], true) ? $choices : null,
            'correct_answer_json' => ['key' => 'a'],
            'points' => 1,
            'grading_method' => 'auto',
        ],
    ]);
    $item = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
    ]);
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'quiz' => ['id' => $quiz->id, 'title' => 'Answerable runtime quiz'],
            'settings' => array_merge(['attempt_limit' => $attemptLimit], $settingsOverrides),
            'items' => [[
                'id' => $item->id,
                'section_id' => $section->id,
                'question_id' => $question->id,
                'question_version_id' => $questionVersion->id,
                'question_snapshot' => $questionVersion->snapshot_json,
                'display_order' => 1,
                'points' => 1,
            ]],
        ],
    ]);
    LessonQuizBinding::factory()->create([
        'company_id' => $companyId,
        'lesson_id' => $lessonId,
        'quiz_id' => $quiz->id,
        'quiz_version_id' => $version->id,
        'quiz_snapshot_json' => $version->snapshot_json,
    ]);

    return [$quiz, $version, $item];
}

test('submit returns 0 time spent if expires_at is before started_at', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);
    $attempt->update([
        'started_at' => now()->subMinutes(10),
        'expires_at' => now()->subMinutes(15),
    ]);

    $submitted = $service->submitAttempt($student, $attempt->refresh());

    expect($submitted->time_spent_seconds)->toBe(0);
});

test('saveDraftAnswers succeeds before expires_at', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $attempt->update([
        'expires_at' => now()->addMinutes(5),
    ]);

    $saved = $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 1);

    expect(QuizAttemptAnswer::where('attempt_id', $attempt->id)->count())->toBe(1);
});

test('saveDraftAnswers succeeds within grace period', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $attempt->update([
        'expires_at' => now()->subSeconds(5), // 5 seconds past expiration, within 15s grace period
    ]);

    $saved = $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 1);

    expect(QuizAttemptAnswer::where('attempt_id', $attempt->id)->count())->toBe(1);
});

test('saveDraftAnswers fails after expiration + grace period and does not update db', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    $attempt->update([
        'expires_at' => now()->subSeconds(20), // 20 seconds past expiration, outside grace period
    ]);

    expect(fn () => $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 1))->toThrow(ValidationException::class, 'This quiz attempt has expired and answers can no longer be saved.');

    expect(QuizAttemptAnswer::where('attempt_id', $attempt->id)->count())->toBe(0);
});

test('createMissingAnswers handles unanswered items without artificially increasing score', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);

    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    // Do not save any answers. Just submit.
    // This will trigger createMissingAnswers for $item
    $submitted = $service->submitAttempt($student, $attempt->refresh());

    expect(QuizAttemptAnswer::where('attempt_id', $attempt->id)->count())->toBe(1)
        ->and((float) $submitted->score)->toBe(0.0)
        ->and((float) $submitted->max_score)->toBe(1.0);
});

test('saveDraftAnswers fails after expiration + grace period and does not overwrite existing answer', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [, , $item] = createAnswerableLessonQuizBinding($classroom->company_id, $lesson->id);
    $service = app(StudentQuizAttemptService::class);
    $attempt = $service->startOrResumeForLesson($student, $classroom, $lesson);

    // Save an initial valid answer
    $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'a'],
    ], 1);

    // Fast forward past expiration + grace period
    $attempt->update([
        'expires_at' => now()->subSeconds(20),
    ]);

    // Try to overwrite it
    expect(fn () => $service->saveDraftAnswers($student, $attempt->refresh(), [
        $item->id => ['key' => 'b'],
    ], 2))->toThrow(ValidationException::class, 'This quiz attempt has expired and answers can no longer be saved.');

    // Assert the answer was NOT overwritten
    $answer = QuizAttemptAnswer::where('attempt_id', $attempt->id)->where('item_id', $item->id)->first();
    expect($answer->answer_json['key'])->toBe('a');
    expect($answer->save_sequence)->toBe(1);
});
