<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\SubmissionStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Submission;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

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
            'assignment_id' => fn (array $attributes) => ClassroomAssignment::factory()->state([
                'company_id' => $attributes['company_id'],
                'classroom_id' => $attributes['classroom_id'],
            ]),
            'learner_id' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'attempt_no' => 1,
            'is_current' => true,
            'status' => SubmissionStatus::Draft,
            'body_md' => fake()->paragraph(),
            'submitted_at' => null,
            'returned_at' => null,
        ];
    }

    public function forAssignment(ClassroomAssignment $assignment, User $learner): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $assignment->company_id,
            'classroom_id' => $assignment->classroom_id,
            'assignment_id' => $assignment->id,
            'learner_id' => $learner->id,
        ]);
    }
}
