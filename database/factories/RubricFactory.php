<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Rubric;

/**
 * @extends Factory<Rubric>
 */
class RubricFactory extends Factory
{
    protected $model = Rubric::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'assignment_id' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'max_score' => 100,
            'status' => 'draft',
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
        ];
    }

    public function forAssignment(ClassroomAssignment $assignment): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $assignment->company_id,
            'assignment_id' => $assignment->id,
        ]);
    }
}
