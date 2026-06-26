<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\AssignmentGrade;
use Modules\LMS\Models\Rubric;
use Modules\LMS\Models\Submission;
use Modules\LMS\Models\SubmissionReview;

/**
 * @extends Factory<SubmissionReview>
 */
class SubmissionReviewFactory extends Factory
{
    protected $model = SubmissionReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'submission_id' => fn (array $attributes) => Submission::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'grade_id' => null,
            'rubric_id' => null,
            'criterion_scores_json' => [],
            'total_score' => null,
            'review_md' => fake()->paragraph(),
            'reviewed_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'reviewed_at' => now(),
        ];
    }

    public function forGrade(AssignmentGrade $grade): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $grade->company_id,
            'submission_id' => $grade->submission_id,
            'grade_id' => $grade->id,
        ]);
    }

    public function withRubric(Rubric $rubric): static
    {
        return $this->state(fn (array $attributes) => [
            'rubric_id' => $rubric->id,
            'criterion_scores_json' => ['rubric_id' => $rubric->id],
        ]);
    }
}
