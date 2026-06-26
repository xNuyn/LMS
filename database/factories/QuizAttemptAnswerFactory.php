<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizAttemptAnswer;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;

/**
 * @extends Factory<QuizAttemptAnswer>
 */
class QuizAttemptAnswerFactory extends Factory
{
    protected $model = QuizAttemptAnswer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'attempt_id' => fn (array $attributes) => QuizAttempt::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'quiz_id' => fn (array $attributes) => QuizAttempt::query()
                ->whereKey($attributes['attempt_id'])
                ->value('quiz_id'),
            'quiz_version_id' => fn (array $attributes) => QuizAttempt::query()
                ->whereKey($attributes['attempt_id'])
                ->value('quiz_version_id'),
            'question_id' => fn (array $attributes) => QuestionBankQuestion::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'question_version_id' => fn (array $attributes) => QuestionVersion::factory()->state([
                'company_id' => $attributes['company_id'],
                'question_id' => $attributes['question_id'],
            ]),
            'section_id' => fn (array $attributes) => QuizSection::factory()->state([
                'company_id' => $attributes['company_id'],
                'quiz_id' => $attributes['quiz_id'],
            ]),
            'item_id' => fn (array $attributes) => QuizQuestionItem::factory()->state([
                'company_id' => $attributes['company_id'],
                'quiz_id' => $attributes['quiz_id'],
                'section_id' => $attributes['section_id'],
                'question_id' => $attributes['question_id'],
                'question_version_id' => $attributes['question_version_id'],
            ]),
            'display_order' => fake()->numberBetween(1, 20),
            'question_type' => 'single_choice',
            'prompt_snapshot_json' => [
                'prompt_md' => 'こんにちは means?',
                'choices_json' => [
                    ['key' => 'a', 'text' => 'Hello'],
                    ['key' => 'b', 'text' => 'Goodbye'],
                ],
            ],
            'answer_json' => null,
            'is_answered' => false,
            'is_correct' => null,
            'score' => null,
            'max_score' => 1,
            'feedback_md' => null,
            'answered_at' => null,
            'save_sequence' => 0,
            'graded_by' => null,
            'graded_at' => null,
        ];
    }

    public function forAttempt(QuizAttempt $attempt): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $attempt->company_id,
            'attempt_id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'quiz_version_id' => $attempt->quiz_version_id,
        ]);
    }

    public function answered(): static
    {
        return $this->state(fn (array $attributes) => [
            'answer_json' => ['key' => 'a'],
            'is_answered' => true,
            'answered_at' => now(),
            'save_sequence' => 1,
        ]);
    }

    public function correct(): static
    {
        return $this->answered()->state(fn (array $attributes) => [
            'is_correct' => true,
            'score' => $attributes['max_score'] ?? 1,
        ]);
    }

    public function incorrect(): static
    {
        return $this->answered()->state(fn (array $attributes) => [
            'is_correct' => false,
            'score' => 0,
        ]);
    }

    public function manuallyGraded(User $grader): static
    {
        return $this->answered()->state(fn (array $attributes) => [
            'graded_by' => $grader->id,
            'graded_at' => now(),
        ]);
    }
}
