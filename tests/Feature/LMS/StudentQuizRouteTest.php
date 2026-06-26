<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\LessonQuizBinding;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;
use Modules\LMS\Models\QuizVersion;
use Modules\LMS\Models\Submission;

test('student quiz routes are registered', function () {
    expect(Route::has('lms.student.quizzes.attempt'))->toBeTrue()
        ->and(Route::has('lms.student.assignments.quiz.attempt'))->toBeTrue()
        ->and(Route::has('lms.student.quiz-attempts.answers.update'))->toBeTrue()
        ->and(Route::has('lms.student.quiz-attempts.submit'))->toBeTrue()
        ->and(Route::has('lms.student.quiz-attempts.result'))->toBeTrue();
});

test('student quiz draft save route is rate limited', function () {
    $route = Route::getRoutes()->getByName('lms.student.quiz-attempts.answers.update');

    expect($route?->gatherMiddleware())->toContain('throttle:120,1');
});

test('student quiz attempt route starts attempt and preserves draft answers', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, , $item] = createRouteQuizBinding(
        $classroom->company_id,
        $lesson->id,
        settingsOverrides: ['time_limit_minutes' => 20],
    );

    $this->actingAs($student)
        ->get(route('lms.student.quizzes.attempt', [$classroom, $quiz]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('translationNamespace', 'lms.student.quizzes.attempt')
            ->where('translations.lms.student.quizzes.attempt.layout.brand', 'Japanese Study')
            ->where('attempt.attemptNo', 1)
            ->where('settings.timeLimitMinutes', 20)
            ->where('settings.attemptLimit', 2)
            ->has('answers')
            ->has('quiz.items', 1)
            ->where('quiz.items.0.question_snapshot.prompt_md', 'こんにちは means?')
        );

    $attempt = QuizAttempt::query()->where('learner_id', $student->id)->where('quiz_id', $quiz->id)->firstOrFail();

    $this->actingAs($student)
        ->patch(route('lms.student.quiz-attempts.answers.update', $attempt), [
            'answers' => [$item->id => ['key' => 'a']],
            'save_sequence' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($student)
        ->get(route('lms.student.quizzes.attempt', [$classroom, $quiz]))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where("answers.{$item->id}.answer", ['key' => 'a'])
            ->where("answers.{$item->id}.saveSequence", 1)
        );
});

test('student quiz submit route redirects to result route', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, , $item] = createRouteQuizBinding($classroom->company_id, $lesson->id);

    $this->actingAs($student)->get(route('lms.student.quizzes.attempt', [$classroom, $quiz]));
    $attempt = QuizAttempt::query()->where('learner_id', $student->id)->where('quiz_id', $quiz->id)->firstOrFail();

    $this->actingAs($student)
        ->patch(route('lms.student.quiz-attempts.answers.update', $attempt), [
            'answers' => [$item->id => ['key' => 'a']],
            'save_sequence' => 1,
        ]);

    $this->actingAs($student)
        ->post(route('lms.student.quiz-attempts.submit', $attempt), ['time_spent_seconds' => 12])
        ->assertRedirect(route('lms.student.quiz-attempts.result', $attempt));

    $this->actingAs($student)
        ->get(route('lms.student.quiz-attempts.result', $attempt))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('translationNamespace', 'lms.student.quizzes.result')
            ->where('translations.lms.student.quizzes.result.layout.brand', 'Japanese Study')
            ->where('resultVisible', true)
        );
});

test('student quiz assignment route starts assignment quiz attempt', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, $version] = createRouteQuizBinding($classroom->company_id, $lesson->id);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Quiz assignment',
        'source_type' => AssignmentSourceType::Quiz,
        'source_id' => $quiz->id,
        'source_version_id' => $version->id,
        'source_snapshot_json' => $version->snapshot_json,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.quiz.attempt', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('translationNamespace', 'lms.student.quizzes.attempt')
            ->where('translations.lms.student.quizzes.attempt.layout.brand', 'Japanese Study')
            ->has('attempt')
            ->has('quiz')
            ->has('quiz.items', 1)
        );

    $attempt = QuizAttempt::query()
        ->where('learner_id', $student->id)
        ->where('assignment_id', $assignment->id)
        ->firstOrFail();

    expect($attempt->source_type)->toBe(QuizAttemptSourceType::Assignment)
        ->and($attempt->quiz_id)->toBe($quiz->id)
        ->and($attempt->quiz_version_id)->toBe($version->id)
        ->and($attempt->question_order_json)->not->toBeEmpty();
});

