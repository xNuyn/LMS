<?php

namespace Modules\LMS\Services\Student;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;

class StudentQuizResultService
{
    public function __construct(
        private StudentQuizAttemptService $attempts
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function result(User $learner, QuizAttempt $attempt): array
    {
        abort_unless($attempt->learner_id === $learner->id, 403);

        $settings = $this->arrayAttribute($attempt, 'settings_snapshot_json') ?? [];
        $scoreVisible = $this->scoreVisible($attempt, $settings);
        $reviewPolicy = $this->reviewPolicy($settings, $scoreVisible);
        $teacherFeedback = $reviewPolicy['showTeacherFeedback'] ? $this->releasedTeacherFeedback($attempt) : null;

        $attemptLimit = data_get($settings, 'attempt_limit');
        $canRetake = $attemptLimit === null || $attempt->attempt_no < (int) $attemptLimit;

        $backUrl = $this->attempts->getBackUrl($attempt);
        $retakeUrl = null;
        $sourceType = $this->enumValue($attempt->getAttribute('source_type'));

        if ($sourceType === QuizAttemptSourceType::Lesson->value) {
            if ($attempt->classroom_id && $attempt->quiz_id) {
                $retakeUrl = route('lms.student.quizzes.attempt', ['classroom' => $attempt->classroom_id, 'quiz' => $attempt->quiz_id]);
            }
        } elseif ($sourceType === QuizAttemptSourceType::Assignment->value) {
            if ($attempt->assignment_id) {
                $retakeUrl = route('lms.student.assignments.quiz.attempt', ['assignment' => $attempt->assignment_id]);
            }
        }

        return [
            'attemptId' => $attempt->id,
            'status' => $this->enumValue($attempt->status),
            'resultVisible' => $scoreVisible,
            'score' => $scoreVisible ? $attempt->score : null,
            'maxScore' => $scoreVisible ? $attempt->max_score : null,
            'passed' => $scoreVisible ? $attempt->passed : null,
            'teacherFeedback' => $teacherFeedback,
            'reviewPolicy' => $reviewPolicy,
            'canRetake' => $canRetake,
            'backUrl' => $backUrl,
            'retakeUrl' => $retakeUrl,
            'answers' => $attempt->answers()
                ->orderBy('display_order')
                ->get()
                ->map(fn (QuizAttemptAnswer $answer): array => $this->answerResult($answer, $scoreVisible, $reviewPolicy))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function scoreVisible(QuizAttempt $attempt, array $settings): bool
    {
        return match ((string) data_get($settings, 'show_result_policy', 'after_submit')) {
            'after_submit' => $this->hasSubmission($attempt),
            'after_close' => $this->hasSubmission($attempt) && $this->isAfterClose($settings),
            'manual_release' => $attempt->score_released_at !== null,
            'never' => false,
            default => false,
        };
    }

    private function hasSubmission(QuizAttempt $attempt): bool
    {
        return $attempt->submitted_at !== null
            || in_array($this->enumValue($attempt->getAttribute('status')), [
                QuizAttemptStatus::Submitted->value,
                QuizAttemptStatus::Graded->value,
                QuizAttemptStatus::Expired->value,
            ], true);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function isAfterClose(array $settings): bool
    {
        $availableUntil = data_get($settings, 'available_until');

        if (! is_string($availableUntil) || $availableUntil === '') {
            return false;
        }

        return Carbon::parse($availableUntil)->isPast();
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{showCorrectAnswers: bool, showExplanations: bool, showTeacherFeedback: bool}
     */
    private function reviewPolicy(array $settings, bool $scoreVisible): array
    {
        $policy = data_get($settings, 'review_policy_json', []);
        $policy = is_array($policy) ? $policy : [];

        return [
            'showCorrectAnswers' => $scoreVisible && (bool) ($policy['show_correct_answers'] ?? false),
            'showExplanations' => $scoreVisible && (bool) ($policy['show_explanations'] ?? false),
            'showTeacherFeedback' => $scoreVisible && (bool) ($policy['show_teacher_feedback'] ?? false),
        ];
    }

    /**
     * @param  array{showCorrectAnswers: bool, showExplanations: bool, showTeacherFeedback: bool}  $reviewPolicy
     * @return array<string, mixed>
     */
    private function answerResult(QuizAttemptAnswer $answer, bool $scoreVisible, array $reviewPolicy): array
    {
        $snapshot = $this->arrayAttribute($answer, 'prompt_snapshot_json') ?? [];

        return [
            'itemId' => $answer->item_id,
            'questionType' => $answer->question_type,
            'prompt' => is_string($snapshot['prompt_md'] ?? null) ? $snapshot['prompt_md'] : null,
            'choices' => $this->choices($snapshot),
            'answer' => $answer->answer_json,
            'isCorrect' => $scoreVisible ? $answer->is_correct : null,
            'score' => $scoreVisible ? $answer->score : null,
            'maxScore' => $scoreVisible ? $answer->max_score : null,
            'correctAnswer' => $reviewPolicy['showCorrectAnswers'] ? ($snapshot['correct_answer_json'] ?? null) : null,
            'explanation' => $reviewPolicy['showExplanations'] ? ($snapshot['explanation_md'] ?? null) : null,
            'teacherFeedback' => $reviewPolicy['showTeacherFeedback'] ? $answer->feedback_md : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<int, array{key: string, text: string}>
     */
    private function choices(array $snapshot): array
    {
        $choices = $snapshot['choices_json'] ?? null;

        if (! is_array($choices)) {
            return [];
        }

        $normalized = [];

        foreach ($choices as $choice) {
            if (! is_array($choice)) {
                continue;
            }

            $key = $choice['key'] ?? null;
            $text = $choice['text'] ?? null;

            if (is_string($key) && is_string($text)) {
                $normalized[] = [
                    'key' => $key,
                    'text' => $text,
                ];
            }
        }

        return $normalized;
    }

    private function releasedTeacherFeedback(QuizAttempt $attempt): ?string
    {
        if ($attempt->score_released_at === null) {
            return null;
        }

        $grade = AssignmentGrade::query()
            ->where('quiz_attempt_id', $attempt->id)
            ->where('learner_id', $attempt->learner_id)
            ->whereIn('status', [
                AssignmentGradeStatus::Returned,
                AssignmentGradeStatus::NeedsRevision,
            ])
            ->latest('returned_at')
            ->first();

        return $grade?->feedback_md;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function arrayAttribute(Model $model, string $key): ?array
    {
        $value = $model->getAttribute($key);

        return is_array($value) ? $value : null;
    }

    private function enumValue(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return (string) $value;
    }
}
