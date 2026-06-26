<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\QuestionType;
use Modules\LMS\Models\QuestionBankQuestion;

/**
 * @extends Factory<QuestionBankQuestion>
 */
class QuestionBankQuestionFactory extends Factory
{
    protected $model = QuestionBankQuestion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'question_type' => QuestionType::SingleChoice,
            'prompt_md' => fake()->sentence().'?',
            'choices_json' => [
                ['key' => 'a', 'text' => 'Option A'],
                ['key' => 'b', 'text' => 'Option B'],
            ],
            'correct_answer_json' => ['key' => 'a'],
            'points' => 1,
            'difficulty' => 'n5',
            'grading_method' => 'auto',
            'metadata_json' => [],
            'status' => ContentStatus::Draft,
            'visibility' => 'private',
            'created_by' => User::factory(),
        ];
    }
}
