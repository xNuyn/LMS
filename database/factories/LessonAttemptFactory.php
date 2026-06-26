<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Enums\LessonAttemptStatus;
use Modules\LMS\Models\Classroom;
use Modules\LMS\Models\ClassroomCourse;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\LessonAttempt;

/**
 * @extends Factory<LessonAttempt>
 */
class LessonAttemptFactory extends Factory
{
    protected $model = LessonAttempt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => fn (array $attributes) => User::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'course_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'lesson_id' => fn (array $attributes) => Lesson::factory()->state([
                'company_id' => $attributes['company_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'classroom_id' => fn (array $attributes) => Classroom::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'classroom_course_id' => fn (array $attributes) => ClassroomCourse::factory()->state([
                'company_id' => $attributes['company_id'],
                'classroom_id' => $attributes['classroom_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'status' => LessonAttemptStatus::Started,
            'started_at' => now(),
            'completed_at' => null,
            'time_spent_seconds' => null,
            'metadata_json' => [],
        ];
    }
}
