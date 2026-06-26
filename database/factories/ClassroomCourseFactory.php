<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\ClassroomCourseStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseRevision;

/**
 * @extends Factory<ClassroomCourse>
 */
class ClassroomCourseFactory extends Factory
{
    protected $model = ClassroomCourse::class;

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
            'course_revision_id' => fn (array $attributes) => CourseRevision::factory()->state([
                'company_id' => $attributes['company_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'course_snapshot_json' => ['title' => fake()->sentence(3)],
            'display_order' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'status' => ClassroomCourseStatus::Active,
            'created_by' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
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
