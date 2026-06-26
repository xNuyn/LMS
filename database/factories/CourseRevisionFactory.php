<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\CourseRevisionStatus;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseRevision;

/**
 * @extends Factory<CourseRevision>
 */
class CourseRevisionFactory extends Factory
{
    protected $model = CourseRevision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'course_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'revision_no' => 1,
            'title' => fake()->sentence(4),
            'snapshot_json' => ['modules' => []],
            'published_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'published_at' => now(),
            'status' => CourseRevisionStatus::Active,
        ];
    }

    public function forCourse(Course $course): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $course->company_id,
            'course_id' => $course->id,
        ]);
    }
}
