<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\QuestionLevel;

/** @extends Factory<QuestionLevel> */
class QuestionLevelFactory extends Factory
{
    protected $model = QuestionLevel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = fake()->unique()->randomElement(['N5', 'N4', 'N3', 'N2', 'N1']).'_'.fake()->unique()->numberBetween(1, 9999);

        return [
            'company_id' => Company::factory(),
            'name' => "JLPT {$level}",
            'code' => "JLPT_{$level}",
            'description' => fake()->sentence(),
            'display_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
        ]);
    }
}