test('student quiz assignment submit creates assignment submission and grade', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, $version, $item] = createRouteQuizBinding($classroom->company_id, $lesson->id);
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Quiz assignment',
        'source_type' => AssignmentSourceType::Quiz,
        'source_id' => $quiz->id,
        'source_version_id' => $version->id,
        'source_snapshot_json' => $version->snapshot_json,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.quiz.attempt', $assignment));

    $attempt = QuizAttempt::query()
        ->where('learner_id', $student->id)
        ->where('assignment_id', $assignment->id)
        ->firstOrFail();

    $this->actingAs($student)
        ->patch(route('lms.student.quiz-attempts.answers.update', $attempt), [
            'answers' => [$item->id => ['key' => 'a']],
            'save_sequence' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($student)
        ->post(route('lms.student.quiz-attempts.submit', $attempt), ['time_spent_seconds' => 18])
        ->assertRedirect(route('lms.student.quiz-attempts.result', $attempt));

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();
    $grade = AssignmentGrade::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect($submission->status)->toBe(SubmissionStatus::Submitted)
        ->and($submission->quiz_attempt_id)->toBe($attempt->id)
        ->and($submission->attempt_no)->toBe(1)
        ->and($grade->status)->toBe(AssignmentGradeStatus::Graded)
        ->and($grade->quiz_attempt_id)->toBe($attempt->id)
        ->and((float) $grade->score)->toBe(1.0)
        ->and((float) $grade->max_score)->toBe(1.0)
        ->and($grade->passed)->toBeNull();

    $this->actingAs($student)
        ->get(route('lms.student.assignments.show', $assignment))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('submission.quizAttemptId', $attempt->id)
            ->where('history.0.quizAttemptId', $attempt->id)
        );
});

test('student quiz assignment manual answers create pending grade', function () {
    [$student, $classroom, , $lesson] = createStudentRuntimeFixture();
    [$quiz, $version, $item] = createRouteQuizBinding(
        $classroom->company_id,
        $lesson->id,
        questionType: 'essay',
        gradingMethod: 'manual',
        settingsOverrides: ['grading_mode' => 'mixed'],
    );
    $assignment = ClassroomAssignment::factory()->forClassroom($classroom)->create([
        'title' => 'Manual quiz assignment',
        'source_type' => AssignmentSourceType::Quiz,
        'source_id' => $quiz->id,
        'source_version_id' => $version->id,
        'source_snapshot_json' => $version->snapshot_json,
        'status' => AssignmentStatus::Published,
        'published_at' => now(),
    ]);

    $this->actingAs($student)
        ->get(route('lms.student.assignments.quiz.attempt', $assignment));

    $attempt = QuizAttempt::query()
        ->where('learner_id', $student->id)
        ->where('assignment_id', $assignment->id)
        ->firstOrFail();

    $this->actingAs($student)
        ->patch(route('lms.student.quiz-attempts.answers.update', $attempt), [
            'answers' => [$item->id => ['text' => 'Manual answer for review.']],
            'save_sequence' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($student)
        ->post(route('lms.student.quiz-attempts.submit', $attempt), ['time_spent_seconds' => 22])
        ->assertRedirect(route('lms.student.quiz-attempts.result', $attempt));

    $answer = $attempt->answers()->firstOrFail();
    $grade = AssignmentGrade::query()
        ->where('assignment_id', $assignment->id)
        ->where('learner_id', $student->id)
        ->firstOrFail();

    expect($attempt->fresh()->score)->toBeNull()
        ->and((float) $attempt->fresh()->max_score)->toBe(1.0)
        ->and($answer->score)->toBeNull()
        ->and($answer->is_correct)->toBeNull()
        ->and($grade->status)->toBe(AssignmentGradeStatus::Pending)
        ->and($grade->quiz_attempt_id)->toBe($attempt->id)
        ->and($grade->score)->toBeNull()
        ->and((float) $grade->max_score)->toBe(1.0)
        ->and($grade->graded_at)->toBeNull();
});

/**
 * @param  array<string, mixed>  $settingsOverrides
 * @return array{0: Quiz, 1: QuizVersion, 2: QuizQuestionItem}
 */
function createRouteQuizBinding(
    string $companyId,
    string $lessonId,
    string $questionType = 'single_choice',
    string $gradingMethod = 'auto',
    array $settingsOverrides = [],
): array {
    $choices = [
        ['key' => 'a', 'text' => 'Option A'],
        ['key' => 'b', 'text' => 'Option B'],
    ];
    $hasChoices = in_array($questionType, ['single_choice', 'multiple_choice', 'matching', 'ordering', 'listening'], true);
    $quiz = Quiz::factory()->create([
        'company_id' => $companyId,
        'title' => 'Route runtime quiz',
    ]);
    $section = QuizSection::factory()->forQuiz($quiz)->create();
    $question = QuestionBankQuestion::factory()->create([
        'company_id' => $companyId,
        'question_type' => $questionType,
        'choices_json' => $hasChoices ? $choices : null,
    ]);
    $questionVersion = QuestionVersion::factory()->forQuestion($question)->create([
        'snapshot_json' => [
            'id' => $question->id,
            'question_type' => $questionType,
            'prompt_md' => 'こんにちは means?',
            'choices_json' => $hasChoices ? $choices : null,
            'correct_answer_json' => $hasChoices ? ['key' => 'a'] : null,
            'points' => 1,
            'grading_method' => $gradingMethod,
        ],
    ]);
    $item = QuizQuestionItem::factory()->forQuiz($quiz, $section)->create([
        'question_id' => $question->id,
        'question_version_id' => $questionVersion->id,
        'display_order' => 1,
    ]);
    $version = QuizVersion::factory()->forQuiz($quiz)->create([
        'snapshot_json' => [
            'quiz' => ['id' => $quiz->id, 'title' => 'Route runtime quiz'],
            'settings' => array_merge([
                'attempt_limit' => 2,
                'show_result_policy' => 'after_submit',
                'review_policy_json' => [],
            ], $settingsOverrides),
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
