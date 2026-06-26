<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizSection;

/** @extends Factory<QuizSection> */
class QuizSectionFactory extends Factory
{
    protected $model = QuizSection::class;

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
            'title' => fake()->sentence(3),
            'display_order' => fake()->numberBetween(1, 10),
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
