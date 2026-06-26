<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Core\Models\Company;
use Modules\LMS\Enums\ContentStatus;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\CourseModule;
use Modules\LMS\Models\Lesson;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'company_id' => Company::factory(),
            'course_id' => fn (array $attributes) => Course::factory()->state([
                'company_id' => $attributes['company_id'],
            ]),
            'module_id' => fn (array $attributes) => CourseModule::factory()->state([
                'company_id' => $attributes['company_id'],
                'course_id' => $attributes['course_id'],
            ]),
            'title' => $title,
            'slug' => Str::slug($title),
            'lesson_type' => LessonType::Text,
            'display_order' => fake()->numberBetween(1, 20),
            'estimated_duration_minutes' => fake()->numberBetween(5, 45),
            'is_free_preview' => false,
            'status' => ContentStatus::Draft,
        ];
    }

    public function forCourseModule(Course $course, CourseModule $module): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $course->company_id,
            'course_id' => $course->id,
            'module_id' => $module->id,
        ]);
    }
}
