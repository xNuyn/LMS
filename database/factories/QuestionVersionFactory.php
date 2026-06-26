<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\QuestionVersion;

/** @extends Factory<QuestionVersion> */
class QuestionVersionFactory extends Factory
{
    protected $model = QuestionVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'question_id' => fn (array $attributes) => QuestionBankQuestion::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'version_no' => 1,
            'snapshot_json' => [
                'prompt_md' => 'こんにちは means?',
                'question_type' => 'single_choice',
            ],
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'created_at' => now(),
        ];
    }

    public function forQuestion(QuestionBankQuestion $question): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $question->company_id,
            'question_id' => $question->id,
        ]);
    }
}
