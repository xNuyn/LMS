<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\QuizAttemptSourceType;
use Modules\LMS\Enums\QuizAttemptStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomAssignment;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\QuizAttempt;
use Modules\LMS\Models\QuizVersion;

/**
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    protected $model = QuizAttempt::class;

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
            'course_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'classroom_course_id' => fn (array $attributes) => ClassroomCourse::factory()->state([
                'company_id' => $attributes['company_id'],
                'classroom_id' => $attributes['classroom_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'assignment_id' => null,
            'quiz_id' => fn (array $attributes) => Quiz::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'quiz_version_id' => fn (array $attributes) => QuizVersion::factory()->state([
                'company_id' => $attributes['company_id'],
                'quiz_id' => $attributes['quiz_id'],
            ]),
            'learner_id' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'attempt_no' => 1,
            'source_type' => QuizAttemptSourceType::Lesson,
            'status' => QuizAttemptStatus::InProgress,
            'started_at' => now(),
            'last_saved_at' => null,
            'submitted_at' => null,
            'graded_at' => null,
            'score_released_at' => null,
            'expires_at' => null,
            'time_spent_seconds' => null,
            'score' => null,
            'max_score' => null,
            'passed' => null,
            'quiz_snapshot_json' => ['quiz' => ['title' => fake()->sentence(3)]],
            'settings_snapshot_json' => [],
            'question_order_json' => [],
            'metadata_json' => [],
        ];
    }

    public function forQuiz(Quiz $quiz, ?QuizVersion $version = null): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $quiz->company_id,
            'quiz_id' => $quiz->id,
            'quiz_version_id' => $version?->id,
        ]);
    }

    public function forAssignment(ClassroomAssignment $assignment): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $assignment->company_id,
            'classroom_id' => $assignment->classroom_id,
            'assignment_id' => $assignment->id,
            'source_type' => QuizAttemptSourceType::Assignment,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QuizAttemptStatus::InProgress,
            'submitted_at' => null,
            'graded_at' => null,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QuizAttemptStatus::Submitted,
            'submitted_at' => now(),
            'time_spent_seconds' => fake()->numberBetween(60, 1800),
        ]);
    }

    public function graded(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => QuizAttemptStatus::Graded,
            'graded_at' => now(),
            'score' => 8,
            'max_score' => 10,
            'passed' => true,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QuizAttemptStatus::Expired,
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function passed(): static
    {
        return $this->graded()->state(fn (array $attributes) => [
            'score' => 8,
            'max_score' => 10,
            'passed' => true,
        ]);
    }

    public function failed(): static
    {
        return $this->graded()->state(fn (array $attributes) => [
            'score' => 4,
            'max_score' => 10,
            'passed' => false,
        ]);
    }
}
