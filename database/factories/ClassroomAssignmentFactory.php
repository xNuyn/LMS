<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentSourceType;
use Modules\LMS\Enums\AssignmentStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;

/**
 * @extends Factory<ClassroomAssignment>
 */
class ClassroomAssignmentFactory extends Factory
{
    protected $model = ClassroomAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'classroom_id' => fn (array $attributes) => Classroom::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'source_type' => AssignmentSourceType::Manual,
            'source_id' => null,
            'source_version_id' => null,
            'source_snapshot_json' => null,
            'due_at' => now()->addWeeks(2),
            'max_score' => 100,
            'pass_score' => 60,
            'status' => AssignmentStatus::Draft,
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'published_at' => null,
        ];
    }

    public function forClassroom(Classroom $classroom): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $classroom->company_id,
            'classroom_id' => $classroom->id,
        ]);
    }
}
