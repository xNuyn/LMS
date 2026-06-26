<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizVersion;

/** @extends Factory<QuizVersion> */
class QuizVersionFactory extends Factory
{
    protected $model = QuizVersion::class;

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
            'version_no' => 1,
            'snapshot_json' => ['sections' => []],
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'created_at' => now(),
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
