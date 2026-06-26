<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\RubricCriterion;

/**
 * @extends Factory<RubricCriterion>
 */
class RubricCriterionFactory extends Factory
{
    protected $model = RubricCriterion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'rubric_id' => fn (array $attributes) => Rubric::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'max_score' => 25,
            'display_order' => 1,
            'levels_json' => [
                ['label' => 'Excellent', 'score' => 25],
                ['label' => 'Needs practice', 'score' => 10],
            ],
        ];
    }
}
