<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\AssignmentGradeStatus;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\Submission;

/**
 * @extends Factory<AssignmentGrade>
 */
class AssignmentGradeFactory extends Factory
{
    protected $model = AssignmentGrade::class;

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
            'submission_id' => null,
            'score' => null,
            'max_score' => 100,
            'passed' => null,
            'status' => AssignmentGradeStatus::Pending,
            'feedback_md' => null,
            'graded_by' => null,
            'graded_at' => null,
            'returned_by' => null,
            'returned_at' => null,
        ];
    }

    public function forSubmission(Submission $submission): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $submission->company_id,
            'classroom_id' => $submission->classroom_id,
            'assignment_id' => $submission->assignment_id,
            'learner_id' => $submission->learner_id,
            'submission_id' => $submission->id,
        ]);
    }
}
