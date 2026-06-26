<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizSetting;

/** @extends Factory<QuizSetting> */
class QuizSettingFactory extends Factory
{
    protected $model = QuizSetting::class;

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
            'time_limit_minutes' => 30,
            'attempt_limit' => 2,
            'available_from' => null,
            'available_until' => null,
            'shuffle_questions' => true,
            'shuffle_choices' => true,
            'randomize_sections' => false,
            'pass_score' => 70,
            'grading_mode' => 'auto',
            'question_selection_mode' => 'fixed',
            'question_count' => null,
            'show_result_policy' => 'after_submit',
            'review_policy_json' => ['show_correct_answers' => true],
        ];
    }

    public function forQuiz(Quiz $quiz): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $quiz->company_id,
            'quiz_id' => $quiz->id,
        ]);
    }
}
