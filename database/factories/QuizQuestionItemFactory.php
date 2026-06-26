<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\QuizQuestionItemType;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizQuestionItem;
use Modules\LMS\Models\QuizSection;

/** @extends Factory<QuizQuestionItem> */
class QuizQuestionItemFactory extends Factory
{
    protected $model = QuizQuestionItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'quiz_id' => fn (array $attributes) => Quiz::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'section_id' => fn (array $attributes) => QuizSection::factory()->state([
                'company_id' => $attributes['company_id'],
                'quiz_id' => $attributes['quiz_id'],
            ]),
            'item_type' => QuizQuestionItemType::FixedQuestion,
            'question_id' => fn (array $attributes) => QuestionBankQuestion::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'question_version_id' => fn (array $attributes) => QuestionVersion::factory()->state([
                'company_id' => $attributes['company_id'],
                'question_id' => $attributes['question_id'],
            ]),
            'pool_filter_json' => null,
            'draw_count' => null,
            'display_order' => fake()->numberBetween(1, 20),
            'points' => 1,
            'is_required' => true,
            'settings_json' => [],
        ];
    }

    public function forQuiz(Quiz $quiz, ?QuizSection $section = null): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $quiz->company_id,
            'quiz_id' => $quiz->id,
            'section_id' => $section?->id,
        ]);
    }

    public function questionPool(): static
    {
        return $this->state(fn (array $attributes) => [
            'item_type' => QuizQuestionItemType::QuestionPool,
            'question_id' => null,
            'question_version_id' => null,
            'pool_filter_json' => ['level' => 'JLPT_N5'],
            'draw_count' => 2,
        ]);
    }
}
